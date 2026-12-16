<?php

/**
 * The admin CSS is copied from reference/cms, never rewritten (CLAUDE.md: the reference wins). These
 * tests fail when a copy drifts from the reference screens.
 */
function referenceCms(string $screen): string
{
    return (string) file_get_contents(dirname(__DIR__, 4).'/reference/cms/gigastack-technology-'.$screen.'.html');
}

/**
 * The reference's inline <style>, from the first comment after $from up to (not including) $to.
 */
function referenceCss(string $screen, string $from, string $to): string
{
    preg_match('#<style>(.*?)</style>#s', referenceCms($screen), $style);
    $css = $style[1];
    $start = strpos($css, $from);
    $end = strpos($css, $to, (int) $start);

    expect($start)->not->toBeFalse()->and($end)->not->toBeFalse();

    return trim(substr($css, (int) $start, (int) $end - (int) $start));
}

function cmsCss(string $file): string
{
    return str_replace("\r\n", "\n", (string) file_get_contents(dirname(__DIR__, 2).'/resources/css/'.$file));
}

it('carries every token declared by every reference CMS screen, unchanged', function () {
    $tokens = cmsCss('tokens.css');
    $screens = glob(dirname(__DIR__, 4).'/reference/cms/gigastack-technology-*.html');

    expect($screens)->not->toBeEmpty();

    foreach ($screens as $path) {
        $screen = basename($path, '.html');
        preg_match('#<style>(.*?)/\* ========== base ========== \*/#s', (string) file_get_contents($path), $block);
        preg_match_all('#--[a-z0-9-]+:[^;}]+#', $block[1] ?? '', $declarations);

        expect($declarations[0])->not->toBeEmpty("{$screen} has no token block");

        foreach ($declarations[0] as $declaration) {
            expect($tokens)->toContain($declaration);
        }
    }
});

it('keeps the sign-in screen on its own token block, exactly as the sign-in reference declares it', function () {
    preg_match('#<style>\s*(.*?)\s*/\* ========== base ========== \*/#s', referenceCms('sign-in'), $block);

    expect(cmsCss('tokens-sign-in.css'))->toContain(str_replace("\r\n", "\n", $block[1]));
});

it('copies the base styles from the reference dashboard verbatim', function () {
    expect(cmsCss('base.css'))->toContain(
        referenceCss('dashboard', '/* ========== base ========== */', '/* ========== CMS shell ========== */')
    );
});

it('copies every component rule verbatim from a reference CMS screen', function () {
    $reference = implode("\n", array_map(
        fn (string $path): string => str_replace("\r\n", "\n", (string) file_get_contents($path)),
        glob(dirname(__DIR__, 4).'/reference/cms/gigastack-technology-*.html') ?: [],
    ));
    [$copied] = explode('/* ---- CMS additions, not in the reference ---- */', cmsCss('components.css'));
    $rules = array_filter(explode("\n", (string) preg_replace('#/\*.*?\*/#s', '', $copied)), fn (string $line): bool => trim($line) !== '');

    expect($rules)->toHaveCount(165);

    foreach ($rules as $rule) {
        // An @media or @supports line holds one rule; the reference writes the at-rule around it.
        $inner = preg_match('#^@(media|supports)[^{]*\{(.*)\}$#', $rule, $m) === 1 ? $m[2] : $rule;

        expect(str_contains($reference, $inner))->toBeTrue("Not in any reference screen: {$rule}");
    }
});

it('copies the CMS shell styles from the reference dashboard verbatim', function () {
    expect(cmsCss('shell.css'))->toContain(
        referenceCss('dashboard', '/* ========== CMS shell ========== */', '/* end side-sub */')."\n/* end side-sub */"
    );
});

it('styles every class the component library puts in its markup', function () {
    $css = implode("\n", array_map(
        fn (string $file): string => (string) file_get_contents(__DIR__.'/../../resources/css/'.$file),
        ['tokens.css', 'base.css', 'shell.css', 'components.css', 'editor.css'],
    ));
    $views = implode("\n", array_map(
        fn (string $path): string => (string) file_get_contents($path),
        glob(__DIR__.'/../../resources/views/components/ui/*.blade.php') ?: [],
    ));

    // Static class attributes only: x-bind:class holds Alpine expressions; a name built from {{ }} is checked by its own test.
    preg_match_all('/(?<![:\w-])class="([^"]*)"/', $views, $matches);
    $classes = collect($matches[1])
        ->flatMap(fn (string $value): array => preg_split('/\s+/', (string) preg_replace('/\{\{.*?\}\}|@\w+\s*\(.*?\)/', ' ', $value)) ?: [])
        ->filter(fn (string $class): bool => (bool) preg_match('/^[a-z][a-z0-9-]*[a-z0-9]$/', $class))
        // Script hooks the reference uses without styling them.
        ->reject(fn (string $class): bool => in_array($class, ['count-num', 'repeat-name'], true))
        ->unique()
        ->values();

    expect($classes)->not->toBeEmpty();
    $classes->each(fn (string $class) => expect(preg_match('/\.'.preg_quote($class, '/').'(?![\w-])/', $css))
        ->toBe(1, "No rule styles .{$class}"));
});

it('copies the site settings and preview styles verbatim from the settings reference', function () {
    expect(cmsCss('settings.css'))->toContain(
        referenceCss('site-settings', '/* ===== site settings ===== */', '/* side-sub */')
    );
});
