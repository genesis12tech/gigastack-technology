<?php

namespace Database\Seeders;

use App\Domain\Media\Actions\AddMediaAsset;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\Actions\RelinkMedia;
use App\Domain\Publishing\MediaReferences;
use App\Domain\Publishing\PayloadModels;
use Illuminate\Database\Seeder;

/**
 * The website's images in the media library (FR-C08; product owner, 2026-12-14). The seeded content uses
 * website files, /images/<hash>.<ext>. Each is decoded from the data URIs in reference/website (the same
 * sha256/16 name scripts/lib/extract/dom.ts gives it), added to the library under that name, and the
 * content is pointed at it with its alt text kept. Safe to run again: images already imported are reused.
 */
class MediaLibrarySeeder extends Seeder
{
    private const string WEBSITE_IMAGE = '#^/images/([0-9a-f]{16})\.(jpg|png|webp)$#';

    private const string DATA_URI = '#data:image/(png|jpe?g|webp);base64,([A-Za-z0-9+/=]+)#';

    public function run(AddMediaAsset $add, RelinkMedia $relink): void
    {
        $wanted = $this->websiteImages();
        if ($wanted === []) {
            return;
        }

        $files = $this->referenceImages(array_keys($wanted));
        $byUrl = [];

        foreach ($wanted as $hash => $url) {
            $name = basename($url);
            if (! isset($files[$hash])) {
                $this->command?->warn("No reference image for {$url}; it stays a website image.");

                continue;
            }

            $asset = MediaAsset::query()->where('original_name', $name)->first();
            if ($asset === null) {
                $path = (string) tempnam(sys_get_temp_dir(), 'seed');
                file_put_contents($path, $files[$hash]);
                $asset = $add->handle($path, $name, null);
            }

            $byUrl[$url] = $asset;
        }

        $relink->fromWebsite($byUrl);
    }

    /**
     * The website image addresses the content uses, by hash.
     *
     * @return array<string, string>
     */
    private function websiteImages(): array
    {
        $wanted = [];
        foreach (PayloadModels::ALL as $model) {
            foreach ($model::query()->lazyById() as $item) {
                foreach (['draft', 'published'] as $column) {
                    $payload = $item->getAttribute($column);
                    foreach (is_array($payload) ? MediaReferences::find($payload) : [] as $media) {
                        if (preg_match(self::WEBSITE_IMAGE, (string) $media['url'], $match)) {
                            $wanted[$match[1]] = (string) $media['url'];
                        }
                    }
                }
            }
        }

        return $wanted;
    }

    /**
     * The image bytes in reference/website whose sha256/16 is one of the given hashes.
     *
     * @param  list<string>  $hashes
     * @return array<string, string>
     */
    private function referenceImages(array $hashes): array
    {
        $wanted = array_flip($hashes);
        $found = [];
        foreach (glob(base_path('../../reference/website/*.html')) ?: [] as $file) {
            preg_match_all(self::DATA_URI, (string) file_get_contents($file), $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                $bytes = (string) base64_decode($match[2], true);
                $hash = substr(hash('sha256', $bytes), 0, 16);
                if (isset($wanted[$hash])) {
                    $found[$hash] = $bytes;
                }
            }
            if (count($found) === count($wanted)) {
                break;
            }
        }

        return $found;
    }
}
