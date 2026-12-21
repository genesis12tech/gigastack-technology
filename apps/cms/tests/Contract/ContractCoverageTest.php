<?php

use Symfony\Component\Yaml\Yaml;

/*
| The gate: every (method, path, status) in the spec has a case in the contract suite (FR-A01-FR-A04, NFR-12).
*/

it('has a case for every method, path and status in the spec, and none for anything else', function () {
    $root = base_path('../../packages/contracts/openapi');
    $spec = Yaml::parseFile($root.'/openapi.yaml');

    $inSpec = [];
    foreach ($spec['paths'] as $specPath => $item) {
        $operations = isset($item['$ref']) ? Yaml::parseFile($root.'/'.$item['$ref']) : $item;
        foreach (['get', 'post', 'put', 'patch', 'delete'] as $method) {
            foreach (array_keys($operations[$method]['responses'] ?? []) as $status) {
                $inSpec[] = strtoupper($method)." {$specPath} {$status}";
            }
        }
    }

    $covered = array_map(fn (array $case): string => "{$case['method']} {$case['specPath']} {$case['status']}", contractCases());

    sort($inSpec);
    $covered = array_values(array_unique($covered));
    sort($covered);

    expect($inSpec)->not->toBeEmpty()
        ->and(array_values(array_diff($inSpec, $covered)))->toBe([])
        ->and(array_values(array_diff($covered, $inSpec)))->toBe([])
        ->and($covered)->toBe($inSpec);
});
