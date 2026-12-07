<?php

/*
| Contract tests compare API responses with the shared fixtures in
| packages/contracts/fixtures, which also back the Prism mock used by apps/web.
*/

function contractFixture(string $name): array
{
    $path = base_path("../../packages/contracts/fixtures/{$name}.json");

    return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
}

test('GET /api/v1/health matches the contract fixture', function () {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(contractFixture('health'));
});
