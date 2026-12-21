<?php

namespace App\Domain\Settings;

/**
 * Advanced › Custom CSS, "Checked for syntax errors before publishing" (FR-C15). A tokeniser, not a parser:
 * it finds braces that don't pair up, strings and comments that never close, and the three things that
 * could reach outside the style sheet (</style, @import, expression()). Each problem names its line.
 *
 * @phpstan-type CssProblem array{line: int, problem: string}
 */
final class CustomCssCheck
{
    /** Searched for anywhere, comments and strings included: a </style inside a comment still ends the tag. */
    private const array FORBIDDEN = [
        '</style' => '</style> isn’t allowed',
        '@import' => '@import isn’t allowed',
        'expression(' => 'expression() isn’t allowed',
    ];

    /**
     * @return list<CssProblem>
     */
    public static function problems(string $css): array
    {
        $problems = [];
        foreach (self::FORBIDDEN as $needle => $problem) {
            $at = stripos($css, $needle);
            if ($at !== false) {
                $problems[] = ['line' => self::lineAt($css, $at), 'problem' => $problem];
            }
        }

        $problems = [...$problems, ...self::structure($css)];
        usort($problems, fn (array $a, array $b): int => $a['line'] <=> $b['line']);

        return $problems;
    }

    /**
     * "Custom CSS: {problem} on line {n}." for the publish summary.
     *
     * @param  CssProblem  $problem
     */
    public static function message(array $problem): string
    {
        return 'Custom CSS: '.$problem['problem'].' on line '.$problem['line'].'.';
    }

    /**
     * Walks the CSS once: braces outside strings and comments must pair; strings end on their line.
     *
     * @return list<CssProblem>
     */
    private static function structure(string $css): array
    {
        $problems = [];
        $open = [];
        $line = 1;
        $length = strlen($css);

        for ($i = 0; $i < $length; $i++) {
            $char = $css[$i];
            if ($char === "\n") {
                $line++;
            } elseif ($char === '/' && ($css[$i + 1] ?? '') === '*') {
                $end = strpos($css, '*/', $i + 2);
                if ($end === false) {
                    $problems[] = ['line' => $line, 'problem' => 'unclosed comment'];
                    break;
                }
                $line += substr_count($css, "\n", $i, $end - $i);
                $i = $end + 1;
            } elseif ($char === '"' || $char === "'") {
                $start = $line;
                for ($i++; $i < $length && $css[$i] !== $char; $i++) {
                    if ($css[$i] === '\\') {
                        $i++;
                    } elseif ($css[$i] === "\n") {
                        break;
                    }
                }
                if ($i >= $length || $css[$i] !== $char) {
                    $problems[] = ['line' => $start, 'problem' => 'unclosed string'];
                    if ($i < $length) {
                        $line++;
                    }
                }
            } elseif ($char === '{') {
                $open[] = $line;
            } elseif ($char === '}') {
                if (array_pop($open) === null) {
                    $problems[] = ['line' => $line, 'problem' => 'unexpected }'];
                }
            }
        }

        foreach ($open as $at) {
            $problems[] = ['line' => $at, 'problem' => 'unclosed {'];
        }

        return $problems;
    }

    private static function lineAt(string $css, int $offset): int
    {
        return substr_count($css, "\n", 0, $offset) + 1;
    }
}
