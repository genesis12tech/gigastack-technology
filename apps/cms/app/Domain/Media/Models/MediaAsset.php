<?php

namespace App\Domain\Media\Models;

use Database\Factories\MediaAssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A media library asset (FR-C08): one original file plus WebP copies 480, 960, 1600 and 2400 px wide,
 * made on the queue. Soft-deleted, so a removal can be undone for 30 seconds.
 */
#[Fillable(['original_name', 'mime_type', 'size_bytes', 'width', 'height', 'alt'])]
#[UseFactory(MediaAssetFactory::class)]
class MediaAsset extends Model implements HasMedia
{
    /** @use HasFactory<MediaAssetFactory> */
    use HasFactory, HasUlids, InteractsWithMedia, SoftDeletes;

    public const string COLLECTION = 'file';

    /**
     * The WebP widths, smallest first. Each conversion is named "w{width}".
     *
     * @var list<int>
     */
    public const array WIDTHS = [480, 960, 1600, 2400];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::WIDTHS as $width) {
            // Max-fit never enlarges, so a small original gives copies at its own width.
            $this->addMediaConversion("w{$width}")
                ->format('webp')
                ->fit(Fit::Max, $width, 10000)
                ->performOnCollections(self::COLLECTION)
                ->queued();
        }
    }

    /**
     * The uploaded file, kept as it was uploaded.
     */
    public function original(): ?Media
    {
        return $this->getFirstMedia(self::COLLECTION);
    }

    /**
     * @return HasMany<MediaUsage, $this>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(MediaUsage::class);
    }
}
