<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Publishing\Jobs\RetryRevalidation;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tells the website to refresh cache tags (contract: website.yaml revalidateTags) once the response has
 * been sent, so the editor never waits on it. Tags from one request go together; if the website does
 * not answer, a queued job retries with backoff (NFR-11). With no REVALIDATE_SECRET (local work, seeding)
 * the website is not called.
 */
final class RevalidateFrontend
{
    /** @var list<string> */
    private array $pending = [];

    private bool $scheduled = false;

    /**
     * @param  list<string>  $tags
     */
    public function afterResponse(array $tags): void
    {
        if (! self::enabled()) {
            return;
        }

        $this->pending = array_values(array_unique([...$this->pending, ...$tags]));

        if (! $this->scheduled) {
            $this->scheduled = true;
            app()->terminating(fn () => $this->flush());
        }
    }

    public function flush(): void
    {
        $tags = $this->pending;
        $this->pending = [];
        $this->scheduled = false;

        if ($tags === []) {
            return;
        }

        try {
            self::send($tags);
        } catch (Throwable $e) {
            report($e);
            RetryRevalidation::dispatch($tags);
        }
    }

    public static function enabled(): bool
    {
        return (string) config('cms.revalidate_secret') !== '';
    }

    /**
     * @param  list<string>  $tags
     */
    public static function send(array $tags): void
    {
        Http::acceptJson()
            ->withHeaders(['x-revalidate-secret' => (string) config('cms.revalidate_secret')])
            ->timeout(10)
            ->post(rtrim((string) config('cms.website_url'), '/').'/api/revalidate', ['tags' => $tags])
            ->throw();
    }
}
