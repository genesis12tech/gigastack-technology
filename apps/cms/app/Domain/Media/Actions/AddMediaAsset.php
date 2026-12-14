<?php

namespace App\Domain\Media\Actions;

use App\Domain\Media\Models\MediaAsset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Adds a validated image file to the media library (FR-C08). The original is kept; the WebP sizes
 * are made on the queue. The stored file name is a safe slug of the uploaded name.
 */
final class AddMediaAsset
{
    private const array EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function handle(string $localPath, string $originalName, ?User $by): MediaAsset
    {
        $info = getimagesize($localPath);
        if ($info === false) {
            throw new \InvalidArgumentException("Not an image: {$originalName}");
        }
        $mime = $info['mime'];
        $extension = self::EXTENSIONS[$mime] ?? throw new \InvalidArgumentException("Not a JPG, PNG or WebP image: {$originalName}");
        $base = pathinfo($originalName, PATHINFO_FILENAME);
        $slug = Str::limit(Str::slug($base), 100, '') ?: 'image';

        return DB::transaction(function () use ($localPath, $originalName, $info, $mime, $extension, $base, $slug, $by): MediaAsset {
            $asset = MediaAsset::query()->create([
                'original_name' => mb_substr($originalName, 0, 255),
                'mime_type' => $mime,
                'size_bytes' => (int) filesize($localPath),
                'width' => $info[0],
                'height' => $info[1],
            ]);

            $asset->addMedia($localPath)
                ->usingName(mb_substr($base, 0, 255))
                ->usingFileName("{$slug}.{$extension}")
                ->toMediaCollection(MediaAsset::COLLECTION);

            activity()->performedOn($asset)->causedBy($by)->event('uploaded')->log('Uploaded '.$asset->original_name);

            return $asset;
        });
    }
}
