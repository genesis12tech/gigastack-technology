<?php

use App\Domain\Media\SvgSanitiser;

/*
| SVG logos and favicons are stored as uploaded (C7 plan ruling), so they must be plain drawings: no scripts,
| event handlers, embedded HTML, external links or entities.
*/

it('passes a plain SVG with internal references and an embedded PNG', function () {
    expect(SvgSanitiser::check(svgDocument('clean')))->toBeTrue();
});

it('refuses an SVG with active content or external links', function (string $kind) {
    expect(SvgSanitiser::check(svgDocument($kind)))->toBeFalse();
})->with(['script', 'onload', 'foreign', 'external', 'javascript', 'entity', 'style']);

it('refuses what is not an SVG at all', function (string $text) {
    expect(SvgSanitiser::check($text))->toBeFalse();
})->with(['', 'not xml', '<html><body/></html>', '<svg']);
