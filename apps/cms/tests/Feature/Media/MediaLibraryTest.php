<?php

use App\Domain\Content\Models\Insight;
use App\Domain\Identity\Enums\Role;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\SaveDraft;
use App\Livewire\Media\MediaLibrary;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

/*
| The media library page (reference/cms media-library and media-library-empty, FR-C08): grid, type filter,
| search, 12 per page, upload, and remove with Undo.
*/

beforeEach(function () {
    fakeMediaDisk();
    $this->seed(RoleSeeder::class);
    $this->user = tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::ContentEditor->value));
    $this->actingAs($this->user);
});

function useOn(MediaAsset $asset, bool $publish = false, ?User $by = null): Insight
{
    $insight = Insight::factory()->create(['draft' => [...contractFixture('getInsight/service-pages.json'), 'slug' => fake()->unique()->slug(3)]]);
    app(SaveDraft::class)->handle($insight, [...$insight->draft, 'featuredImage' => $asset->toMedia('Desk')]);
    if ($publish) {
        app(PublishContent::class)->handle($insight->fresh(), $by ?? User::factory()->create());
    }

    return $insight;
}

it('shows the empty library', function () {
    Livewire::test(MediaLibrary::class)
        ->assertSee('Images used across the website. Alt text is required for every file.')
        ->assertSee('No media yet. Upload your first image.')
        ->assertDontSee('Showing');
});

it('lists 12 per page, newest first, with size and use', function () {
    foreach (range(1, 13) as $n) {
        $this->travel(1)->minutes();
        MediaAsset::factory()->withFile(name: "image-{$n}.png")->create();
    }

    Livewire::test(MediaLibrary::class)
        ->assertSeeInOrder(['image-13.png', 'image-2.png'])
        ->assertDontSee('image-1.png')
        ->assertSee('Showing 1–12 of 13 files')
        ->assertSee('not used yet')
        ->call('nextPage')
        ->assertSee('image-1.png')
        ->assertSee('Showing 13–13 of 13 files');
});

it('says "used in N pages", counting pages not fields', function () {
    $asset = MediaAsset::factory()->withFile(name: 'hero.png')->create();
    $asset->forceFill(['size_bytes' => 1_887_437])->save();
    useOn($asset);
    useOn($asset);

    Livewire::test(MediaLibrary::class)->assertSee('1.8 MB · used in 2 pages');
});

it('searches by name and filters by type, both in the URL', function () {
    MediaAsset::factory()->withFile(name: 'Café menu (final).png')->create();
    MediaAsset::factory()->withFile(type: 'jpg', name: 'team.jpg')->create();

    Livewire::withQueryParams(['q' => 'café'])->test(MediaLibrary::class)
        ->assertSee('Café menu (final).png')->assertDontSee('team.jpg')
        ->set('q', '')->set('type', 'jpg')
        ->assertSee('team.jpg')->assertDontSee('Café menu')
        ->set('type', 'webp')
        ->assertSee('No files match these filters.')
        ->assertSee('Showing 0 files');
});

it('uploads several files and says how many', function () {
    Livewire::test(MediaLibrary::class)
        ->set('uploads', [UploadedFile::fake()->createWithContent('a.png', (string) file_get_contents(mediaImage())), UploadedFile::fake()->createWithContent('b.jpg', (string) file_get_contents(mediaImage(type: 'jpg')))])
        ->assertDispatched('toast', message: '2 files uploaded')
        ->assertSee('a.png')
        ->assertSee('b.jpg');

    expect(MediaAsset::query()->count())->toBe(2);
});

it('refuses a GIF with the reference message and keeps the good file', function () {
    Livewire::test(MediaLibrary::class)
        ->set('uploads', [UploadedFile::fake()->createWithContent('anim.gif', (string) file_get_contents(mediaImage(type: 'gif'))), UploadedFile::fake()->createWithContent('ok.png', (string) file_get_contents(mediaImage()))])
        ->assertDispatched('toast', message: 'anim.gif was not uploaded. Use JPG, PNG or WebP up to 5 MB.', error: true);

    expect(MediaAsset::query()->pluck('original_name')->all())->toBe(['ok.png']);
});

it('says how many files were refused when several were', function () {
    Livewire::test(MediaLibrary::class)
        ->set('uploads', [UploadedFile::fake()->createWithContent('a.gif', (string) file_get_contents(mediaImage(type: 'gif'))), UploadedFile::fake()->createWithContent('b.gif', (string) file_get_contents(mediaImage(type: 'gif')))])
        ->assertDispatched('toast', message: '2 files were not uploaded. Use JPG, PNG or WebP up to 5 MB.', error: true);
});

it('confirms removal with the reference text for an image only drafts use', function () {
    $asset = MediaAsset::factory()->withFile(name: 'desk.png')->create();
    useOn($asset);

    Livewire::test(MediaLibrary::class)
        ->call('select', $asset->id)
        ->assertSee('desk.png')->assertSee('selected')
        ->call('confirmRemove')
        ->assertDispatched('open-confirm', name: 'remove-media')
        ->assertSee('desk.png is used in 1 page. That page will show no image until you choose a new one.');
});

it('refuses to remove an image a published page uses', function () {
    $asset = MediaAsset::factory()->withFile(name: 'live.png')->create();
    useOn($asset, publish: true);

    Livewire::test(MediaLibrary::class)
        ->call('select', $asset->id)
        ->call('confirmRemove')
        ->assertNotDispatched('open-confirm')
        ->assertDispatched('toast', message: 'live.png is used on 1 published page. Choose another image there first.', error: true);

    expect($asset->fresh()->trashed())->toBeFalse();
});

it('removes with Undo, and Undo restores', function () {
    $asset = MediaAsset::factory()->withFile(name: 'spare.png')->create();

    Livewire::test(MediaLibrary::class)
        ->call('select', $asset->id)
        ->call('remove')
        ->assertDispatched('toast', message: 'spare.png removed', undo: ['event' => 'media-restore', 'params' => ['id' => $asset->id]])
        ->assertDontSee('spare.png')
        ->dispatch('media-restore', id: $asset->id)
        ->assertDispatched('toast', message: 'Image restored')
        ->assertSee('spare.png');
});

it('says when Undo is too late', function () {
    $this->freezeSecond();
    $asset = MediaAsset::factory()->withFile(name: 'gone.png')->create();
    $component = Livewire::test(MediaLibrary::class)->call('select', $asset->id)->call('remove');
    $this->travel(31)->seconds();

    $component->dispatch('media-restore', id: $asset->id)
        ->assertDispatched('toast', message: 'This image can’t be restored any more.', error: true);
});

it('is for content editors only', function () {
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::LeadManager->value)));

    $this->get(route('media.index'))->assertForbidden();
});
