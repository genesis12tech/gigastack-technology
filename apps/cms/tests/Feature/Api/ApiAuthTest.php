<?php

use App\Domain\Identity\Enums\ApiAbility;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    // /settings arrives in Task 3, so a probe route stands in for any read route.
    Route::middleware(['api', 'auth:sanctum', 'abilities:content:read'])
        ->get('api/v1/_probe', fn () => response()->json(['ok' => true]));
});

it('answers health without a token', function () {
    $this->getJson('/api/v1/health')->assertOk()->assertExactJson(['status' => 'ok']);
});

it('answers 401 problem+json to a missing or invalid token', function (?string $header) {
    $response = $this->getJson('/api/v1/_probe', $header === null ? [] : ['Authorization' => $header]);

    $response->assertStatus(401)->assertHeader('content-type', 'application/problem+json')
        ->assertJson(['type' => 'https://gigastacktechnology.in/problems/unauthenticated', 'status' => 401]);
    expect($response->getContent())->toContain('"errors":{}');
})->with([null, 'Bearer nonsense']);

it('answers 403 problem+json to a token without the ability', function () {
    $response = apiGet('_probe', [ApiAbility::EnquiriesCreate]);

    $response->assertStatus(403)->assertHeader('content-type', 'application/problem+json')
        ->assertJson([
            'type' => 'https://gigastacktechnology.in/problems/forbidden',
            'detail' => 'This token does not have the content:read ability.',
        ]);
    expect($response->getContent())->toContain('"errors":{}');
});

it('lets a token with the ability through', function () {
    apiGet('_probe')->assertOk();
});

it('answers an unknown path with a 404 problem', function () {
    $response = $this->getJson('/api/v1/nope');

    $response->assertStatus(404)->assertHeader('content-type', 'application/problem+json')
        ->assertJson(['type' => 'https://gigastacktechnology.in/problems/not-found', 'title' => 'Not found', 'status' => 404]);
    expect($response->getContent())->toContain('"errors":{}');
});

it('does not accept a CMS session in place of a token', function () {
    $this->actingAs(User::factory()->create())->getJson('/api/v1/_probe')->assertStatus(401);
});
