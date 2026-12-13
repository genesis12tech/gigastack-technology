<?php

namespace App\Domain\Publishing;

/**
 * The CMS Preview link (contract: getPreview and the website's enableDraft). The website opens
 * /api/draft with these values and asks the CMS to check them, so the signature never leaves the CMS:
 * an HMAC-SHA256 over "/preview/{type}/{id}|{expires}", valid for 10 minutes. C8's GET /preview
 * verifies it with isValid().
 */
final class PreviewUrl
{
    public const int MINUTES = 10;

    public function to(string $type, string $id): string
    {
        $expires = now()->addMinutes(self::MINUTES)->getTimestamp();

        return rtrim((string) config('cms.website_url'), '/').'/api/draft?'.http_build_query([
            'type' => $type,
            'id' => $id,
            'expires' => $expires,
            'signature' => $this->signature($type, $id, $expires),
        ]);
    }

    public function signature(string $type, string $id, int $expires): string
    {
        return hash_hmac('sha256', "/preview/{$type}/{$id}|{$expires}", $this->key());
    }

    public function isValid(string $type, string $id, int $expires, string $signature): bool
    {
        return $expires >= now()->getTimestamp() && hash_equals($this->signature($type, $id, $expires), $signature);
    }

    private function key(): string
    {
        $key = config('cms.preview_key');

        return is_string($key) && $key !== '' ? $key : (string) config('app.key');
    }
}
