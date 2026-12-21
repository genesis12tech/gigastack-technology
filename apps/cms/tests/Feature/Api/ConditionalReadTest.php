<?php

use App\Domain\Settings\Models\SiteSettingsVersion;

it('sends an ETag and Cache-Control on a successful read', function () {
    seedLiveSite();

    $response = apiGet('settings')->assertOk();

    expect($response->headers->get('ETag'))->toMatch('/^"[0-9a-f]{32}"$/')
        ->and($response->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=0');
});

it('answers 304 with no body to a matching If-None-Match', function (string $form) {
    seedLiveSite();
    $etag = apiGet('settings')->assertOk()->headers->get('ETag');
    $sent = match ($form) {
        'exact' => $etag,
        'weak' => 'W/'.$etag,
        'list' => '"x", '.$etag,
        'star' => '*',
    };

    $response = apiGet('settings', headers: ['If-None-Match' => $sent])->assertStatus(304);

    expect($response->getContent())->toBe('')
        ->and($response->headers->get('ETag'))->toBe($etag)
        ->and($response->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=0');
})->with(['exact', 'weak', 'list', 'star']);

it('answers 200 to a stale If-None-Match', function () {
    seedLiveSite();

    apiGet('settings', headers: ['If-None-Match' => '"stale"'])->assertOk();
});

it('never sends an ETag with a 404', function () {
    seedLiveSite();
    SiteSettingsVersion::query()->delete();

    $response = apiGet('settings')->assertNotFound();

    expect($response->headers->has('ETag'))->toBeFalse();
});
