<?php

namespace App\Domain\Settings\Models;

use App\Models\User;
use Database\Factories\SiteSettingsVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A version of the site settings (FR-C15): history, restore, and the published one.
 *
 * @property int $version
 * @property array<string, mixed> $data
 */
#[Fillable(['version', 'data', 'published_at', 'created_by'])]
#[UseFactory(SiteSettingsVersionFactory::class)]
class SiteSettingsVersion extends Model
{
    /** @use HasFactory<SiteSettingsVersionFactory> */
    use HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'data' => 'array',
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
}
