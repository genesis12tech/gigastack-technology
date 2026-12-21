# C5 Media Library Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give the CMS a real media library: uploads stored by spatie/laravel-medialibrary with queued WebP sizes, alt text required before an image is used, usage tracking that blocks removing images live on the website, remove with a 30-second Undo, and the Add media dialog behind every image field.

**Architecture:** `MediaAsset` (existing table, ULID, soft deletes) becomes a spatie `HasMedia` model holding one original file plus four WebP conversions. Payloads keep the contract's Media object (`{url, width, height, alt, srcset[]}`, no id), and an asset is recognised by its original URL. Publishing Actions sync `media_usages` from each item's draft and published payloads, and the Media actions (upload, remove, restore, purge) live in `app/Domain/Media/Actions`. Two Livewire components hold the UI: the library page and the dialog, which the editor shell includes once.

**Tech Stack:** Laravel 13, Livewire 4 (`WithFileUploads`), spatie/laravel-medialibrary 11.23 (installed, in the PRD package table, so no ADR is needed), GD with WebP (present locally and in CI), Pest 4 with pest-plugin-browser.

**Spec:** docs/prd.md "C5 — Media library" (FR-C08), the reference screens reference/cms `gigastack-technology-media-library.html`, `-media-library-empty.html` and `-media-dialog-empty.html`, and the contract's `packages/contracts/openapi/components/schemas/Media.yaml`.

**Branch:** `phase/C5-media-library`, created from `phase/C4-services-case-studies-insights` (stacked like C3 and C4).

## Global Constraints

- Accept JPG, PNG and WebP up to 5 MB, judged by content (finfo), not by extension.
- WebP conversions at 480, 960, 1600 and 2400 px wide, queued; the original is kept.
- Alt text is required before an image is used. `media_usages` is updated on save and on publish, and the library shows "used in N pages".
- Removal is refused while published content uses the image (product owner decision, 2026-12-14). Removal is soft and can be undone for 30 s, after which the file is purged.
- The API Media object is `{ url, width, height, alt, srcset[] }`, validated by the contract's generated `App\Domain\Content\Data\MediaData`. The contract is not changed.
- Only Publishing Actions write `published` (apps/cms/CLAUDE.md). Media actions that rewrite payloads live in `app/Domain/Publishing/Actions`.
- No MySQL-only SQL, and migrations must pass on MySQL 8.4 and MariaDB. Query JSON only through the query builder.
- Copy comes verbatim from the reference. New wording is allowed only where the reference has none, is marked **(new copy)** in this plan, and is listed in the PR.
- Content Editors and Administrators only (`MediaAssetPolicy` already exists). Lead Managers get 403.
- Pint, Larastan level 8 and Pest 4. Rebuild Vite (`node node_modules/vite/bin/vite.js build`) before browser tests. Run the full suite with `php artisan test --parallel`, alone.
- PHP `upload_max_filesize` must be at least 6M for real uploads. It is 2M on this machine: raise it in php.ini, and say so to the user, before Task 5's browser upload test. CI sets it in Task 5.

## Review Focus

1. **Exactly 5 MB:** a file of exactly 5,242,880 bytes is accepted; one byte more is refused with the reference message. (Task 2)
2. **Images narrower than 480 px:** an upload still works and its Media object has `srcset: []`, which the contract allows. Conversions never upscale. (Task 2)
3. **Remove racing publish:** an editor publishes a page whose chosen image was removed by someone else in the last 30 s. Publish is refused with "The image in {field} was removed. Choose another image." **(new copy)**, and no live page points at a file about to be purged. (Task 4)
4. **Undo too late, or twice:** Undo after the purge, or a second Undo, shows "This image can’t be restored any more." **(new copy)** and throws nothing. (Task 4)
5. **Awkward filenames:** `Café menu (final).png` and a 300-character name are stored, shown (truncated to 255) and found by search, and the stored file name is safe. (Tasks 2 and 5)

---

## File Structure

| File | Responsibility |
| --- | --- |
| `config/media-library.php` (create) | `disk_name` `media`; `queue_conversions_by_default` true; `max_file_size` 5 * 1024 * 1024 |
| `config/filesystems.php` (modify) | `media` disk: root `storage_path('app/public/media')`, url `APP_URL/storage/media`, public |
| `database/migrations/…_create_media_table.php` (create) | spatie's `media` table, with `ulidMorphs('model')` instead of `morphs` |
| `database/migrations/…_adapt_media_assets_for_medialibrary.php` (create) | drop `media_assets.disk` and `media_assets.path`; add `media_usages.state` (`draft`/`published`) and make it part of the unique index |
| `app/Domain/Media/Models/MediaAsset.php` (modify) | `HasMedia`: collection `file`, conversions, `toMedia()`, `url()`, `pagesCount()`, `findByUrl()` |
| `app/Domain/Media/MediaRules.php` (create) | upload validation rules and messages |
| `app/Domain/Media/Actions/AddMediaAsset.php` (create) | a file on disk to a new asset |
| `app/Domain/Media/Actions/RemoveMedia.php`, `RestoreMedia.php` (create) | soft remove with the published-use block; Undo within 30 s |
| `app/Domain/Publishing/PayloadModels.php` (create) | the publishable model list, moved out of `MoveContentAddress` |
| `app/Domain/Publishing/MediaReferences.php` (create) | finds Media objects (with their paths) in a payload, and replaces or clears them |
| `app/Domain/Publishing/Actions/SyncMediaUsages.php` (create) | rebuilds an item's `media_usages` rows from its draft and published payloads |
| `app/Domain/Publishing/Actions/RelinkMedia.php` (create) | rewrites the Media objects for an asset in every payload; revalidates |
| `app/Domain/Publishing/Actions/PurgeRemovedMedia.php` (create) | clears draft references, then force-deletes assets removed 30 s or more ago |
| `app/Console/Commands/PurgeMedia.php` (create), `routes/console.php` (modify) | `media:purge`, scheduled every minute |
| `app/Listeners/RelinkConvertedMedia.php` (create) | on spatie `ConversionHasBeenCompletedEvent`, once all four exist, calls RelinkMedia |
| `app/Livewire/Media/MediaLibrary.php` and view (create) | the library page |
| `app/Livewire/Media/MediaDialog.php` and view (create) | the Add media dialog |
| `app/Livewire/Content/ContentEditor.php` (modify) | `useMedia()` listener; shell includes the dialog |
| `resources/views/components/editor/image.blade.php`, `seo-panel.blade.php`, `livewire/content/case-study-editor.blade.php` (modify) | buttons open the dialog |
| `database/seeders/MediaLibrarySeeder.php` (create), `DatabaseSeeder.php` (modify) | imports the website images the seeded content uses |
| `resources/css/editor.css` (modify) | media grid, tile, dialog and progress rules copied verbatim from the reference |

---

### Task 1: MediaAsset on spatie medialibrary, with queued WebP conversions

**Files:**
- Create: `config/media-library.php`, the two migrations above
- Modify: `config/filesystems.php`, `app/Domain/Media/Models/MediaAsset.php`, `database/factories/MediaAssetFactory.php`, `app/Providers/AppServiceProvider.php` (register `Relation::enforceMorphMap` entries if the app uses a morph map; otherwise nothing)
- Test: `tests/Feature/Media/MediaAssetTest.php`

**Interfaces:**
- Produces:
  - `MediaAsset implements HasMedia`
  - `MediaAsset::COLLECTION = 'file'`
  - `MediaAsset::WIDTHS = [480, 960, 1600, 2400]`, with conversion names `w480`, `w960`, `w1600` and `w2400`
  - `MediaAsset::original(): ?Media`
  - `MediaUsage` gains `state` (`'draft'|'published'`)

- [ ] **Step 1: Write the failing tests** in `tests/Feature/Media/MediaAssetTest.php` (`Storage::fake('media')` in `beforeEach`):

```php
it('queues the four WebP conversions and keeps the original', function () {
    Queue::fake();
    $asset = MediaAsset::factory()->withFile(width: 3000, height: 2000)->create();

    Queue::assertPushed(PerformConversionsJob::class);
    expect($asset->original()->getPath())->toBeFile()
        ->and($asset->getRegisteredMediaConversions()->map->getName()->all())->toBe(['w480', 'w960', 'w1600', 'w2400']);
});

it('makes WebP files no wider than each size, never wider than the original', function () {
    $asset = MediaAsset::factory()->withFile(width: 1200, height: 800)->create(); // sync queue in tests

    [$w] = getimagesize($asset->original()->getPath('w960'));
    expect($w)->toBe(960)
        ->and(mime_content_type($asset->original()->getPath('w960')))->toBe('image/webp')
        ->and(getimagesize($asset->original()->getPath('w1600'))[0])->toBe(1200);
});
```

  `MediaAssetFactory::withFile(int $width = 1200, int $height = 800, string $type = 'png', string $name = 'photo.png')` attaches a GD-generated image to the `file` collection and sets `width`, `height`, `mime_type`, `size_bytes` and `original_name`.

- [ ] **Step 2: Run them to make sure they fail**

  Run: `php artisan test --compact tests/Feature/Media/MediaAssetTest.php`
  Expected: FAIL (`withFile` is undefined, or the class does not implement HasMedia).

- [ ] **Step 3: Implement the configuration, migrations and model**
  - Publish spatie's migration (`php artisan vendor:publish --tag=medialibrary-migrations`) and change `morphs('model')` to `ulidMorphs('model')`.
  - Second migration: drop `disk` and `path` from `media_assets`. Add `media_usages.state` (string 10, default `draft`), and replace the unique index with `media_asset_id, usable_type, usable_id, field, state`.
  - Conversions: `addMediaConversion("w{$w}")->format('webp')->fit(Fit::Max, $w, 10000)->performOnCollections('file')`. Max-fit never upscales, which is what the second test checks.
  - The `file` collection is `singleFile()->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp'])`.

- [ ] **Step 4: Run the tests and the Database suite**

  Run: `php artisan test --compact tests/Feature/Media/MediaAssetTest.php` and `php artisan test --compact --testsuite=Database`
  Expected: PASS. The migrations go up and down on MySQL; CI covers MariaDB.

- [ ] **Step 5: Commit**: `feat(C5): media assets on spatie medialibrary with queued WebP sizes (FR-C08)`

### Task 2: Upload limits and the contract's Media object

**Files:**
- Create: `app/Domain/Media/MediaRules.php`, `app/Domain/Media/Actions/AddMediaAsset.php`
- Modify: `app/Domain/Media/Models/MediaAsset.php`
- Test: `tests/Feature/Media/UploadMediaTest.php`

**Interfaces:**
- Consumes: Task 1's `MediaAsset` collection and conversions
- Produces:
  - `MediaRules::upload(): array`, returning `['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120']`
  - `MediaRules::MESSAGE = 'Use JPG, PNG or WebP up to 5 MB.'`
  - `AddMediaAsset::handle(string $localPath, string $originalName, ?User $by): MediaAsset`. It reads the size with `getimagesize`, truncates the name to 255 characters, uses the spatie file name `Str::slug(pathinfo name).'.'.ext`, and logs activity `uploaded`.
  - `MediaAsset::url(): string`: the absolute original URL
  - `MediaAsset::toMedia(string $alt): array{url: string, width: int, height: int, alt: string, srcset: list<array{url: string, width: int}>}`. `srcset` holds the generated conversions whose size is narrower than the original, in ascending order.
  - `MediaAsset::findByUrl(string $url): ?MediaAsset`, which includes trashed assets

- [ ] **Step 1: Write the failing tests**

```php
it('accepts JPG, PNG and WebP by content, up to exactly 5 MB', function (string $file) {
    expect(validator(['file' => uploaded($file)], ['file' => MediaRules::upload()])->passes())->toBeTrue();
})->with(['photo.jpg', 'photo.png', 'photo.webp', 'jpeg-named.txt', 'exactly-5mb.png']);

it('refuses other types and anything over 5 MB', function (string $file) {
    expect(validator(['file' => uploaded($file)], ['file' => MediaRules::upload()])->fails())->toBeTrue();
})->with(['anim.gif', 'text-named.png', 'five-mb-plus-one-byte.png']);

it('gives a Media object the contract accepts', function () {
    $media = MediaAsset::factory()->withFile(width: 2000, height: 1000)->create()->toMedia('A studio wall');

    expect(fn () => MediaData::validate($media))->not->toThrow(Throwable::class)
        ->and(array_column($media['srcset'], 'width'))->toBe([480, 960, 1600]);
});

it('gives a small image an empty srcset', function () {
    expect(MediaAsset::factory()->withFile(width: 300, height: 200)->create()->toMedia('x')['srcset'])->toBe([]);
});

it('stores awkward names safely and keeps them findable', function () {
    $asset = app(AddMediaAsset::class)->handle(fixturePath('photo.png'), 'Café menu (final).png', null);
    $long = app(AddMediaAsset::class)->handle(fixturePath('photo.png'), str_repeat('a', 300).'.png', null);

    expect($asset->original_name)->toBe('Café menu (final).png')
        ->and($asset->original()->file_name)->toBe('cafe-menu-final.png')
        ->and(mb_strlen($long->original_name))->toBe(255);
});
```

  The helpers `uploaded(string $name): UploadedFile` and `fixturePath(string $name): string` live in `tests/Support/Media.php` and build files from GD. `exactly-5mb.png` is padded to 5,242,880 bytes, and the next one to 5,242,881.

- [ ] **Step 2: Run them to make sure they fail**

  Run: `php artisan test --compact tests/Feature/Media/UploadMediaTest.php`
  Expected: FAIL (MediaRules is undefined).

- [ ] **Step 3: Implement `MediaRules`, `AddMediaAsset`, `url()`, `toMedia()` and `findByUrl()`** with the signatures above.

- [ ] **Step 4: Run them to make sure they pass**

  Run: `php artisan test --compact tests/Feature/Media/UploadMediaTest.php`
  Expected: PASS.

- [ ] **Step 5: Commit**: `feat(C5): upload limits by content and the contract's Media object (FR-C08)`

### Task 3: Usage tracking on save and publish

**Files:**
- Create: `app/Domain/Publishing/PayloadModels.php`, `app/Domain/Publishing/MediaReferences.php`, `app/Domain/Publishing/Actions/SyncMediaUsages.php`
- Modify: `MoveContentAddress.php` (use `PayloadModels::ALL`), `SaveDraft.php`, `CreateDraft.php`, `PublishContent.php`, `UnpublishContent.php` (each calls `SyncMediaUsages` last, inside its transaction where it has one), `MediaAsset.php`
- Test: `tests/Feature/Media/MediaUsageTest.php`

**Interfaces:**
- Consumes: `MediaAsset::findByUrl()` and `toMedia()` from Task 2
- Produces:
  - `PayloadModels::ALL`: `list<class-string<Model&Publishable>>`, holding `[Page, LegalPage, Service, SubService, CaseStudy, Insight]`
  - `MediaReferences::find(array $payload): array<string, array>`: dotted path (`hero.image`, `gallery.1`, `seo.socialImage`) to Media object. A Media object is an array with exactly the keys `url`, `width`, `height`, `alt` and `srcset`.
  - `MediaReferences::replace(array $payload, callable $fn): array`: `$fn(array $media, string $path): ?array`. Returning null clears an object field or drops a list item.
  - `SyncMediaUsages::handle(Model&Publishable $item): void`
  - `MediaAsset::pagesCount(): int`, from `usages()->distinct()->count(['usable_type', 'usable_id'])`
  - `MediaAsset::publishedPagesCount(): int`

- [ ] **Step 1: Write the failing tests**

```php
it('records where a saved draft uses an image, as a draft use', function () {
    $asset = MediaAsset::factory()->withFile()->create();
    $insight = Insight::factory()->create();

    app(SaveDraft::class)->handle($insight, [...$insight->draft, 'featuredImage' => $asset->toMedia('Desk')]);

    expect($asset->usages()->where('state', 'draft')->pluck('field')->all())->toBe(['featuredImage'])
        ->and($asset->pagesCount())->toBe(1)->and($asset->publishedPagesCount())->toBe(0);
});

it('counts pages, not fields: hero and social image on one page is 1 page', function () { /* both fields set → pagesCount 1, usages 2 */ });

it('adds published uses on publish and drops them on unpublish', function () {
    // publish → publishedPagesCount 1; UnpublishContent → 0, draft use remains
});

it('drops the use when the draft stops using the image', function () {
    // save again with featuredImage null → usages()->count() === 0
});

it('ignores website paths that are not library images', function () {
    // payload with url /images/abc.png → no media_usages rows, no error
});
```

- [ ] **Step 2: Run them to make sure they fail**

  Run: `php artisan test --compact tests/Feature/Media/MediaUsageTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement the interfaces above.** `SyncMediaUsages` deletes the item's rows and inserts one per (asset, field, state), skipping trashed assets.

- [ ] **Step 4: Run the new tests, then the Publishing and Content feature tests** (those actions changed)

  Run: `php artisan test --compact tests/Feature/Media/MediaUsageTest.php`, then `vendor/bin/pest --parallel tests/Feature`
  Expected: PASS, and no regressions.

- [ ] **Step 5: Commit**: `feat(C5): media usages from drafts and published payloads (FR-C08)`

### Task 4: Remove, Undo within 30 seconds, purge

**Files:**
- Create: `RemoveMedia.php`, `RestoreMedia.php` (Media/Actions), `PurgeRemovedMedia.php` (Publishing/Actions), `app/Domain/Media/MediaInUse.php` (a DomainException), `app/Console/Commands/PurgeMedia.php`
- Modify: `routes/console.php` (`Schedule::command('media:purge')->everyMinute()`), `PublishContent.php`
- Test: `tests/Feature/Media/RemoveMediaTest.php`

**Interfaces:**
- Consumes: `publishedPagesCount()` and `MediaReferences::replace()` from Task 3
- Produces:
  - `RemoveMedia::handle(MediaAsset $asset, User $by): void`. Throws `MediaInUse` with the message "{name} is used on {n} published page(s). Choose another image there first." **(new copy, wording approved by the product owner)**: "page" for 1, "pages" otherwise.
  - `RestoreMedia::UNDO_SECONDS = 30`
  - `RestoreMedia::handle(string $assetId, User $by): bool`: false when the asset is gone, or was trashed more than 30 s ago
  - `PurgeRemovedMedia::handle(): int`: clears draft references (through SaveDraft), then force-deletes; spatie removes the files

- [ ] **Step 1: Write the failing tests**

```php
it('refuses to remove an image a published page uses', function () {
    // published use → RemoveMedia throws MediaInUse('photo.png is used on 1 published page. Choose another image there first.'), asset not trashed
});

it('removes an image only drafts use, and Undo within 30 s restores it', function () {
    $this->travel(29)->seconds();
    expect(app(RestoreMedia::class)->handle($asset->id, $user))->toBeTrue()
        ->and($asset->fresh()->trashed())->toBeFalse();
});

it('purges after 30 s: files gone, drafts cleared, Undo refused', function () {
    app(RemoveMedia::class)->handle($asset, $user);
    $this->travel(31)->seconds();
    $this->artisan('media:purge')->assertSuccessful();

    expect(MediaAsset::withTrashed()->find($asset->id))->toBeNull()
        ->and(Storage::disk('media')->allFiles())->toBe([])
        ->and($insight->fresh()->draft['featuredImage'])->toBeNull()
        ->and(app(RestoreMedia::class)->handle($asset->id, $user))->toBeFalse();
});

it('keeps a removal younger than 30 s through a purge', function () { /* travel 10 s, purge → still trashed */ });

it('refuses Undo twice without error', function () { /* restore true, then false */ });

it('refuses to publish a page whose image was removed', function () {
    // trash asset used in draft featuredImage; PublishContent → ValidationException on featuredImage
    // with 'The image in Featured image was removed. Choose another image.'
});
```

- [ ] **Step 2: Run them to make sure they fail**

  Run: `php artisan test --compact tests/Feature/Media/RemoveMediaTest.php`
  Expected: FAIL.

- [ ] **Step 3: Implement the actions, the command and the schedule.** Purge only assets with `deleted_at <= now()->subSeconds(30)`. In `PublishContent`, before validating, refuse when any Media object in the draft resolves to a trashed asset.

- [ ] **Step 4: Run them to make sure they pass**

  Run: `php artisan test --compact tests/Feature/Media/RemoveMediaTest.php`
  Expected: PASS.

- [ ] **Step 5: Commit**: `feat(C5): remove with a 30-second Undo, blocked while published pages use the image (FR-C08)`

### Task 5: The library page

**Files:**
- Create: `app/Livewire/Media/MediaLibrary.php`, `resources/views/livewire/media/media-library.blade.php`
- Modify: `routes/web.php` (`Route::livewire('/media', MediaLibrary::class)->name('media.index')`, inside the content middleware group), `resources/css/editor.css` (reference rules for `.media-grid`, `.media-tile`, `.media-tile-body`, `#selection-bar` and `.progress`, verbatim), `tests/Feature/Authorization/RouteMatrixTest.php` (`'GET media' => ['GET', '/media', [], $content(200)]`), `.github/workflows/ci.yml` (setup-php `ini-values: upload_max_filesize=6M, post_max_size=8M`)
- Test: `tests/Feature/Media/MediaLibraryTest.php`, `tests/Browser/MediaLibraryTest.php`

**Interfaces:**
- Consumes: `AddMediaAsset`, `MediaRules`, `RemoveMedia`, `RestoreMedia`, `pagesCount()`
- Produces:
  - Livewire `MediaLibrary` with `#[Url] string $q = ''`, `#[Url] string $type = ''` (`''|'png'|'jpg'|'webp'`), and 12 per page
  - `uploads` (`WithFileUploads`, multiple)
  - `select(string $id)`, `remove()`, `restore(string $id)` (`#[On('media-restore')]`)

**Copy from the reference, verbatim:**
- Intro: "Images used across the website. Alt text is required for every file."
- Buttons and filters: "Upload file", "Search files", "All types", "PNG", "JPG", "WebP"
- Tiles: "{name}" and "{size} · used in {n} page(s)"
- Lists: "No media yet. Upload your first image.", "No files match these filters.", "Showing {a}–{b} of {n} files", "Showing 0 files"
- Remove: "Remove this image?", plus the confirm text from the reference's `openConfirm` for unused and draft-only images
- Toasts: "File uploaded", "{n} files uploaded", "{name} was not uploaded. Use JPG, PNG or WebP up to 5 MB." (plural form "{n} files were not uploaded. …"), "{name} removed" with Undo, "Image restored"
- New copy: the `MediaInUse` message as an error toast; "This image can’t be restored any more."

- [ ] **Step 1: Write the failing feature tests**:
  - lists 12 per page, newest first, with "Showing 1–12 of 13 files";
  - the type and search filters are in the URL, and search finds "Café menu";
  - the empty and no-match states;
  - uploading two files shows "2 files uploaded"; a GIF shows the refusal toast and creates no asset;
  - tile text "1.8 MB · used in 2 pages";
  - Remove with a published use gives the error toast and the asset stays;
  - Remove without one dispatches `toast` with `undo: 'media-restore'`, and restore gives "Image restored";
  - Lead Manager gets 403.

- [ ] **Step 2: Run them to make sure they fail**, then implement the component, the view, the route and the CSS. Upload progress uses Livewire's `livewire-upload-progress` events on the `.progress` bar.

- [ ] **Step 3: Write the browser tests**, which screenshot `media-library` and `media-library-empty` in both themes with no JS errors and no axe issues:
  - upload through the file input shows the progress bar and then "File uploaded";
  - select a tile, Remove, Confirm, then Undo, and the tile is back.

  Raise local `upload_max_filesize` first (Global Constraints).

- [ ] **Step 4: Rebuild Vite and run both files**

  Run: `php artisan test --compact tests/Feature/Media/MediaLibraryTest.php`, then `vendor/bin/pest tests/Browser/MediaLibraryTest.php`
  Expected: PASS. Then compare the screenshots with the two reference files by eye.

- [ ] **Step 5: Commit**: `feat(C5): media library page with upload progress, filters and remove with Undo (FR-C08)`

### Task 6: The Add media dialog behind every image field

**Files:**
- Create: `app/Livewire/Media/MediaDialog.php`, `resources/views/livewire/media/media-dialog.blade.php`
- Modify:
  - `resources/views/components/editor/shell.blade.php`: `<livewire:media.media-dialog />` once
  - `image.blade.php`: the button is enabled (Change image / Choose image) and calls `$dispatch('media-dialog-open', { path })`; the "The media library arrives in a later update." hint goes
  - `seo-panel.blade.php`: social image, same
  - `case-study-editor.blade.php`: the 2 gallery slots, paths `gallery.0` and `gallery.1`
  - `ContentEditor.php`
- Test: `tests/Feature/Media/MediaDialogTest.php`, `tests/Browser/MediaDialogTest.php`

**Interfaces:**
- Consumes: `AddMediaAsset`, `MediaRules`, `toMedia()`, `SyncMediaUsages` (through SaveDraft)
- Produces:
  - `MediaDialog`: `open(string $path)` (`#[On('media-dialog-open')]`), `upload` (`WithFileUploads`), `choose(string $assetId)`, `string $alt`
  - `use()` validates `alt` as required, with the message "Describe the image for people who can’t see it." (the existing alt message), stores it as the asset's `alt`, and dispatches `media-chosen` with `path`, `assetId` and `alt`
  - `ContentEditor::useMedia(string $path, string $assetId, string $alt): void` (`#[On('media-chosen')]`). It accepts only paths matching `/^(featuredImage|hero\.image|seo\.socialImage|gallery\.[01])$/`, then sets `form.{path}` to `MediaAsset::findOrFail($assetId)->toMedia($alt)` and marks the form dirty.
  - The library tab shows the 12 newest assets. Choosing one pre-fills Alt text from its stored `alt`.

**Copy from the reference, verbatim:**
- Tabs and upload: "Add media", "Upload", "Library", "Drag a file here or browse", "JPG, PNG or WebP · up to 5 MB"
- Upload error: "This file type or size isn’t allowed." with "{name} · {size}"
- Progress: "{p}%", then "Uploaded"
- Alt field: "Alt text", required, hint "Describe what the image shows."
- Buttons: "Cancel", and "Use media", disabled until an image is chosen and the alt text is filled

- [ ] **Step 1: Write the failing feature tests**:
  - Use media without alt gives the error, and no `media-chosen` is dispatched;
  - with alt, `media-chosen` is dispatched and the asset's alt is stored;
  - `useMedia('featuredImage', …)` sets a Media object `MediaData` accepts;
  - `useMedia('slug', …)` is ignored;
  - a GIF upload in the dialog gives "This file type or size isn’t allowed.";
  - a new case study with every required field and a chosen featured image now publishes. This is C4's "can't publish until C5" limit, now closed.

- [ ] **Step 2: Run them to make sure they fail**, then implement.

- [ ] **Step 3: Write the browser tests**:
  - the `media-dialog-empty` screenshot (the case study editor with the dialog open on Featured image), in both themes, with no axe issues;
  - choose from the Library tab, type alt, Use media: the featured image shows, and on a new article Publish becomes enabled;
  - focus stays in the dialog, and Escape closes it.

- [ ] **Step 4: Rebuild Vite and run the feature and browser files, then the C3 and C4 browser editor files** (the image button changed)

  Run: `php artisan test --compact tests/Feature/Media/MediaDialogTest.php`, `vendor/bin/pest tests/Browser/MediaDialogTest.php`, `vendor/bin/pest tests/Browser/PageEditorsTest.php`, `vendor/bin/pest tests/Browser/NewContentTest.php`
  Expected: PASS. Update NewContentTest's "Still needed" expectations only where the dialog now fills the image.

- [ ] **Step 5: Commit**: `feat(C5): add media dialog for every image field (FR-C08, FR-C09)`

### Task 7: Relink after conversions, and import the website's images

**Files:**
- Create: `app/Domain/Publishing/Actions/RelinkMedia.php`, `app/Listeners/RelinkConvertedMedia.php`, `database/seeders/MediaLibrarySeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php` (call it after `ContentSeeder`; it is not added to `seedLiveSite()`)
- Test: `tests/Feature/Media/RelinkMediaTest.php`, `tests/Feature/Seeders/MediaLibrarySeederTest.php`

**Interfaces:**
- Consumes: `MediaReferences`, `SyncMediaUsages`, `PayloadModels::ALL`, `AddMediaAsset`
- Produces:
  - `RelinkMedia::handle(MediaAsset $asset, ?string $fromUrl = null): int`. It replaces every Media object whose url is `$fromUrl` (scanning all `PayloadModels::ALL`) or the asset's url (scanning the asset's usages) with `toMedia(<that object's alt>)`, in draft and published. It syncs usages, revalidates changed published items as `MoveContentAddress` does, and returns the number of items changed.
  - `MediaLibrarySeeder`: for each distinct `/images/<16 hex>.<ext>` in seeded payloads, it decodes the `data:image/...;base64` URIs in `reference/website/*.html` and takes the one whose `substr(hash('sha256', $bytes), 0, 16)` equals the name. That is the same scheme as `scripts/lib/extract/dom.ts`, so no app imports another. It adds the asset as `<hash>.<ext>`, then calls `RelinkMedia($asset, '/images/<hash>.<ext>')`. A hash with no match is skipped, with a console warning.

- [ ] **Step 1: Write the failing tests**:
  - a published page holding an asset's Media object with `srcset: []` gets the three widths after RelinkMedia, keeps its alt, and is revalidated (`Http::fake` asserting the revalidate call);
  - the seeder imports every image the seeded content uses (26) and rewrites the homepage hero to an absolute `/storage/media/` URL with its alt unchanged;
  - `pagesCount()` of the hero image is at least 1;
  - running the seeder twice does not duplicate assets.

- [ ] **Step 2: Run them to make sure they fail**, then implement. The listener runs when the media's model is a `MediaAsset` and `hasGeneratedConversion` is true for all four widths.

- [ ] **Step 3: Run them to make sure they pass**, then `php artisan migrate:fresh --seed` locally and open `/media`. The grid shows 26 images with usage counts.

- [ ] **Step 4: Commit**: `feat(C5): relink payloads once sizes exist, and import the website's images (FR-C08)`

### Task 8: Gate

- [ ] **Step 1:** `vendor/bin/pint --dirty --format agent`, then `composer types:check`. Expected: clean.
- [ ] **Step 2:** Rebuild Vite and run `php artisan test --parallel`, alone. Expected: all pass. If one browser worker hangs (see memory `cms-test-environment`), stop the run and rerun that file alone.
- [ ] **Step 3:** Compare the screenshots with `media-library`, `media-library-empty` and `media-dialog-empty`. List any deviations.
- [ ] **Step 4:** Push the branch, open the C5 PR stacked on #8, and wait for CI on MySQL and MariaDB. The body:
  - lists the two product decisions (removal blocked while published; website images imported);
  - lists the new copy;
  - notes that the website (W/I1) must allow images from the CMS media host in `next.config` `images.remotePatterns`;
  - notes that production needs `php artisan storage:link` and an `upload_max_filesize` of at least 6M in hPanel.

  Then stop at the C5 gate with a summary and test results.
