<?php

use App\Domain\Identity\Enums\ApiAbility;
use App\Domain\Identity\Models\ApiClient;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * A plain-text bearer token for a new API client holding the given abilities.
 */
function apiToken(ApiAbility ...$abilities): string
{
    return ApiClient::factory()->create()
        ->createToken('test', array_map(fn (ApiAbility $ability) => $ability->value, $abilities))
        ->plainTextToken;
}

/**
 * Send a JSON request to /api/v1 through the HTTP kernel, with a bearer token holding the given abilities.
 *
 * @param  array<string, mixed>  $body
 * @param  array<int, ApiAbility>  $abilities
 * @param  array<string, string>  $headers
 * @return TestResponse<Response>
 */
function apiRequest(string $method, string $path, array $body, array $abilities, array $headers): TestResponse
{
    $request = Request::create(
        '/api/v1/'.ltrim($path, '/'),
        $method,
        $method === 'GET' ? $body : [],
        [],
        [],
        ['CONTENT_TYPE' => 'application/json'],
        $method === 'GET' ? null : json_encode($body, JSON_THROW_ON_ERROR),
    );
    $request->headers->add(['Accept' => 'application/json', 'Authorization' => 'Bearer '.apiToken(...$abilities)] + $headers);

    // A guard keeps the caller it resolved, so a second request in one test must authenticate afresh.
    app('auth')->forgetGuards();

    return TestResponse::fromBaseResponse(app()->handle($request));
}

/**
 * GET a path under /api/v1 with a bearer token holding the given abilities.
 *
 * @param  array<int, ApiAbility>  $abilities
 * @param  array<string, string>  $headers
 * @return TestResponse<Response>
 */
function apiGet(string $path, array $abilities = [ApiAbility::ContentRead], array $headers = []): TestResponse
{
    return apiRequest('GET', $path, [], $abilities, $headers);
}

/**
 * POST a JSON body to a path under /api/v1 with a bearer token holding the given abilities.
 *
 * @param  array<string, mixed>  $body
 * @param  array<int, ApiAbility>  $abilities
 * @param  array<string, string>  $headers
 * @return TestResponse<Response>
 */
function apiPost(string $path, array $body, array $abilities = [ApiAbility::EnquiriesCreate], array $headers = []): TestResponse
{
    return apiRequest('POST', $path, $body, $abilities, $headers);
}
