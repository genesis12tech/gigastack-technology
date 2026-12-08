<?php

declare(strict_types=1);

/*
 * pnpm audit:cms — audits every screen in reference/cms into docs/audit-cms.md. Safe to re-run.
 */

use Gigastack\Scripts\CmsAudit;

require __DIR__.'/lib/CmsAudit.php';

$root = dirname(__DIR__);
$files = glob($root.'/reference/cms/*.html') ?: [];
sort($files);

$screens = [];
foreach ($files as $path) {
    $screens[] = CmsAudit::screen(basename($path), (string) file_get_contents($path));
}

$markdown = CmsAudit::render($screens);
file_put_contents($root.'/docs/audit-cms.md', $markdown);

$start = (int) strpos($markdown, '## Summary');
$end = strpos($markdown, "\n## ", $start + 1);
echo trim(substr($markdown, $start, $end === false ? null : $end - $start)), PHP_EOL;
