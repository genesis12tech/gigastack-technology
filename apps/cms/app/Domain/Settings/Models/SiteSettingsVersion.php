<?php

namespace App\Domain\Settings\Models;

use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\Enums\SettingsStatus;
use App\Domain\Settings\Exceptions\StaleSettings;
use App\Domain\Settings\SettingsDefaults;
use App\Models\User;
use Database\Factories\SiteSettingsVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

/**
 * A version of the site settings (FR-C15): the one draft, the one published, or an earlier published
 * one (archived). data is the draft shape (SiteSettingsData); versions from before C7 hold the contract
 * shape, which settings() reads too. public holds the contract payloads built when it was published.
 *
 * @property string $id
 * @property int $version
 * @property SettingsStatus $status
 * @property string|null $draft_key
 * @property int $revision
 * @property array<string, mixed> $data
 * @property array{settings: array<string, mixed>, navigation: array<string, mixed>}|null $public
 * @property Carbon|null $published_at
 * @property int|null $created_by
 */
#[Fillable(['version', 'status', 'draft_key', 'revision', 'data', 'public', 'published_at', 'created_by'])]
#[UseFactory(SiteSettingsVersionFactory::class)]
class SiteSettingsVersion extends Model
{
    /** @use HasFactory<SiteSettingsVersionFactory> */
    use HasFactory, HasUlids;

    public const string DRAFT_KEY = 'draft';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => SettingsStatus::class,
            'revision' => 'integer',
            'data' => 'array',
            'public' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function settings(): SiteSettingsData
    {
        return SiteSettingsData::readStored($this->data);
    }

    public static function currentPublished(): ?self
    {
        return self::query()->where('status', SettingsStatus::Published)->first();
    }

    /**
     * The draft, created from the published version (or the defaults) when there is none. The unique
     * draft_key means a race between two people creates one draft, which both then get. Its revision
     * continues from the highest one ever used, so a browser holding an earlier draft's revision is refused.
     */
    public static function currentDraft(): self
    {
        $draft = self::query()->where('draft_key', self::DRAFT_KEY)->first();
        if ($draft !== null) {
            return $draft;
        }

        try {
            return self::create([
                'version' => (int) self::query()->max('version') + 1,
                'status' => SettingsStatus::Draft,
                'draft_key' => self::DRAFT_KEY,
                'revision' => (int) self::query()->max('revision') + 1,
                'data' => (self::currentPublished()?->settings() ?? SettingsDefaults::draft())->toArray(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return self::query()->where('draft_key', self::DRAFT_KEY)->firstOrFail();
        }
    }

    /**
     * The draft, locked for this transaction. Locked by draft_key, not by an id read earlier: if someone
     * published it meanwhile, the row is no longer the draft and the change is refused as stale.
     *
     * @throws StaleSettings
     */
    public static function lockDraft(): self
    {
        self::currentDraft();

        return self::query()->where('draft_key', self::DRAFT_KEY)->lockForUpdate()->first() ?? throw new StaleSettings;
    }
}
