<?php

use App\Domain\Identity\Enums\ApiAbility;
use App\Domain\Leads\Jobs\SendLeadNotification;
use App\Domain\Leads\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

/*
| POST /enquiries (FR-A04, NFR-06): validation with the reference's messages, honeypot, idempotency and a
| 10-a-minute limit per forwarded IP.
*/

function enquiryFixture(string $name): array
{
    return json_decode(file_get_contents(base_path('../../packages/contracts/fixtures/createEnquiry/'.$name.'.json')), true, flags: JSON_THROW_ON_ERROR);
}

beforeEach(function () {
    Queue::fake();
    RateLimiter::clear('enquiries');
    // The array cache is per test, but make sure no counter survives from an earlier post.
    cache()->flush();
});

it('records the fixture enquiry and answers 201 with the reference', function () {
    $response = apiPost('enquiries', enquiryFixture('request'));

    $response->assertCreated()->assertExactJson(['reference' => 'LD-0001']);
    $lead = Lead::query()->sole();
    expect($lead->name)->toBe('Alex Morgan')
        ->and($lead->company)->toBe('Harbourline Accounting')
        ->and($lead->phone)->toBeNull()
        ->and($lead->source_page)->toBe('/services/web-design')
        ->and($lead->service)->toBe('web-design');
    Queue::assertPushed(SendLeadNotification::class, 1);
});

it('gives the same reference, one lead and one email for a repeated Idempotency-Key', function () {
    $first = apiPost('enquiries', enquiryFixture('request'), headers: ['Idempotency-Key' => 'abc']);
    $again = apiPost('enquiries', enquiryFixture('request'), headers: ['Idempotency-Key' => 'abc']);

    expect($again->json('reference'))->toBe($first->json('reference'));
    expect(Lead::query()->count())->toBe(1);
    Queue::assertPushed(SendLeadNotification::class, 1);
});

it('creates a lead per request when there is no Idempotency-Key', function () {
    apiPost('enquiries', enquiryFixture('request'));
    apiPost('enquiries', enquiryFixture('request'));

    expect(Lead::query()->count())->toBe(2);
});

it('rejects an Idempotency-Key over 255 characters', function () {
    apiPost('enquiries', enquiryFixture('request'), headers: ['Idempotency-Key' => str_repeat('k', 256)])
        ->assertStatus(422)->assertJsonStructure(['errors' => ['idempotencyKey']]);
    expect(Lead::query()->count())->toBe(0);
});

it('accepts a honeypot post with 201, stores nothing and leaves the sequence alone', function () {
    $response = apiPost('enquiries', ['website' => 'x'] + enquiryFixture('request'));

    $response->assertCreated();
    expect($response->json('reference'))->toMatch('/^LD-\d{4,}$/')
        ->and($response->json('reference'))->toBe('LD-0001')
        ->and(Lead::query()->count())->toBe(0)
        ->and((int) DB::table('sequences')->where('name', 'leads')->value('value'))->toBe(0);
    Queue::assertNothingPushed();
});

it('answers 422 with the reference messages, one per field', function () {
    $response = apiPost('enquiries', [
        'name' => '', 'email' => '', 'phone' => 'abc', 'city' => str_repeat('c', 61), 'service' => '', 'message' => '',
    ]);

    $response->assertStatus(422)->assertHeader('content-type', 'application/problem+json');
    expect($response->json())->toEqual(enquiryFixture('422'));
    expect(Lead::query()->count())->toBe(0);
});

it('refuses a key outside the schema', function () {
    $response = apiPost('enquiries', enquiryFixture('request') + ['foo' => 'bar']);

    $response->assertStatus(422)->assertJsonPath('errors.foo.0', 'This field is not accepted');
});

it('describes the API-only fields with their own messages', function () {
    $response = apiPost('enquiries', ['company' => str_repeat('c', 256), 'sourcePage' => 'pricing', 'message' => str_repeat('m', 2001)] + enquiryFixture('request'));

    $response->assertStatus(422)
        ->assertJsonPath('errors.company.0', 'Keep the company name under 255 characters')
        ->assertJsonPath('errors.sourcePage.0', 'Use a site address that starts with /')
        ->assertJsonPath('errors.message.0', 'Keep your message under 2000 characters');
});

it('stores a blank optional field as null', function () {
    apiPost('enquiries', ['budget' => '', 'company' => '', 'phone' => '', 'city' => '', 'sourcePage' => ''] + enquiryFixture('request'))->assertCreated();

    $lead = Lead::query()->sole();
    expect($lead->budget)->toBeNull()->and($lead->company)->toBeNull()->and($lead->phone)->toBeNull()
        ->and($lead->city)->toBeNull()->and($lead->source_page)->toBeNull();
});

it('limits to 10 a minute per forwarded IP and answers 429 with Retry-After', function () {
    $headers = ['X-Forwarded-For' => '203.0.113.7, 10.0.0.1'];
    foreach (range(1, 10) as $i) {
        apiPost('enquiries', enquiryFixture('request'), headers: $headers)->assertCreated();
    }

    $limited = apiPost('enquiries', enquiryFixture('request'), headers: $headers);

    $limited->assertStatus(429)->assertHeader('content-type', 'application/problem+json');
    expect($limited->json())->toEqual(enquiryFixture('429'));
    expect($limited->getContent())->toContain('"errors":{}');
    expect((int) $limited->headers->get('Retry-After'))->toBeGreaterThanOrEqual(1)
        ->and($limited->headers->get('Retry-After'))->toMatch('/^\d+$/');

    apiPost('enquiries', enquiryFixture('request'), headers: ['X-Forwarded-For' => '198.51.100.2'])->assertCreated();
});

it('does not count a post without a token', function () {
    $headers = ['X-Forwarded-For' => '203.0.113.9'];
    foreach (range(1, 12) as $i) {
        $request = Request::create('/api/v1/enquiries', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(enquiryFixture('request')));
        $request->headers->add(['Accept' => 'application/json'] + $headers);
        app('auth')->forgetGuards();
        expect(app()->handle($request)->getStatusCode())->toBe(401);
    }

    apiPost('enquiries', enquiryFixture('request'), headers: $headers)->assertCreated();
});

it('refuses a token that can only read content', function () {
    apiPost('enquiries', enquiryFixture('request'), [ApiAbility::ContentRead])
        ->assertStatus(403)->assertHeader('content-type', 'application/problem+json');
    expect(Lead::query()->count())->toBe(0);
});

it('treats an empty Idempotency-Key as no key, so different enquiries are not merged', function () {
    $first = apiPost('enquiries', enquiryFixture('request'), headers: ['Idempotency-Key' => '']);
    $second = apiPost('enquiries', ['name' => 'Sam Rao', 'email' => 'sam@example.in'] + enquiryFixture('request'), headers: ['Idempotency-Key' => '']);

    $first->assertCreated();
    $second->assertCreated();
    expect(Lead::query()->count())->toBe(2)
        ->and($second->json('reference'))->not->toBe($first->json('reference'));
});

it('refuses idempotencyKey as a body field', function () {
    apiPost('enquiries', ['idempotencyKey' => 'abc'] + enquiryFixture('request'))
        ->assertStatus(422)->assertJsonPath('errors.idempotencyKey.0', 'This field is not accepted');
    expect(Lead::query()->count())->toBe(0);
});

it('validates the header, not a body field, for the key length', function () {
    apiPost('enquiries', ['idempotencyKey' => str_repeat('k', 300)] + enquiryFixture('request'), headers: ['Idempotency-Key' => 'ok'])
        ->assertStatus(422)->assertJsonPath('errors.idempotencyKey.0', 'This field is not accepted');
    apiPost('enquiries', enquiryFixture('request'), headers: ['Idempotency-Key' => str_repeat('k', 256)])
        ->assertStatus(422)->assertJsonStructure(['errors' => ['idempotencyKey']]);
});

it('falls back to the request IP when there is no X-Forwarded-For', function () {
    $limiter = RateLimiter::limiter('enquiries');
    $request = Request::create('/api/v1/enquiries', 'POST', server: ['REMOTE_ADDR' => '192.0.2.44']);

    expect($limiter($request)->key)->toBe('192.0.2.44');

    $request->headers->set('X-Forwarded-For', '203.0.113.7, 10.0.0.1');
    expect($limiter($request)->key)->toBe('203.0.113.7');
});

it('accepts a 255-character Idempotency-Key and returns the same reference for a repeat', function () {
    $headers = ['Idempotency-Key' => str_repeat('k', 255)];

    $first = apiPost('enquiries', enquiryFixture('request'), headers: $headers)->assertCreated();
    $again = apiPost('enquiries', enquiryFixture('request'), headers: $headers)->assertCreated();

    expect($again->json('reference'))->toBe($first->json('reference'));
    expect(Lead::query()->count())->toBe(1);
});

it('keeps the unique index on leads.idempotency_key after widening it', function () {
    $unique = collect(Schema::getIndexes('leads'))->contains(fn (array $index) => $index['columns'] === ['idempotency_key'] && $index['unique']);

    expect($unique)->toBeTrue();
});
