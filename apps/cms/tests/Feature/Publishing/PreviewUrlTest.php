<?php

use App\Domain\Publishing\PreviewUrl;

/**
 * The CMS Preview link (contract getPreview and the website's enableDraft): a 10-minute signature over
 * `/preview/{type}/{id}` and `expires`. C8's GET /preview checks it with the same class.
 */
beforeEach(function () {
    config(['cms.website_url' => 'https://web.test', 'cms.preview_key' => 'preview-key']);
    $this->travelTo('2026-12-11 10:00:00');
    $this->id = '01J9ZQ3X8K4M2N5P7R9T1V3W5Y';
});

it('links to the website draft route with type, id, expiry in 10 minutes and a signature', function () {
    $url = app(PreviewUrl::class)->to('page', $this->id);
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($url)->toStartWith('https://web.test/api/draft?')
        ->and($query['type'])->toBe('page')
        ->and($query['id'])->toBe($this->id)
        ->and((int) $query['expires'])->toBe(now()->addMinutes(10)->getTimestamp())
        ->and($query['signature'])->toBe(hash_hmac('sha256', "/preview/page/{$this->id}|{$query['expires']}", 'preview-key'));
});

it('accepts its own signature until it expires', function () {
    $preview = app(PreviewUrl::class);
    $expires = now()->addMinutes(10)->getTimestamp();
    $signature = $preview->signature('legal', $this->id, $expires);

    expect($preview->isValid('legal', $this->id, $expires, $signature))->toBeTrue();
    $this->travel(11)->minutes();
    expect($preview->isValid('legal', $this->id, $expires, $signature))->toBeFalse();
});

it('refuses a signature for another item, type or expiry', function () {
    $preview = app(PreviewUrl::class);
    $expires = now()->addMinutes(10)->getTimestamp();
    $signature = $preview->signature('page', $this->id, $expires);

    expect($preview->isValid('legal', $this->id, $expires, $signature))->toBeFalse()
        ->and($preview->isValid('page', '01J9ZQ3X8K4M2N5P7R9T1V3W5Z', $expires, $signature))->toBeFalse()
        ->and($preview->isValid('page', $this->id, $expires + 60, $signature))->toBeFalse()
        ->and($preview->isValid('page', $this->id, $expires, 'nonsense'))->toBeFalse();
});

it('falls back to the app key when no preview key is set', function () {
    config(['cms.preview_key' => null, 'app.key' => 'base64:'.base64_encode('k')]);

    expect(app(PreviewUrl::class)->signature('page', $this->id, 1))->toBe(hash_hmac('sha256', "/preview/page/{$this->id}|1", 'base64:'.base64_encode('k')));
});
