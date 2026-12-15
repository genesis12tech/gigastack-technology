<?php

namespace App\Livewire\Settings;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Settings\Actions\BuildPublicSettings;
use App\Domain\Settings\Actions\ClearSiteCache;
use App\Domain\Settings\Actions\PublishSettings;
use App\Domain\Settings\Actions\ResetSettingsTab;
use App\Domain\Settings\Actions\SaveSettingsDraft;
use App\Domain\Settings\Actions\StoreSettingsFile;
use App\Domain\Settings\ContrastCheck;
use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\Exceptions\SettingsPublishBlocked;
use App\Domain\Settings\Exceptions\SettingsUploadRefused;
use App\Domain\Settings\Exceptions\StaleSettings;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsDefaults;
use App\Domain\Settings\SettingsTab;
use App\Domain\Settings\SettingsUploadSlot;
use App\Models\User;
use App\View\Components\Icon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Site Settings (reference/cms site-settings, FR-C15, FR-C16). The draft is edited in the browser (the
 * siteSettings Alpine component), so the preview and the checks update while you type; this component loads
 * it and saves, resets and discards it. Saving keeps a draft even while it has problems, as the reference
 * does: the field rules and the contrast check block publishing, not saving.
 */
#[Layout('components.layouts.admin', ['bare' => true])]
#[Title('Site settings · Gigastack Technology CMS')]
class SiteSettingsEditor extends Component
{
    use WithFileUploads;

    /**
     * The reference's NAME map: what the toasts, the publish summary and the problem list call each tab.
     */
    public const array NAMES = [
        'theme' => 'Theme & colours', 'brand' => 'Branding & typography', 'header' => 'Header & navigation', 'footer' => 'Footer',
        'home' => 'Homepage & layout', 'comp' => 'Buttons, forms & components', 'contact' => 'Contact & social', 'seo' => 'SEO & metadata',
        'integr' => 'Integrations', 'status' => 'Site status, privacy & region', 'adv' => 'Advanced',
    ];

    /**
     * Files picked on the upload tiles, by slot (draft.files key), until storeUpload() takes them.
     *
     * @var array<string, TemporaryUploadedFile|null>
     */
    public array $uploads = [];

    public function mount(): void
    {
        $this->authorize('viewAny', SiteSettingsVersion::class);
    }

    /**
     * Saves the browser's draft. Refused only when its shape is wrong (an unknown option, more than 7 menu
     * items, …) or someone else saved since it was loaded.
     *
     * @param  array<string, mixed>  $form
     * @return array{ok: bool, revision?: int, message?: string}
     */
    #[Renderless]
    public function save(array $form, int $revision): array
    {
        $this->authorize('update', SiteSettingsVersion::class);

        try {
            $data = SiteSettingsData::validateAndCreate($this->keepFiles($form));
            $draft = app(SaveSettingsDraft::class)->handle($data, $this->user(), $revision);
        } catch (ValidationException $e) {
            return ['ok' => false, 'message' => 'The draft couldn’t be saved: '.Arr::first(Arr::flatten($e->errors()))];
        } catch (StaleSettings $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        return ['ok' => true, 'revision' => $draft->revision];
    }

    /**
     * Takes the file picked for $slot into the media library and the draft (reference upload tiles).
     *
     * @return array{ok: bool, revision?: int, files?: array<string, mixed>, message: string}
     */
    #[Renderless]
    public function storeUpload(string $slot, int $revision): array
    {
        $this->authorize('update', SiteSettingsVersion::class);
        $target = SettingsUploadSlot::tryFrom($slot) ?? abort(404);
        $file = $this->uploads[$slot] ?? null;
        unset($this->uploads[$slot]);
        if (! $file instanceof TemporaryUploadedFile) {
            return ['ok' => false, 'message' => 'That file couldn’t be read as an image.'];
        }

        try {
            $draft = app(StoreSettingsFile::class)->handle($target, (string) $file->getRealPath(), $file->getClientOriginalName(), $this->user(), $revision);
        } catch (SettingsUploadRefused|StaleSettings $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } finally {
            $file->delete();
        }

        return [
            'ok' => true,
            'revision' => $draft->revision,
            'files' => $draft->settings()->toArray()['files'],
            'message' => $target === SettingsUploadSlot::Video ? 'Video added to the draft.' : 'Image added to the draft. It will be optimised when published.',
        ];
    }

    /**
     * "Reset to default": the tab's part of the stored draft goes back to the defaults (logged), and the
     * browser takes the same values.
     *
     * @return array{ok: bool, revision: int, defaults: array{values: array<string, mixed>, files: array<string, mixed>}}
     */
    #[Renderless]
    public function resetTab(string $tab): array
    {
        $this->authorize('update', SiteSettingsVersion::class);
        $settingsTab = SettingsTab::from($tab);
        abort_if($settingsTab === SettingsTab::History, 404);

        $draft = app(ResetSettingsTab::class)->handle($settingsTab, $this->user());
        $defaults = SettingsDefaults::tab($settingsTab);

        return ['ok' => true, 'revision' => $draft->revision, 'defaults' => ['values' => Arr::except($defaults, 'files'), 'files' => $defaults['files']]];
    }

    /**
     * "Discard draft": the stored draft goes back to the live settings.
     *
     * @return array{ok: bool, revision?: int, message?: string}
     */
    #[Renderless]
    public function discard(int $revision): array
    {
        $this->authorize('update', SiteSettingsVersion::class);

        try {
            $draft = app(SaveSettingsDraft::class)->handle($this->liveSettings(), $this->user(), $revision);
        } catch (StaleSettings $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        return ['ok' => true, 'revision' => $draft->revision];
    }

    /**
     * "Publish": saves the browser's draft, then publishes it (PublishSettings). Refused with the problems that
     * block it (the draft stays saved), or when the draft can't be saved.
     *
     * @param  array<string, mixed>  $form
     * @return array{ok: bool, version?: int, when?: string, who?: string, revision?: int, problems?: list<array{tab: string, field: ?string, message: string}>, message?: string}
     */
    #[Renderless]
    public function publish(array $form, int $revision): array
    {
        $this->authorize('publish', SiteSettingsVersion::class);

        $saved = $this->save($form, $revision);
        if (! $saved['ok']) {
            return $saved;
        }

        try {
            $published = app(PublishSettings::class)->handle($this->user());
        } catch (SettingsPublishBlocked $e) {
            return ['ok' => false, 'revision' => $saved['revision'] ?? $revision, 'problems' => $e->problems];
        }

        return [
            'ok' => true,
            'version' => $published->version,
            'when' => $published->published_at ? $this->when($published->published_at) : '',
            'who' => $this->user()->name,
            'revision' => 0,
        ];
    }

    /**
     * "Clear cache now" (History tab).
     *
     * @return array{ok: bool, message: string}
     */
    #[Renderless]
    public function clearCache(): array
    {
        $this->authorize('publish', SiteSettingsVersion::class);
        app(ClearSiteCache::class)->handle($this->user());

        return ['ok' => true, 'message' => 'Cache cleared. Visitors now get the latest published settings.'];
    }

    public function render(): View
    {
        $draft = SiteSettingsVersion::currentDraft();
        $published = SiteSettingsVersion::currentPublished();
        $form = $draft->settings()->toArray();
        $live = $this->liveSettings()->toArray();

        return view('livewire.settings.site-settings-editor', [
            'config' => [
                'form' => $form,
                'live' => $live,
                'saved' => $form == $live ? null : $form,
                'savedAt' => $draft->updated_at ? $this->when($draft->updated_at) : '',
                'revision' => $draft->revision,
                'nextVersion' => $draft->version,
                'published' => [
                    'version' => $published->version ?? 0,
                    'when' => $published?->published_at ? $this->when($published->published_at) : '',
                    'who' => $published?->createdBy->name ?? 'Gigastack Technology',
                ],
                'builtInPalettes' => SettingsDefaults::PALETTES,
                'owns' => collect(SettingsTab::cases())->reject(fn (SettingsTab $t): bool => $t === SettingsTab::History)
                    ->mapWithKeys(fn (SettingsTab $t): array => [$t->value => $t->owns()])->all(),
                'names' => self::NAMES,
                'icons' => Icon::PATHS,
                'logo' => asset('images/cms/logo.png'),
                'hero' => asset('images/cms/auth-bg.webp'),
                'me' => $this->user()->name,
                'website' => (string) config('cms.website_url'),
            ],
            'contrastRows' => ContrastCheck::rows($draft->settings()),
            'legal' => $this->legalLinks(),
            'canCode' => $this->user()->can('manageCode', SiteSettingsVersion::class),
        ]);
    }

    /**
     * The footer's legal switches in reference order, and whether each page is Published: a page that isn't
     * shows "Page not created yet" and its switch is off limits (publish leaves it out either way).
     *
     * @return list<array{key: string, label: string, published: bool}>
     */
    private function legalLinks(): array
    {
        $published = LegalPage::query()->where('status', ContentStatus::Published)->pluck('slug')->all();

        return array_map(fn (string $key): array => [
            'key' => $key,
            'label' => BuildPublicSettings::LEGAL[$key][1],
            'published' => in_array(BuildPublicSettings::LEGAL[$key][0], $published, true),
        ], array_keys(BuildPublicSettings::LEGAL));
    }

    /**
     * Files are set only by storeUpload(), never by the browser: a slot keeps its stored file unless the
     * browser cleared it (the tile's Remove). Clearing the favicon clears favicon.ico with it.
     *
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    private function keepFiles(array $form): array
    {
        $stored = SiteSettingsVersion::currentDraft()->settings()->toArray()['files'];
        $sent = is_array($form['files'] ?? null) ? $form['files'] : [];
        foreach (SettingsUploadSlot::cases() as $slot) {
            if (array_key_exists($slot->value, $sent) && $sent[$slot->value] === null) {
                $stored[$slot->value] = null;
            }
        }
        if ($stored['fav'] === null) {
            $stored['ico'] = null;
        }
        $form['files'] = $stored;

        return $form;
    }

    private function liveSettings(): SiteSettingsData
    {
        return SiteSettingsVersion::currentPublished()?->settings() ?? SettingsDefaults::draft();
    }

    /** "6 Nov, 11:20" in India, as the reference writes it. */
    private function when(CarbonInterface $at): string
    {
        return $at->copy()->setTimezone((string) config('app.display_timezone'))->format('j M, H:i');
    }

    private function user(): User
    {
        $user = auth()->user();
        assert($user instanceof User);

        return $user;
    }
}
