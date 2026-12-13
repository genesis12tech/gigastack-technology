<?php

namespace App\Domain\Publishing\Jobs;

use App\Domain\Publishing\Actions\RevalidateFrontend;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A website refresh that failed right after a publish, retried from the queue: 5 tries over about
 * 40 minutes. A final failure is logged (and, from NFR-11, shown on the dashboard).
 */
final class RetryRevalidation implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * @param  list<string>  $tags
     */
    public function __construct(public readonly array $tags) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120, 600, 1800];
    }

    public function handle(): void
    {
        RevalidateFrontend::send($this->tags);
    }

    public function failed(?Throwable $e): void
    {
        Log::error('Website revalidation failed after retries.', ['tags' => $this->tags, 'error' => $e?->getMessage()]);
    }
}
