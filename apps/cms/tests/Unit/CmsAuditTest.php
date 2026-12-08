<?php

use Gigastack\Scripts\CmsAudit;

require_once dirname(__DIR__, 4).'/scripts/lib/CmsAudit.php';

function cmsPage(string $body, string $script = ''): string
{
    return '<!doctype html><html><head><title>Editor</title></head><body data-noun="page">'
        .$body.'<script>'.$script.'</script></body></html>';
}

it('reads limit, required and options', function () {
    $screen = CmsAudit::screen('x.html', cmsPage(
        '<label for="t">Title <span class="req">*</span></label><input id="t" type="text" data-limit="60" required>'
        .'<label for="p">Parent</label><select id="p"><option>Web</option><option>Brand</option></select>'
    ));

    expect($screen['fields'])->toHaveCount(2)
        ->and($screen['fields'][0])->toMatchArray(['name' => 'Title', 'type' => 'text', 'required' => true, 'limit' => 60])
        ->and($screen['fields'][1])->toMatchArray(['name' => 'Parent', 'type' => 'select', 'options' => ['Web', 'Brand']]);
});

it('prefers data-label and reads data-req, maxlength and accept', function () {
    $screen = CmsAudit::screen('x.html', cmsPage(
        '<label for="a">Ignored</label><input id="a" data-label="Alt text" data-req maxlength="7" type="file" accept="image/png">'
    ));

    expect($screen['fields'][0])->toMatchArray([
        'name' => 'Alt text', 'type' => 'file', 'required' => true, 'limit' => 7, 'accept' => 'image/png',
    ]);
});

it('folds a radio group into one field', function () {
    $screen = CmsAudit::screen('x.html', cmsPage(
        '<label><input type="radio" name="mode" value="l"> Light</label><label><input type="radio" name="mode" value="d"> Dark</label>'
    ));

    expect($screen['fields'])->toHaveCount(1)
        ->and($screen['fields'][0])->toMatchArray(['name' => 'mode', 'type' => 'radio', 'options' => ['Light', 'Dark']]);
});

it('reads repeaters once, not once per item', function () {
    $item = fn (int $n) => '<div class="repeat-item"><button data-remove aria-label="Remove FAQ '.$n.'"></button>'
        .'<label for="q'.$n.'">Question</label><input id="q'.$n.'" type="text"></div>';
    $screen = CmsAudit::screen('x.html', cmsPage(
        '<section><h2>FAQs</h2>'.$item(1).$item(2).'<button type="button" data-add="faq" data-max="8">Add FAQ</button></section>'
    ));

    expect($screen['repeaters'])->toBe([[
        'key' => 'faq', 'label' => 'FAQs', 'min' => 0, 'max' => 8, 'initial' => 2, 'fields' => ['Question (text)'],
    ]])
        ->and($screen['fields'])->toBe([])
        ->and($screen['buttons'])->toBe(['Add FAQ']);
});

it('names unlabelled fields', function () {
    $screen = CmsAudit::screen('x.html', cmsPage('<input type="search" placeholder="Search"><input id="q" type="text">'));

    expect(array_column($screen['fields'], 'name'))->toBe(['Search', 'q']);
});

it('collects states from data-status and the filename', function () {
    $screen = CmsAudit::screen('gigastack-technology-lead-detail-saved.html', cmsPage('<table><tr data-status="new"></tr><tr data-status="closed"></tr></table>'));

    expect($screen['states'])->toBe(['saved', 'data-status: closed, new'])
        ->and(CmsAudit::stateOf('gigastack-technology-user-edit-disable-confirm.html'))->toBe('disable-confirm')
        ->and(CmsAudit::stateOf('gigastack-technology-publish-confirm.html'))->toBeNull();
});

it('collects live-region and toast messages', function () {
    $screen = CmsAudit::screen('x.html', cmsPage(
        '<p role="alert">Fix the 2 errors below.</p><div aria-live="polite"></div>',
        "showToast('Saved'); toast(\"Draft discarded\");"
    ));

    expect($screen['messages'])->toBe(['Fix the 2 errors below.', 'Saved', 'Draft discarded']);
});

it('maps roles from the screen name and flags unmapped ones', function (string $file, string $role) {
    expect(CmsAudit::role($file))->toBe($role);
})->with([
    ['gigastack-technology-lead-inbox.html', 'Lead Manager, Administrator'],
    ['gigastack-technology-export-csv.html', 'Lead Manager, Administrator'],
    ['gigastack-technology-user-edit.html', 'Administrator'],
    ['gigastack-technology-site-settings.html', 'Administrator'],
    ['gigastack-technology-service-editor-cms.html', 'Content Editor, Administrator'],
    ['gigastack-technology-publish-confirm.html', 'Content Editor, Administrator'],
    ['gigastack-technology-sign-in-error.html', 'Public'],
    ['gigastack-technology-access-restricted.html', 'UNMAPPED'],
    ['gigastack-technology-dashboard.html', 'UNMAPPED'],
]);

it('renders deterministically with a summary', function () {
    $a = CmsAudit::screen('a.html', cmsPage('<input id="x" data-label="X" required>'));
    $b = CmsAudit::screen('b.html', cmsPage(''));
    $md = CmsAudit::render([$b, $a]);

    expect($md)->toBe(CmsAudit::render([$a, $b]))
        ->and($md)->toContain('| Screens | 2 |')
        ->and($md)->toContain('| UNMAPPED roles | 2 |')
        ->and(strpos($md, '## a.html'))->toBeLessThan(strpos($md, '## b.html'));
});

it('records the section each field belongs to', function () {
    $screen = CmsAudit::screen('x.html', cmsPage(
        '<section><h2>Hero</h2><input id="a" data-label="Intro"></section><section><h2>FAQs</h2><input id="b" data-label="Intro"></section><input id="c">'
    ));

    expect(array_column($screen['fields'], 'section'))->toBe(['Hero', 'FAQs', '']);
});

it('reads a repeater minimum from a "(min–max)" section heading', function () {
    $screen = CmsAudit::screen('x.html', cmsPage(
        '<section><h2>What’s included (3–9)</h2><div class="repeat-item"><input data-label="Item"></div>'
        .'<button data-add="inc" data-max="9">Add</button></section>'
    ));

    expect($screen['repeaters'][0])->toMatchArray(['min' => 3, 'max' => 9, 'initial' => 1]);
});

it('names a radio group by its aria-labelledby text', function () {
    $screen = CmsAudit::screen('x.html', cmsPage(
        '<span class="label" id="style-l">Style</span><div role="radiogroup" aria-labelledby="style-l">'
        .'<label><input type="radio" name="h-cta-style" value="a"> Solid</label><label><input type="radio" name="h-cta-style" value="b"> Outline</label></div>'
    ));

    expect($screen['fields'][0])->toMatchArray(['name' => 'Style', 'type' => 'radio', 'options' => ['Solid', 'Outline']]);
});

it('names a hidden upload by its field label, then by data-up-file', function () {
    $screen = CmsAudit::screen('x.html', cmsPage(
        '<div class="field"><span class="label">Main logo <span class="req">*</span></span><input type="file" hidden data-up-file="up-logo"></div>'
        .'<input type="file" hidden data-up-file="up-og">'
    ));

    expect(array_column($screen['fields'], 'name'))->toBe(['Main logo', 'up-og']);
});

it('records toast calls whole, marking the dynamic parts', function () {
    $screen = CmsAudit::screen('x.html', cmsPage('', implode(';', [
        'function toast(msg,undo){t.textContent=msg}',
        'toast("Invite sent to "+emailI.value.trim())',
        'toast(NAME[g]+" reset to the defaults in the draft.",function(){draft=prev})',
        'toast(!msgs.length?"User saved":"Saved with warnings")',
        'toast(msg,undo)',
        "showToast('Saved')",
    ])));

    expect($screen['messages'])->toBe([
        'Invite sent to {emailI.value.trim()}',
        '{NAME[g]} reset to the defaults in the draft.',
        '(dynamic) !msgs.length?"User saved":"Saved with warnings"',
        'Saved',
    ]);
});

it('names a radio group by the group aria-label', function () {
    $screen = CmsAudit::screen('x.html', cmsPage(
        '<div role="radiogroup" aria-label="Preview theme"><label><input type="radio" name="pv-mode"> Light</label></div>'
    ));

    expect($screen['fields'][0]['name'])->toBe('Preview theme');
});
