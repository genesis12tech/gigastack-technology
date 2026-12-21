<?php

use App\Domain\Identity\Models\ApiClient;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\BufferedOutput;

it('mints a token with the given abilities and prints it once', function () {
    $this->artisan('api:token', ['client' => 'website', '--ability' => ['content:read', 'enquiries:create']])
        ->expectsOutputToContain('Token for website')
        ->assertExitCode(0);

    $client = ApiClient::query()->where('name', 'website')->sole();
    expect($client->tokens)->toHaveCount(1)
        ->and($client->tokens->first()->abilities)->toEqualCanonicalizing(['content:read', 'enquiries:create']);
});

it('prints a token in the id|secret form', function () {
    $this->artisan('api:token', ['client' => 'website', '--ability' => ['content:read']])
        ->expectsOutputToContain('|')
        ->assertExitCode(0);

    $output = new BufferedOutput;
    Artisan::call('api:token', ['client' => 'other', '--ability' => ['content:read']], $output);
    expect(trim($output->fetch()))->toMatch('/\d+\|\S{40,}/');
});

it('adds a second token to the same client', function () {
    foreach ([1, 2] as $_) {
        $this->artisan('api:token', ['client' => 'website', '--ability' => ['content:read']])->assertExitCode(0);
    }

    expect(ApiClient::query()->count())->toBe(1)
        ->and(ApiClient::query()->where('name', 'website')->sole()->tokens)->toHaveCount(2);
});

it('refuses an unknown ability and creates nothing', function () {
    $this->artisan('api:token', ['client' => 'website', '--ability' => ['admin']])
        ->expectsOutputToContain('Unknown ability “admin”. Use content:read or enquiries:create.')
        ->assertExitCode(1);

    expect(ApiClient::query()->count())->toBe(0);
});

it('requires at least one ability', function () {
    $this->artisan('api:token', ['client' => 'website'])
        ->expectsOutputToContain('Give at least one --ability.')
        ->assertExitCode(1);

    expect(ApiClient::query()->count())->toBe(0);
});
