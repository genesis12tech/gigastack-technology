<?php

namespace App\Domain\Media\Models;

use App\Domain\Media\MediaType;
use Database\Factories\MediaAssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
            ->acceptsMimeTypes([...MediaType::RASTER, MediaType::SVG, MediaType::MP4]);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // An SVG logo or an MP4 video is served as uploaded; only JPG, PNG and WebP get WebP copies.
        if ($media !== null && ! in_array($media->mime_type, MediaType::RASTER, true)) {
            return;
        }

        foreach (self::WIDTHS as $width) {
            // Max-fit never enlarges, so a small original gives copies at its own width.
            $this->addMediaConversion("w{$width}")
                ->performOnCollections(self::COLLECTION)
                ->queued()
                ->format('webp')
                ->fit(Fit::Max, $width, 10000);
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
     * The original file's absolute URL; the address stored in content payloads.
     */
    public function url(): string
    {
        return $this->original()?->getUrl() ?? throw new \LogicException("Media asset {$this->id} has no file.");
    }

    /**
     * A small copy for library tiles: the 480 px WebP once it is made, else the original.
     */
    public function thumbnailUrl(): string
    {
        $file = $this->original();

        return $file !== null && $this->width > self::WIDTHS[0] && $file->hasGeneratedConversion('w'.self::WIDTHS[0])
            ? $file->getUrl('w'.self::WIDTHS[0])
            : $this->url();
    }

    /**
     * The contract's Media object (#/components/schemas/Media). srcset lists the WebP sizes already
     * made that are narrower than the original, smallest first.
     *
     * @return array{url: string, width: int, height: int, alt: string, srcset: list<array{url: string, width: int}>}
     */
    public function toMedia(string $alt): array
    {
        $file = $this->original() ?? throw new \LogicException("Media asset {$this->id} has no file.");
        $srcset = [];

        foreach (self::WIDTHS as $width) {
            if ($width < $this->width && $file->hasGeneratedConversion("w{$width}")) {
                $srcset[] = ['url' => $file->getUrl("w{$width}"), 'width' => $width];
            }
        }

        return [
            'url' => $file->getUrl(),
            'width' => $this->width,
            'height' => $this->height,
            'alt' => $alt,
            'srcset' => $srcset,
        ];
    }

    /**
     * The asset whose original has this URL, removed ones included. Any host is accepted, so content
     * keeps resolving if APP_URL changes; website paths such as /images/… are not library files.
     */
    public static function findByUrl(string $url, bool $lock = false): ?self
    {
        $match = self::libraryPath($url);
        if ($match === null) {
            return null;
        }

        $assetId = Media::query()
            ->where('id', (int) $match[1])
            ->where('file_name', rawurldecode($match[2]))
            ->where('model_type', (new self)->getMorphClass())
            ->value('model_id');

        return $assetId === null ? null : self::withTrashed()->whereKey($assetId)->when($lock, fn ($query) => $query->lockForUpdate())->first();
    }

    /**
     * Whether the address is a library original (whether or not the image still exists).
     */
    public static function isLibraryUrl(string $url): bool
    {
        return self::libraryPath($url) !== null;
    }

    /**
     * @return array{0: string, 1: string, 2: string}|null
     */
    private static function libraryPath(string $url): ?array
    {
        $disk = (string) config('media-library.disk_name');
        $prefix = rtrim((string) parse_url(Storage::disk($disk)->url(''), PHP_URL_PATH), '/');
        $path = (string) parse_url($url, PHP_URL_PATH);

        return preg_match('#^'.preg_quote($prefix, '#').'/(\d+)/([^/]+)$#', $path, $match) === 1 ? $match : null;
    }

    /**
     * @return HasMany<MediaUsage, $this>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(MediaUsage::class);
    }

    /**
     * How many pages use the image, in a draft or live ("used in N pages"). Two fields on one page count once.
     */
    public function pagesCount(): int
    {
        return self::countPages($this->usages());
    }

    /**
     * How many live pages use the image; while any do, it cannot be removed.
     */
    public function publishedPagesCount(): int
    {
        return self::countPages($this->usages()->where('state', 'published'));
    }

    /**
     * Distinct pages among the given usages: one per (usable_type, usable_id).
     *
     * @param  HasMany<MediaUsage, $this>  $usages
     */
    private static function countPages(HasMany $usages): int
    {
        return DB::query()->fromSub($usages->getQuery()->select(['usable_type', 'usable_id'])->distinct(), 'pages')->count();
    }
}
