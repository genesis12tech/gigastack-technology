<?php

use Illuminate\View\ViewException;

/**
 * C2 step 3: buttons and form controls render the reference/cms markup (page editor, validation error,
 * SEO panel, case study editor) with the accessibility wiring the reference has.
 */
describe('button', function () {
    it('is a primary button by default, never a submit by accident', function () {
        $this->blade('<x-ui.button>Save draft</x-ui.button>')
            ->assertSee('<button class="btn btn-primary" type="button">Save draft</button>', false);
    });

    it('takes a variant, a small size and a leading icon', function () {
        $this->blade('<x-ui.button variant="secondary" size="sm" icon="plus">Add item</x-ui.button>')
            ->assertSee('<button class="btn btn-secondary btn-sm" type="button"><svg', false)
            ->assertSee('class="icon-sm lucide lucide-plus"', false)
            ->assertSee('</svg> Add item</button>', false);
    });

    it('renders a link when given an href', function () {
        $this->blade('<x-ui.button href="/pages/new" icon="plus">Add new</x-ui.button>')
            ->assertSee('<a class="btn btn-primary" href="/pages/new"><svg', false)
            ->assertDontSee('type="button"', false);
    });

    it('renders an icon-only button with its accessible name', function () {
        $this->blade('<x-ui.button variant="icon" icon="x" label="Close" />')
            ->assertSee('<button class="btn btn-icon" type="button" aria-label="Close"><svg', false)
            ->assertSee('class="icon lucide lucide-x"', false);
    });

    it('renders the ghost remove button from the repeater', function () {
        $this->blade('<x-ui.button variant="ghost" icon="trash-2" label="Remove Item 1" />')
            ->assertSee('<button class="btn btn-ghost" type="button" aria-label="Remove Item 1"><svg', false)
            ->assertSee('class="icon-sm lucide lucide-trash-2"', false);
    });

    it('passes the type, extra classes and Livewire attributes through', function () {
        $this->blade('<x-ui.button type="submit" variant="danger" class="btn-block" wire:click="remove" disabled>Remove</x-ui.button>')
            ->assertSee('class="btn btn-danger btn-block"', false)
            ->assertSee('type="submit"', false)
            ->assertSee('wire:click="remove"', false)
            ->assertSee('disabled', false);
    });

    it('refuses a variant the reference does not have', function () {
        $this->blade('<x-ui.button variant="tertiary">Nope</x-ui.button>');
    })->throws(ViewException::class, 'Unknown button variant [tertiary]');
});

describe('field', function () {
    it('wraps a text input with its label', function () {
        $this->blade('<x-ui.field for="f1" label="Hero eyebrow"><x-ui.input id="f1" value="Web design" /></x-ui.field>')
            ->assertSee('<div class="field"><label class="label" for="f1">Hero eyebrow</label><label class="input"><input id="f1" type="text" value="Web design"></label></div>', false);
    });

    it('spans both columns when full', function () {
        $this->blade('<x-ui.field for="f1" label="Hero text" full><x-ui.input id="f1" /></x-ui.field>')
            ->assertSee('<div class="field field-full">', false);
    });

    it('marks a required field and its input', function () {
        $this->blade('<x-ui.field for="f2" label="Hero headline" required><x-ui.input id="f2" /></x-ui.field>')
            ->assertSee('<label class="label" for="f2">Hero headline <span class="req" aria-hidden="true">*</span></label>', false)
            ->assertSee('<input id="f2" type="text" required>', false);
    });

    it('links a hint to its input', function () {
        $this->blade('<x-ui.field for="f3" label="Highlighted phrase" hint="Shown in the gradient."><x-ui.input id="f3" /></x-ui.field>')
            ->assertSee('<input id="f3" type="text" aria-describedby="f3-hint">', false)
            ->assertSee('<span class="hint" id="f3-hint">Shown in the gradient.</span>', false);
    });

    it('shows an error the way the validation-error screen does', function () {
        $this->blade('<x-ui.field for="f2" label="Hero headline" error="Add a hero headline." hint="Keep it short."><x-ui.input id="f2" /></x-ui.field>')
            ->assertSee('<label class="input is-error"><input id="f2" type="text" aria-invalid="true" aria-describedby="f2-err f2-hint"><svg', false)
            ->assertSee('class="icon err-icon lucide lucide-circle-alert"', false)
            ->assertSeeInOrder(['<span class="error-text" id="f2-err"><svg', 'class="icon-sm lucide lucide-circle-alert"', '</svg> Add a hero headline.</span>', '<span class="hint" id="f2-hint">'], false);
    });

    it('takes the error from the validation bag by name', function () {
        $this->withViewErrors(['title' => 'Add a title.'])
            ->blade('<x-ui.field for="title" name="title" label="Title"><x-ui.input id="title" /></x-ui.field>')
            ->assertSee('class="input is-error"', false)
            ->assertSee('</svg> Add a title.</span>', false);
    });

    it('counts characters against the limit, as the SEO panel does', function () {
        $this->blade('<x-ui.field for="meta-title" label="Meta title" :max="60" value="A title of eleven"><x-ui.input id="meta-title" /></x-ui.field>')
            ->assertSee('aria-describedby="meta-title-count"', false)
            ->assertSee('<div class="counter-row"><span class="counter" id="meta-title-count" x-bind:class="{ \'is-error\': count > 60 }"><svg', false)
            ->assertSee('<span class="count-num" x-text="count + \' / 60\'">17 / 60</span></span></div>', false);
    });

    it('marks the counter over the limit', function () {
        $this->blade('<x-ui.field for="meta-title" label="Meta title" :max="5" value="Too long"><x-ui.input id="meta-title" /></x-ui.field>')
            ->assertSee('<span class="counter is-error" id="meta-title-count"', false)
            ->assertSee('>8 / 5</span>', false);
    });

    it('counts characters, not bytes', function () {
        $this->blade('<x-ui.field for="t" label="Title" :max="60" value="Café — naïve"><x-ui.input id="t" /></x-ui.field>')
            ->assertSee('>12 / 60</span>', false);
    });

    it('needs no script for a field without a counter', function () {
        $this->blade('<x-ui.field for="f1" label="Title"><x-ui.input id="f1" /></x-ui.field>')
            ->assertDontSee('x-data', false);
    });
});

describe('controls', function () {
    it('renders an input with a leading icon and passes wire:model through', function () {
        $this->blade('<x-ui.input id="q" type="search" icon="eye" placeholder="Search" wire:model.live="search" />')
            ->assertSee('<label class="input"><svg', false)
            ->assertSee('class="icon lucide lucide-eye"', false)
            ->assertSee('<input id="q" type="search" placeholder="Search" wire:model.live="search">', false);
    });

    it('renders a select with options, the selected value and the chevron', function () {
        $this->blade('<x-ui.select id="status" aria-label="Status" value="draft" :options="[\'\' => \'All statuses\', \'published\' => \'Published\', \'draft\' => \'Draft\']" />')
            ->assertSee('<label class="input select"><select id="status" aria-label="Status"><option value="">All statuses</option><option value="published">Published</option><option value="draft" selected>Draft</option></select><svg', false)
            ->assertSee('class="icon lucide lucide-chevron-down"', false);
    });

    it('renders a textarea in the input frame', function () {
        $this->blade('<x-ui.field for="f4" label="Hero text"><x-ui.textarea id="f4" value="We design and build." /></x-ui.field>')
            ->assertSee('<label class="input textarea"><textarea id="f4" rows="4">We design and build.</textarea></label>', false);
    });

    it('renders a toggle as a switch with its label', function () {
        $this->blade('<x-ui.toggle id="sample-tag" :on="true">Show “Sample case study” tag</x-ui.toggle>')
            ->assertSee('<label class="switch-row"', false)
            ->assertSee('<button type="button" class="switch is-on" role="switch" aria-checked="true" id="sample-tag" aria-labelledby="sample-tag-label"', false)
            ->assertSee('</button> <span id="sample-tag-label">Show “Sample case study” tag</span></label>', false);
    });

    it('renders an off toggle', function () {
        $this->blade('<x-ui.toggle id="t">Off</x-ui.toggle>')
            ->assertSee('class="switch" role="switch" aria-checked="false"', false);
    });

    it('binds a toggle to Livewire with wire:model', function () {
        $this->blade('<x-ui.toggle id="t" wire:model="sample">Sample</x-ui.toggle>')
            ->assertSee('x-modelable="on"', false)
            ->assertSee('wire:model="sample"', false);
    });

    it('renders a checkbox as the reference check row', function () {
        $this->blade('<x-ui.checkbox id="r1-ok" checked>Verified by client</x-ui.checkbox>')
            ->assertSee('<label class="check-row"><input type="checkbox" class="checkbox-input" id="r1-ok" checked><span class="checkbox" aria-hidden="true"><svg', false)
            ->assertSee('class="icon-sm lucide lucide-check"', false)
            ->assertSee('</svg></span> Verified by client</label>', false);
    });
});

describe('controls given their own name', function () {
    it('renders with its own name attribute and the field\'s error', function (string $control) {
        $this->withViewErrors(['seo_title' => 'Keep the SEO title to 60 characters.'])
            ->blade("<x-ui.field for=\"t\" name=\"seo_title\" label=\"SEO title\">{$control}</x-ui.field>")
            ->assertSee('name="seo_title"', false)
            ->assertSee('aria-invalid="true" aria-describedby="t-err"', false)
            ->assertSee('Keep the SEO title to 60 characters.');
    })->with([
        'input' => '<x-ui.input name="seo_title" />',
        'select' => '<x-ui.select name="seo_title" :options="[\'a\' => \'A\']" />',
        'textarea' => '<x-ui.textarea name="seo_title" />',
    ]);

    it('keeps a required attribute given to the control', function () {
        $this->blade('<x-ui.field for="t" label="Title"><x-ui.input name="title" required /></x-ui.field>')
            ->assertSee('name="title" required', false);
    });
});

describe('attribute escaping', function () {
    it('escapes a passed-down value once, so an apostrophe or a Livewire call survives', function () {
        $this->blade('<x-ui.field for="h" label="Highlighted phrase"><x-ui.input :value="$value" /></x-ui.field><x-ui.button wire:click="removeItem(\'hero.buttons\', {{ 1 }})">Remove</x-ui.button>', ['value' => "Let's talk it through."])
            ->assertSee('value="Let&#039;s talk it through."', false)
            ->assertSee('wire:click="removeItem(&#039;hero.buttons&#039;, 1)"', false)
            ->assertDontSee('&amp;#039;', false);
    });
});
