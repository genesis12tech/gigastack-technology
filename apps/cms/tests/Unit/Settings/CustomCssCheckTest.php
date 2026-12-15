<?php

use App\Domain\Settings\CustomCssCheck;

/*
| Advanced › Custom CSS, "Checked for syntax errors before publishing" (FR-C15): a tokeniser, not a parser.
| Each problem names the line it starts on.
*/

it('passes balanced CSS, with braces and quotes inside strings and comments', function () {
    $css = <<<'CSS'
    .card { border: 1px solid red; }
    /* a { comment } with "quotes" */
    .quote::before { content: "{"; }
    @media (min-width: 40em) {
      a[href^='/'] { color: rgb(0 0 0 / .5); }
    }
    CSS;

    expect(CustomCssCheck::problems($css))->toBe([])
        ->and(CustomCssCheck::problems(''))->toBe([]);
});

it('reports each problem on the line it starts', function (string $css, int $line, string $problem) {
    expect(CustomCssCheck::problems($css))->toBe([['line' => $line, 'problem' => $problem]]);
})->with([
    'unclosed {' => [".a { color: red; }\n.b {\n  color: blue;", 2, 'unclosed {'],
    'stray }' => [".a { color: red; }\n}\n", 2, 'unexpected }'],
    'unclosed string' => [".a {\n  content: \"open;\n}", 2, 'unclosed string'],
    'unclosed comment' => [".a { color: red; }\n\n/* never closed", 3, 'unclosed comment'],
    '</style>' => [".a { color: red; }\n</style><script>alert(1)</script>", 2, '</style> isn’t allowed'],
    '@import' => ["\n@import url(https://example.com/x.css);", 2, '@import isn’t allowed'],
    'expression(' => [".a {\n  width: expression(alert(1));\n}", 2, 'expression() isn’t allowed'],
]);

it('formats a problem for the publish summary', function () {
    expect(CustomCssCheck::message(['line' => 4, 'problem' => 'unclosed {']))->toBe('Custom CSS: unclosed { on line 4.');
});
