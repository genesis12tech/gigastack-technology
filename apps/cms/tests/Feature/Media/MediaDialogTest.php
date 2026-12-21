<?php

use App\Domain\Content\Data\MediaData;
use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\Insight;
use App\Domain\Identity\Enums\Role;
use App\Domain\Media\Models\MediaAsset;
use App\Livewire\Content\ArticleEditor;
use App\Livewire\Content\CaseStudyEditor;
use App\Livewire\Media\MediaDialog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/*
| The Add media dialog (reference/cms media-dialog-empty, FR-C08) behind every image field: upload or pick
| from the library, alt text required, then "Use media" puts the contract's Media object in the field.
*/

beforeEach(function () {
    fakeMediaDisk();
    config(['cms.website_url' => 'https://web.test', 'cms.revalidate_secret' => 'shh']);
    Http::fake(['web.test/api/revalidate' => Http::response(['revalidated' => [], 'now' => now()->toIso8601String()])]);
    seedLiveSite();
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value)));
});

it('opens for a field with the upload tab and the reference copy', function () {
    Livewire::test(MediaDialog::class)
        ->assertDontSee('Add media')
        ->dispatch('media-dialog-open', path: 'featuredImage')
        ->assertSet('open', true)
        ->assertSet('path', 'featuredImage')
        ->assertSee('Add media')
        ->assertSee('Drag a file here or')
        ->assertSee('JPG, PNG or WebP · up to 5 MB')
        ->assertSee('Describe what the image shows.');
});

it('lists the newest library images with their use', function () {
    MediaAsset::factory()->withFile(name: 'old.png')->create();
    $this->travel(1)->minutes();
    MediaAsset::factory()->withFile(name: 'new.png')->create();

    Livewire::test(MediaDialog::class)->dispatch('media-dialog-open', path: 'featuredImage')
        ->assertSeeInOrder(['new.png', 'old.png'])
        ->assertSee('not used yet');
});

it('lists every library image, not only the newest', function () {
    MediaAsset::factory()->withFile(name: 'oldest.png')->create();
    foreach (range(1, 12) as $n) {
        $this->travel(1)->minutes();
        MediaAsset::factory()->withFile(name: "newer-{$n}.png")->create();
    }

    Livewire::test(MediaDialog::class)->dispatch('media-dialog-open', path: 'featuredImage')
        ->assertSee('newer-12.png')
        ->assertSee('oldest.png');
});

it('will not use an image without alt text', function () {
    $asset = MediaAsset::factory()->withFile()->create(['alt' => null]);

    Livewire::test(MediaDialog::class)->dispatch('media-dialog-open', path: 'featuredImage')
        ->call('choose', $asset->id)
        ->set('alt', '  ')
        ->call('use')
        ->assertHasErrors(['alt' => 'Describe the image for people who can’t see it.'])
        ->assertNotDispatched('media-chosen')
        ->assertSet('open', true);
});

it('uses a library image with its alt text, and keeps the alt text on the image', function () {
    $asset = MediaAsset::factory()->withFile()->create(['alt' => 'Old words']);

    Livewire::test(MediaDialog::class)->dispatch('media-dialog-open', path: 'hero.image')
        ->call('choose', $asset->id)
        ->assertSet('alt', 'Old words')
        ->set('alt', 'A desk by a window')
        ->call('use')
        ->assertHasNoErrors()
        ->assertDispatched('media-chosen', path: 'hero.image', assetId: $asset->id, alt: 'A desk by a window')
        ->assertSet('open', false);

    expect($asset->fresh()->alt)->toBe('A desk by a window');
});

it('uploads a file and chooses it', function () {
    Livewire::test(MediaDialog::class)->dispatch('media-dialog-open', path: 'featuredImage')
        ->set('upload', UploadedFile::fake()->createWithContent('desk.png', (string) file_get_contents(mediaImage())))
        ->assertSet('chosen', MediaAsset::query()->value('id'))
        ->assertSee('Uploaded');

    expect(MediaAsset::query()->value('original_name'))->toBe('desk.png');
});

it('refuses a file of the wrong type with the reference message', function () {
    Livewire::test(MediaDialog::class)->dispatch('media-dialog-open', path: 'featuredImage')
        ->set('upload', UploadedFile::fake()->createWithContent('anim.gif', (string) file_get_contents(mediaImage(type: 'gif'))))
        ->assertSee('This file type or size isn’t allowed.')
        ->assertSee('anim.gif ·')
        ->assertSet('chosen', null);

    expect(MediaAsset::query()->count())->toBe(0);
});

it('puts a Media object the contract accepts into the editor field', function () {
    $asset = MediaAsset::factory()->withFile(width: 2000, height: 1000)->create();

    $editor = Livewire::test(ArticleEditor::class, ['insight' => Insight::query()->where('slug', 'enquiry-form-fixes')->firstOrFail()])
        ->dispatch('media-chosen', path: 'featuredImage', assetId: $asset->id, alt: 'A desk');

    $media = $editor->get('form.featuredImage');
    expect($media['url'])->toBe($asset->url())
        ->and($media['alt'])->toBe('A desk')
        ->and(fn () => MediaData::validate($media))->not->toThrow(Throwable::class);
});

it('ignores fields that are not images', function () {
    $asset = MediaAsset::factory()->withFile()->create();

    Livewire::test(ArticleEditor::class, ['insight' => Insight::query()->where('slug', 'enquiry-form-fixes')->firstOrFail()])
        ->dispatch('media-chosen', path: 'slug', assetId: $asset->id, alt: 'x')
        ->assertSet('form.slug', 'enquiry-form-fixes');
});

it('fills a case study gallery slot', function () {
    $asset = MediaAsset::factory()->withFile()->create();

    $editor = Livewire::test(CaseStudyEditor::class)
        ->dispatch('media-chosen', path: 'gallery.0', assetId: $asset->id, alt: 'Screen one');

    expect($editor->get('form.gallery'))->toHaveCount(1)
        ->and($editor->get('form.gallery.0.url'))->toBe($asset->url());
});

it('lets a new article publish once it has its image', function () {
    $asset = MediaAsset::factory()->withFile()->create();

    Livewire::test(ArticleEditor::class)
        ->set('form.title', 'Five ways to speed up a brochure site')
        ->set('form.slug', 'speed-up-brochure-site')
        ->set('form.topic', 'development')
        ->set('form.blocks.0.text', 'Compress the images and keep the scripts light.')
        ->dispatch('media-chosen', path: 'featuredImage', assetId: $asset->id, alt: 'A laptop on a desk')
        ->call('save')
        ->assertHasNoErrors();

    $insight = Insight::query()->where('slug', 'speed-up-brochure-site')->firstOrFail();
    Livewire::test(ArticleEditor::class, ['insight' => $insight])->call('publish')->assertHasNoErrors();

    expect($insight->fresh()->status)->toBe(ContentStatus::Published)
        ->and($asset->publishedPagesCount())->toBe(1);
});
