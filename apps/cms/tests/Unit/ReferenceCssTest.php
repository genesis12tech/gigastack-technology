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

it('copies the CMS shell styles from the reference dashboard verbatim', function () {
    expect(cmsCss('shell.css'))->toContain(
        referenceCss('dashboard', '/* ========== CMS shell ========== */', '/* end side-sub */')."\n/* end side-sub */"
    );
});
