<?php

it('answers each case as the contract says', function (array $case) {
    $response = contractRespond($case);

    expect($response->getStatusCode())->toBe($case['status']);
    assertContract($response, $case['specPath'], $case['method']);

    if ($case['status'] === 304) {
        expect($response->getContent())->toBe('')
            ->and($response->headers->get('ETag'))->not->toBeEmpty()
            ->and($response->headers->get('Cache-Control'))->toContain('private')->toContain('max-age=0');
    }

    if ($case['status'] === 201) {
        expect($response->json('reference'))->toMatch('/^LD-\d{4,}$/');
    }

    if ($case['fixture'] !== null) {
        $fixture = contractFixture($case['fixture']);
        $body = $response->json();
        if ($case['op'] === 'getSitemap') {
            $body = contractNormaliseSitemap($body, $fixture[0]['lastModified']);
        }
        expect($body)->toEqual($fixture);
    }
})->with(contractCaseDataset());
