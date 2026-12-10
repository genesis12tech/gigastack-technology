<?php

use Illuminate\View\ViewException;

/**
 * C2 step 3: alerts, the toast with Undo, the confirm dialog, tabs and the repeater shell render the
 * reference/cms markup (article new, legal editor, validation error, media library, publish confirm, media
 * dialog, service editor). Their behaviour is covered in tests/Browser/ComponentsTest.php.
 */
describe('alert', function () {
    it('renders an info alert as a polite status', function () {
        $this->blade('<x-ui.alert title="New articles save as Draft until you publish them." text="Publish unlocks once the required fields are filled." />')
            ->assertSeeInOrder([
                '<div class="alert alert-info" role="status"><svg', 'class="icon lucide lucide-info"',
                '</svg><div class="alert-body"><strong>New articles save as Draft until you publish them.</strong><span>Publish unlocks once the required fields are filled.</span></div></div>',
            ], false);
    });

    it('renders a warning alert', function () {
        $this->blade('<x-ui.alert type="warning" title="Legal text must come from Gigastack Technology Pvt Ltd." />')
            ->assertSee('<div class="alert alert-warning" role="status"><svg', false)
            ->assertSee('class="icon lucide lucide-triangle-alert"', false);
    });

    it('renders an error alert that interrupts and can take focus, with a list body', function () {
        $this->blade('<x-ui.alert type="error" title="Check 1 field before saving."><ul><li><a href="#f2">Hero headline — add a headline</a></li></ul></x-ui.alert>')
            ->assertSee('<div class="alert alert-error" role="alert" tabindex="-1"><svg', false)
            ->assertSee('class="icon lucide lucide-circle-alert"', false)
            ->assertSee('<div class="alert-body"><strong>Check 1 field before saving.</strong><ul><li><a href="#f2">Hero headline — add a headline</a></li></ul></div></div>', false);
    });

    it('refuses an alert type the reference does not have', function () {
        $this->blade('<x-ui.alert type="success" title="Saved" />');
    })->throws(ViewException::class, 'Unknown alert type [success]');
});

describe('toast', function () {
    it('starts hidden, announces politely and carries an Undo button', function () {
        $this->blade('<x-ui.toast />')
            ->assertSee('<div class="toast is-hidden" id="toast" role="status" aria-live="polite"', false)
            ->assertSee('x-data="cmsToast(null)"', false)
            ->assertSee('class="icon lucide lucide-circle-check"', false)
            ->assertSee('class="icon lucide lucide-circle-alert"', false)
            ->assertSee('<button class="toast-action" type="button" hidden', false)
            ->assertSee('>Undo</button>', false);
    });

    it('shows a message flashed before a redirect', function () {
        session()->flash('toast', ['message' => 'Draft saved']);

        $this->blade('<x-ui.toast />')
            ->assertSee('x-data="cmsToast({&quot;message&quot;:&quot;Draft saved&quot;})"', false);
    });
});

describe('confirm dialog', function () {
    it('renders the publish confirmation as a hidden alert dialog', function () {
        $this->blade('<x-ui.confirm-modal name="publish" title="Publish this page?" confirm="Publish" action="publish">It will appear on the website within a minute.</x-ui.confirm-modal>')
            ->assertSee('<div class="dialog-layer" hidden', false)
            ->assertSee('<div class="dialog dialog-sm" role="alertdialog" aria-modal="true" aria-labelledby="publish-title" aria-describedby="publish-text"', false)
            ->assertSee('<h2 class="h3" id="publish-title">Publish this page?</h2><p class="muted" id="publish-text">It will appear on the website within a minute.</p>', false)
            ->assertSeeInOrder(['<div class="dialog-actions"><button class="btn btn-secondary" type="button"', '>Cancel</button><button class="btn btn-primary" type="button"', 'wire:click="publish"', '>Publish</button></div>'], false);
    });

    it('uses the danger button for a destructive confirmation', function () {
        $this->blade('<x-ui.confirm-modal name="remove" title="Remove this image?" confirm="Remove" variant="danger" action="remove">Pages that use it will show no image.</x-ui.confirm-modal>')
            ->assertSee('<button class="btn btn-danger" type="button"', false);
    });

    it('opens on its own name only', function () {
        $this->blade('<x-ui.confirm-modal name="publish" title="Publish?" confirm="Publish" action="publish">Text</x-ui.confirm-modal>')
            ->assertSee('x-on:open-confirm.window="if ($event.detail.name === \'publish\') show()"', false);
    });
});

describe('tabs', function () {
    it('renders the media dialog tabs with the first selected', function () {
        $this->blade(<<<'BLADE'
            <x-ui.tabs id="media" :tabs="['upload' => 'Upload', 'library' => 'Library']">
                <x-ui.tab-panel name="upload">Drop zone</x-ui.tab-panel>
                <x-ui.tab-panel name="library">Grid</x-ui.tab-panel>
            </x-ui.tabs>
            BLADE)
            ->assertSee('<div class="tabs" role="tablist"', false)
            ->assertSee('<button class="tab is-active" role="tab" type="button" id="media-tab-upload" aria-selected="true" aria-controls="media-panel-upload"', false)
            ->assertSee('<button class="tab" role="tab" type="button" id="media-tab-library" aria-selected="false" aria-controls="media-panel-library" tabindex="-1"', false)
            ->assertSee('<div class="tab-panel" id="media-panel-upload" role="tabpanel" aria-labelledby="media-tab-upload"', false)
            ->assertSee('<div class="tab-panel" id="media-panel-library" role="tabpanel" aria-labelledby="media-tab-library" hidden', false);
    });

    it('can start on another tab', function () {
        $this->blade(<<<'BLADE'
            <x-ui.tabs id="media" :tabs="['upload' => 'Upload', 'library' => 'Library']" selected="library">
                <x-ui.tab-panel name="upload">Drop zone</x-ui.tab-panel>
                <x-ui.tab-panel name="library">Grid</x-ui.tab-panel>
            </x-ui.tabs>
            BLADE)
            ->assertSee('id="media-tab-library" aria-selected="true"', false)
            ->assertSee('<div class="tab-panel" id="media-panel-upload" role="tabpanel" aria-labelledby="media-tab-upload" hidden', false);
    });
});

describe('repeater', function () {
    function repeaterMarkup(int $count, int $min = 4, int $max = 6): string
    {
        $items = '';
        for ($i = 1; $i <= $count; $i++) {
            $items .= "<x-ui.repeater-item name=\"Item {$i}\" remove=\"removeItem({$i})\">Fields {$i}</x-ui.repeater-item>";
        }

        return "<x-ui.repeater title=\"What you get\" :count=\"{$count}\" :min=\"{$min}\" :max=\"{$max}\" add=\"addItem\" add-label=\"Add item\">{$items}</x-ui.repeater>";
    }

    it('renders the service editor section with numbered items and the allowed range', function () {
        $this->blade(repeaterMarkup(5))
            ->assertSee('<section class="card card-pad field-group"><div class="field-group-head"><h2 class="h4">What you get <span class="optional">(4–6)</span></h2></div>', false)
            ->assertSee('<div class="repeat-item"><div class="repeat-head"><span class="repeat-name">Item 1</span><button class="btn btn-ghost" type="button" aria-label="Remove Item 1" wire:click="removeItem(1)"><svg', false)
            ->assertSee('<button class="btn btn-secondary btn-sm" type="button" wire:click="addItem"><svg', false)
            ->assertSee('</svg> Add item</button></section>', false);
    });

    it('shows one number when the count is fixed', function () {
        $this->blade(repeaterMarkup(4, 4, 4))->assertSee('<span class="optional">(4)</span>', false);
    });

    it('stops adding at the maximum', function () {
        $this->blade(repeaterMarkup(6))
            ->assertSee('<button class="btn btn-secondary btn-sm" type="button" wire:click="addItem" disabled aria-disabled="true">', false);
    });

    it('stops removing at the minimum', function () {
        $this->blade(repeaterMarkup(4))
            ->assertSee('aria-label="Remove Item 4" wire:click="removeItem(4)" disabled', false);
    });

    it('allows removing above the minimum', function () {
        $this->blade(repeaterMarkup(5))
            ->assertDontSee('wire:click="removeItem(5)" disabled', false);
    });
});
