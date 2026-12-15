<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Publishing\Actions\RevalidateFrontend;
use App\Domain\Publishing\Models\Redirect;
use App\Domain\Settings\ContrastCheck;
use App\Domain\Settings\Enums\SettingsStatus;
use App\Domain\Settings\Exceptions\SettingsPublishBlocked;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsProblems;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Publishes the settings draft (FR-C15, FR-C16, FR-A05), all or nothing: with the draft locked, any field
 * problem, custom CSS problem or failing contrast row blocks it (SettingsPublishBlocked, nothing changed);
 * otherwise the public payloads are built, the SEO tab's redirects replace the earlier settings redirects
 * (slug-change redirects stay), the live version is archived and the draft becomes the live one. Once that is
 * media library's record of which files the live settings use moves with it. Once that is
 * committed the website refreshes its settings, navigation and every page. There is no draft afterwards: the
 * next edit starts one from the new live version.
 */
final class PublishSettings
{
    public function __construct(
        private readonly BuildPublicSettings $public,
        private readonly RevalidateFrontend $revalidate,
    ) {}

    public function handle(User $by): SiteSettingsVersion
    {
        Gate::forUser($by)->authorize('publish', SiteSettingsVersion::class);

        $published = DB::transaction(function () use ($by): SiteSettingsVersion {
            $draft = SiteSettingsVersion::lockDraft();
            $settings = $draft->settings();

            $problems = [...SettingsProblems::find($settings), ...ContrastCheck::failures($settings)];
            if ($problems !== []) {
                throw new SettingsPublishBlocked($problems);
            }

            $public = $this->public->handle($settings);

            Redirect::query()->where('source', 'settings')->delete();
            foreach ($settings->seo->redirects as $row) {
                Redirect::query()->updateOrCreate(['from_path' => $row->from], ['to_path' => $row->to, 'type' => (int) $row->type, 'source' => 'settings']);
            }

            $sync = app(SyncSettingsMediaUsages::class);
            SiteSettingsVersion::query()->where('status', SettingsStatus::Published)->lockForUpdate()->get()
                ->each(function (SiteSettingsVersion $live) use ($sync): void {
                    $live->update(['status' => SettingsStatus::Archived]);
                    $sync->handle($live);
                });

            $draft->update([
                'status' => SettingsStatus::Published,
                'draft_key' => null,
                'public' => $public,
                'published_at' => now(),
                'created_by' => $by->id,
            ]);
            $sync->handle($draft);

            return $draft;
        });

        $this->revalidate->afterResponse(['settings', 'navigation', 'all']);
        activity('settings')->performedOn($published)->causedBy($by)->event('published')
            ->withProperties(['version' => $published->version])
            ->log('Published version '.$published->version.' by '.$by->name);

        return $published;
    }
}
