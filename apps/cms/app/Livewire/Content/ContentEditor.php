<?php

namespace App\Livewire\Content;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\Actions\CreateDraft;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\SaveDraft;
use App\Domain\Publishing\Actions\UnpublishContent;
use App\Domain\Publishing\Publishable;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use LogicException;
use Throwable;

/**
 * The editor bar and its states (reference/cms page-editor-*): Save draft, Preview, Publish and, while
 * published, Unpublish. Save checks the editor's required fields; Publish also checks the publish rules and
 * the whole contract payload. A check that fails lists every field in a summary that takes focus; a save
 * the server could not finish keeps the input and offers Retry. Each editor maps its fields to the payload.
 *
 * Field rules: payload key (`*` for a repeater index) => label (`:n` is the item number) and, per rule, the
 * inline message and the summary phrase: ['label' => 'Hero headline', 'rules' => ['required' => ['Add a
 * hero headline.', 'add a headline']]].
 *
 * @phpstan-type FieldRules array<string, array{label: string, rules: array<string, array{0: string, 1: string}>}>
 */
abstract class ContentEditor extends Component
{
    /**
     * The payload as the fields show it.
     *
     * @var array<string, mixed>
     */
    public array $form = [];

    /** The save note: "saved", "published" or "unpublished", then the time. */
    public string $savedLabel = 'saved';

    public string $savedAt = '';

    /** The last save failed on the server; the input stays and Retry is offered. */
    public bool $failed = false;

    abstract public function item(): Model&Publishable;

    /**
     * What the confirm dialogs call this item: "Publish this page?".
     */
    abstract public function noun(): string;

    /**
     * Where Back goes, and its label (reference: "Pages").
     *
     * @return array{label: string, href: string}
     */
    abstract public function back(): array;

    /**
     * The editor heading.
     */
    abstract public function heading(): string;

    /**
     * The fields shown from a payload.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    abstract protected function toForm(array $payload): array;

    /**
     * The payload saved from the fields (the stored draft is kept for anything the editor does not show).
     *
     * @param  array<string, mixed>  $draft
     * @return array<string, mixed>
     */
    abstract protected function toPayload(array $draft): array;

    /**
     * Checked on Save draft and Publish.
     *
     * @return FieldRules
     */
    abstract protected function fields(): array;

    /**
     * Checked on Publish only.
     *
     * @return FieldRules
     */
    protected function publishFields(): array
    {
        return [];
    }

    /**
     * A new item (reference/cms *-new): not saved yet. Its first Save draft or Publish creates it, and the
     * editor then moves to its own address.
     */
    public function isNew(): bool
    {
        return ! $this->item()->exists;
    }

    /**
     * The field that names the item; on a new item it fills the slug and the heading.
     */
    public function namePath(): string
    {
        return 'title';
    }

    /**
     * Where the item lives on the website, before its slug: "/case-studies/".
     */
    public function addressBase(): string
    {
        return (string) preg_replace('#[^/]*$#', '', $this->item()->websitePath());
    }

    /**
     * The heading and tab title of a new item: "New case study".
     */
    public function newHeading(): string
    {
        return 'New '.$this->noun();
    }

    /**
     * The info alert of a new item (reference/cms *-new).
     *
     * @return array{title: string, hint: string, ready: string}
     */
    public function newNotice(): array
    {
        return [
            'title' => 'New '.str($this->noun())->plural().' save as Draft until you publish them.',
            'hint' => 'Publish unlocks once the required fields are filled.',
            'ready' => 'All required fields are filled — you can publish.',
        ];
    }

    /**
     * The editor's address once the item exists.
     */
    public function editUrl(): string
    {
        throw new LogicException(static::class.' has no address for a saved item.');
    }

    /**
     * The payload a new item starts from.
     *
     * @return array<string, mixed>
     */
    protected function blankDraft(): array
    {
        throw new LogicException(static::class.' cannot create new items.');
    }

    /**
     * The saved draft, or the blank payload of a new item.
     *
     * @return array<string, mixed>
     */
    protected function storedDraft(): array
    {
        $item = $this->item();
        /** @var array<string, mixed> $draft */
        $draft = $item->exists ? (array) $item->getAttribute('draft') : $this->blankDraft();

        return $draft;
    }

    /**
     * Editing needs `update` on the item; a new item needs `create` on its type.
     */
    private function authorizeItem(string $ability): void
    {
        $item = $this->item();
        $item->exists ? $this->authorize($ability, $item) : $this->authorize('create', $item::class);
    }

    /**
     * After the first save: the editor moves to the new item's address and says what happened there.
     */
    private function openCreated(string $message): void
    {
        session()->flash('toast', ['message' => $message]);
        $this->redirect($this->editUrl());
    }

    protected function loadForm(): void
    {
        $item = $this->item();
        $this->form = $this->toForm($this->storedDraft());
        $updated = $item->getAttribute('updated_at');
        $this->savedLabel = 'saved';
        $this->savedAt = $updated instanceof Carbon ? $this->clock($updated) : '';
    }

    public function save(SaveDraft $save): void
    {
        $this->authorizeItem('update');
        $new = $this->isNew();

        if ($this->check($this->fields()) && $this->store($save)) {
            if ($new) {
                $this->openCreated('Draft saved');

                return;
            }
            $this->noteSaved('saved');
            $this->dispatch('toast', message: 'Draft saved');
        }
    }

    /**
     * Retry after a server failure: the same save, with the same input.
     */
    public function retry(SaveDraft $save): void
    {
        $this->save($save);
    }

    /**
     * Publish asks first (S29), once the fields pass.
     */
    public function requestPublish(): void
    {
        $this->authorizeItem('publish');

        if ($this->check([...$this->fields(), ...$this->publishFields()])) {
            $this->dispatch('open-confirm', name: 'publish');
        }
    }

    public function publish(SaveDraft $save, PublishContent $publish): void
    {
        $item = $this->item();
        $this->authorizeItem('publish');
        $new = $this->isNew();

        if (! $this->check([...$this->fields(), ...$this->publishFields()]) || ! $this->store($save)) {
            return;
        }

        try {
            $publish->handle($item, $this->user());
        } catch (ValidationException $e) {
            $this->showErrors($this->formErrors($e->errors()));

            return;
        } catch (Throwable $e) {
            report($e);
            $this->failed = true;

            return;
        }

        if ($new) {
            $this->openCreated('Published. It will appear on the website within a minute.');

            return;
        }
        $this->noteSaved('published');
        $this->dispatch('toast', message: 'Published. It will appear on the website within a minute.');
    }

    public function unpublish(UnpublishContent $unpublish): void
    {
        $item = $this->item();
        $this->authorize('unpublish', $item);

        try {
            $unpublish->handle($item, $this->user());
        } catch (Throwable $e) {
            report($e);
            $this->failed = true;

            return;
        }

        $this->noteSaved('unpublished');
        $this->dispatch('toast', message: 'Unpublished. Its link now shows ‘page not found’.');
    }

    public function isPublished(): bool
    {
        return $this->item()->getAttribute('status') === ContentStatus::Published;
    }

    /**
     * The validation summary: each failing field, linked to its input, in form order.
     *
     * @return list<array{id: string, text: string}>
     */
    public function summary(): array
    {
        $rules = [...$this->fields(), ...$this->publishFields()];
        $items = [];

        foreach ($this->getErrorBag()->keys() as $key) {
            $path = (string) preg_replace('/^form\./', '', $key);
            [$label, $phrase] = $this->describe($rules, $path, (string) $this->getErrorBag()->first($key));
            $items[] = ['id' => self::fieldId($path), 'text' => $label.' — '.$phrase];
        }

        return $items;
    }

    /**
     * The input id for a payload key: hero.headline -> f-hero-headline.
     */
    public static function fieldId(string $path): string
    {
        return 'f-'.str_replace(['.', '_'], '-', $path);
    }

    /**
     * Move a repeater item (wire:sort): the item at index $from goes to $position.
     */
    public function reorder(string $path, int|string $from, int $position): void
    {
        /** @var list<mixed> $items */
        $items = array_values((array) data_get($this->form, $path, []));
        $from = (int) $from;

        if (! array_key_exists($from, $items)) {
            return;
        }

        $moved = array_splice($items, $from, 1);
        array_splice($items, max(0, min($position, count($items))), 0, $moved);
        data_set($this->form, $path, $items);
    }

    /**
     * Remove a repeater item.
     */
    public function removeItem(string $path, int $index): void
    {
        /** @var list<mixed> $items */
        $items = array_values((array) data_get($this->form, $path, []));
        unset($items[$index]);
        data_set($this->form, $path, array_values($items));
        $this->resetErrorBag();
    }

    /**
     * The Add media dialog's choice (FR-C08): the field gets the library image as the contract's Media
     * object, with the alt text given in the dialog. Only image fields take one; a gallery fills its next
     * slot at most, up to the contract's two images.
     */
    #[On('media-chosen')]
    public function useMedia(string $path, string $assetId, string $alt): void
    {
        if (! $this->mediaPath($path)) {
            return;
        }
        if (preg_match('/^gallery\.([01])$/', $path, $match) && (int) $match[1] > count((array) data_get($this->form, 'gallery', []))) {
            return;
        }

        $asset = MediaAsset::query()->findOrFail($assetId);
        $this->authorize('view', $asset);
        data_set($this->form, $path, $asset->toMedia($alt));
        $this->resetErrorBag();
    }

    /**
     * The image fields the Add media dialog may fill.
     */
    protected function mediaPath(string $path): bool
    {
        return preg_match('/^(featuredImage|hero\.image|seo\.socialImage|gallery\.[01])$/', $path) === 1;
    }

    /**
     * Select or deselect a chip (homepage featured content); at most $max stay selected.
     */
    public function toggleChip(string $path, string $value, int $max): void
    {
        /** @var list<string> $selected */
        $selected = array_values((array) data_get($this->form, $path, []));

        if (in_array($value, $selected, true)) {
            $selected = array_values(array_diff($selected, [$value]));
        } elseif (count($selected) < $max) {
            $selected[] = $value;
        }

        data_set($this->form, $path, $selected);
    }

    /**
     * Add an empty repeater item.
     *
     * @param  array<string, mixed>  $blank
     */
    protected function appendItem(string $path, array $blank): void
    {
        /** @var list<mixed> $items */
        $items = array_values((array) data_get($this->form, $path, []));
        $items[] = $blank;
        data_set($this->form, $path, $items);
    }

    /**
     * The SEO panel's rules (S13): 60 and 160 characters.
     *
     * @return FieldRules
     */
    protected function seoFields(): array
    {
        return [
            'seo.metaTitle' => ['label' => 'Meta title', 'rules' => ['nullable' => ['', ''], 'max:60' => ['Keep the meta title to 60 characters or fewer.', 'keep it to 60 characters']]],
            'seo.metaDescription' => ['label' => 'Meta description', 'rules' => ['nullable' => ['', ''], 'max:160' => ['Keep the meta description to 160 characters or fewer.', 'keep it to 160 characters']]],
            'seo.canonicalUrl' => ['label' => 'Canonical URL', 'rules' => ['nullable' => ['', ''], 'url' => ['Enter a full address starting with https://.', 'enter a full address']]],
        ];
    }

    /**
     * The fields laid over the stored draft: objects merge key by key (so anything the editor does not show
     * is kept), lists come from the fields in their new order, and blank text is null.
     */
    protected function mergePayload(mixed $draft, mixed $form): mixed
    {
        if (is_array($form)) {
            if (array_is_list($form) && $form !== []) {
                return array_map(fn (mixed $item, int $index): mixed => $this->mergePayload(null, $item), $form, array_keys($form));
            }
            if ($form === []) {
                return is_array($draft) && ! array_is_list($draft) ? $draft : [];
            }

            $merged = is_array($draft) && ! array_is_list($draft) ? $draft : [];
            foreach ($form as $key => $value) {
                $merged[$key] = $this->mergePayload(is_array($draft) ? ($draft[$key] ?? null) : null, $value);
            }

            return $merged;
        }

        return is_string($form) ? $this->blankToNull($form) : $form;
    }

    protected function blankToNull(mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value === '' ? null : $value;
    }

    public function render(): View
    {
        $view = view($this->editorView(), ['summary' => $this->summary()]);
        $title = $this->isNew() ? $this->newHeading().' · Gigastack Technology CMS' : $this->pageTitle();

        return $title !== null ? $view->title($title) : $view;
    }

    /**
     * @return view-string
     */
    abstract protected function editorView(): string;

    /**
     * The browser tab title, for an editor whose title depends on its item; others set #[Title].
     */
    /**
     * Errors the field rules cannot express (an unknown service name), checked with them on every save.
     *
     * @return array<string, string> payload key => message
     */
    protected function checkForm(): array
    {
        return [];
    }

    /**
     * The validation summary's heading.
     */
    public function summaryTitle(int $count): string
    {
        return 'Check '.$count.' '.str('field')->plural($count).' before saving.';
    }

    protected function pageTitle(): ?string
    {
        return null;
    }

    /**
     * @param  FieldRules  $fields
     */
    private function check(array $fields): bool
    {
        $this->resetErrorBag();
        $rules = $messages = [];

        foreach ($fields as $path => $field) {
            foreach ($field['rules'] as $rule => [$message]) {
                $rules['form.'.$path][] = $rule;
                $messages['form.'.$path.'.'.strtok($rule, ':')] = $message;
            }
        }

        $validator = Validator::make(['form' => $this->form], $rules, $messages)
            ->after(function (\Illuminate\Validation\Validator $validator): void {
                foreach ($this->checkForm() as $path => $message) {
                    $validator->errors()->add('form.'.$path, $message);
                }
            });

        if ($validator->fails()) {
            $this->showErrors($validator->errors());

            return false;
        }

        return true;
    }

    private function showErrors(MessageBag $errors): void
    {
        $this->setErrorBag($errors);
        $this->dispatch('editor-invalid');
    }

    /**
     * Contract errors from Publish, under the fields' names.
     *
     * @param  array<string, array<int, string>>  $errors
     */
    private function formErrors(array $errors): MessageBag
    {
        $bag = new MessageBag;
        foreach ($errors as $key => $messages) {
            foreach ($messages as $message) {
                $bag->add('form.'.$key, $message);
            }
        }

        return $bag;
    }

    /**
     * The summary label and phrase for a failing payload key.
     *
     * @param  FieldRules  $rules
     * @return array{0: string, 1: string}
     */
    private function describe(array $rules, string $path, string $message): array
    {
        foreach ($rules as $pattern => $field) {
            $regex = '/^'.str_replace('\*', '(\d+)', preg_quote($pattern, '/')).'$/';
            if (preg_match($regex, $path, $match) === 1) {
                $label = isset($match[1]) ? str_replace(':n', (string) ((int) $match[1] + 1), $field['label']) : $field['label'];
                foreach ($field['rules'] as [$inline, $phrase]) {
                    if ($inline === $message) {
                        return [$label, $phrase];
                    }
                }

                return [$label, lcfirst(rtrim($message, '.'))];
            }
        }

        return [ucfirst(str_replace(['.', '_'], ' ', (string) preg_replace('/(?<!^)[A-Z]/', ' $0', $path))), lcfirst(rtrim($message, '.'))];
    }

    private function store(SaveDraft $save): bool
    {
        $this->failed = false;
        $item = $this->item();

        try {
            $payload = $this->toPayload($this->storedDraft());
            $item->exists ? $save->handle($item, $payload) : app(CreateDraft::class)->handle($item, $payload, $this->user());
        } catch (Throwable $e) {
            report($e);
            $this->failed = true;

            return false;
        }

        return true;
    }

    private function noteSaved(string $label): void
    {
        $this->savedLabel = $label;
        $this->savedAt = $this->clock(now());
        $this->dispatch('editor-saved');
    }

    private function clock(Carbon $time): string
    {
        return $time->copy()->setTimezone((string) config('app.display_timezone'))->format('H:i');
    }

    private function user(): User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : throw new LogicException('The editor needs a signed-in user.');
    }

    /**
     * A value from the form, for the views.
     */
    public function value(string $path): mixed
    {
        return Arr::get($this->form, $path);
    }
}
