<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Media\Actions\AddMediaAsset;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Media\Models\MediaUsage;
use App\Domain\Media\SvgSanitiser;
use App\Domain\Settings\Actions\PublishSettings;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Livewire\Media\MediaLibrary;
use App\Livewire\Settings\SiteSettingsEditor;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| Site Settings uploads (reference/cms site-settings, FR-C15): logos, favicon (+ favicon.ico), bookmark icon,
| hero image and video, through the media library, with the reference's on-screen checks.
*/

beforeEach(function () {
    fakeMediaDisk();
    $this->seed([RoleSeeder::class, SettingsSeeder::class]);
    $this->admin = tap(User::factory()->create(['name' => 'Stephanie']), fn (User $user) => $user->assignRole(Role::Administrator->value));
    $this->actingAs($this->admin);
});

/** Uploads $file into $slot as the screen does and returns what storeUpload() answered. */
function uploadSetting(string $slot, UploadedFile $file, ?int $revision = null): array
{
    return Livewire::test(SiteSettingsEditor::class)
        ->set('uploads.'.$slot, $file)
        ->call('storeUpload', $slot, $revision ?? SiteSettingsVersion::currentDraft()->revision)
        ->effects['returns'][0];
}

function imageUpload(int $width, int $height, string $name = 'image.png', string $type = 'png', ?int $padTo = null): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, (string) file_get_contents(mediaImage($width, $height, $type, $padTo)));
}

function videoUpload(string $path, string $name = 'hero.mp4'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, (string) file_get_contents($path));
}

function draftFiles(): array
{
    return SiteSettingsVersion::currentDraft()->settings()->toArray()['files'];
}

it('stores a PNG logo in the media library and puts it in the draft', function () {
    $revision = SiteSettingsVersion::currentDraft()->revision;

    $result = uploadSetting('logo', imageUpload(400, 112, 'logo.png'));

    $asset = MediaAsset::query()->sole();
    expect($result)->toMatchArray(['ok' => true, 'revision' => $revision + 1, 'message' => 'Image added to the draft. It will be optimised when published.'])
        ->and($result['files']['logo'])->toMatchArray(['url' => $asset->url(), 'width' => 400, 'height' => 112, 'alt' => 'Gigastack Technology'])
        ->and(draftFiles()['logo']['url'])->toBe($asset->url())
        ->and(SiteSettingsVersion::currentPublished()->settings()->files->logo?->url)->not->toBe($asset->url());
});

it('stores a clean SVG logo as an SVG', function () {
    expect(uploadSetting('logoAlt', svgUpload('clean', 'logo-light.svg')))->toMatchArray(['ok' => true]);

    $asset = MediaAsset::query()->sole();
    expect($asset->mime_type)->toBe('image/svg+xml')
        ->and($asset->url())->toEndWith('.svg')
        ->and([$asset->width, $asset->height])->toBe([240, 64])
        ->and(draftFiles()['logoAlt'])->toMatchArray(['url' => $asset->url(), 'width' => 240, 'height' => 64, 'srcset' => []]);
});

it('checks a file by its content: a script SVG named .png is refused with the SVG message', function () {
    expect(uploadSetting('logo', svgUpload('script', 'logo.png')))->toBe(['ok' => false, 'message' => SvgSanitiser::MESSAGE])
        ->and(MediaAsset::query()->count())->toBe(0);
});

it('refuses an image type the slot does not take', function () {
    expect(uploadSetting('hero', svgUpload('clean', 'hero.svg')))->toBe(['ok' => false, 'message' => 'Use JPG, PNG or WebP up to 5 MB.'])
        ->and(uploadSetting('logo', videoUpload(mp4File(3), 'logo.mp4')))->toBe(['ok' => false, 'message' => 'Use a PNG, JPG, WebP or SVG file.'])
        ->and(MediaAsset::query()->count())->toBe(0);
});

it('refuses a logo over 2 MB with the reference message', function () {
    expect(uploadSetting('logo', imageUpload(400, 112, padTo: 2 * 1024 * 1024 + 120_000)))
        ->toBe(['ok' => false, 'message' => 'That file is 2.1 MB. The limit here is 2 MB.']);
});

it('refuses a favicon that is not square', function () {
    expect(uploadSetting('fav', imageUpload(64, 48)))->toBe(['ok' => false, 'message' => 'Use a square image — this one is 64 × 48 px.']);
});

it('makes favicon.ico from a PNG favicon, and none from an SVG one', function () {
    expect(uploadSetting('fav', imageUpload(256, 256, 'icon.png')))->toMatchArray(['ok' => true]);

    $ico = draftFiles()['ico'];
    expect($ico)->toEndWith('/favicon.ico');
    $path = MediaAsset::query()->sole()->original()->getPathRelativeToRoot();
    $bytes = Storage::disk('media')->get(dirname($path).'/favicon.ico');
    expect(substr($bytes, 0, 6))->toBe("\0\0\1\0\1\0")
        ->and([ord($bytes[6]), ord($bytes[7])])->toBe([48, 48])
        ->and(getimagesizefromstring(substr($bytes, 22)))->toMatchArray([0 => 48, 1 => 48, 'mime' => 'image/png']);

    expect(uploadSetting('fav', svgUpload('clean', 'icon.svg')))->toMatchArray(['ok' => true])
        ->and(draftFiles()['ico'])->toBeNull();
});

it('refuses a 160 × 160 bookmark icon', function () {
    expect(uploadSetting('touch', imageUpload(160, 160)))->toBe(['ok' => false, 'message' => 'Use at least 180 × 180 px.'])
        ->and(uploadSetting('touch', imageUpload(180, 180)))->toMatchArray(['ok' => true]);
});

it('refuses a hero image under 1600 px wide and a small social image', function () {
    expect(uploadSetting('hero', imageUpload(1200, 800, type: 'jpg', name: 'hero.jpg')))->toBe(['ok' => false, 'message' => 'Use an image at least 1600 px wide — this one is 1200 px.'])
        ->and(uploadSetting('og', imageUpload(1000, 500)))->toBe(['ok' => false, 'message' => 'Use at least 1200 × 630 px so previews stay sharp.'])
        ->and(uploadSetting('hero', imageUpload(1600, 900, type: 'jpg', name: 'hero.jpg')))->toMatchArray(['ok' => true]);
});

it('stores a short MP4 as the hero video', function () {
    expect(uploadSetting('videoFile', videoUpload(mp4File(3))))->toMatchArray(['ok' => true, 'message' => 'Video added to the draft.']);

    $asset = MediaAsset::query()->sole();
    expect($asset->mime_type)->toBe('video/mp4')
        ->and(draftFiles()['videoFile'])->toBe(['url' => $asset->url()]);
});

it('refuses a 25-second video with the length message', function () {
    expect(uploadSetting('videoFile', videoUpload(mp4File(25, version: 1))))->toBe(['ok' => false, 'message' => 'This video is 25 seconds. Use one under 20 seconds.']);
});

it('refuses a truncated MP4 with the video rule, not a 500', function () {
    expect(uploadSetting('videoFile', videoUpload(mp4File(3, cutAt: 60))))->toBe(['ok' => false, 'message' => 'MP4, muted, under 8 MB and 20 seconds.'])
        ->and(MediaAsset::query()->count())->toBe(0);
});

it('refuses a video over 8 MB', function () {
    expect(uploadSetting('videoFile', videoUpload(mp4File(5, padTo: 8 * 1024 * 1024 + 110_000))))->toBe(['ok' => false, 'message' => 'That file is 8.1 MB. The limit here is 8 MB.']);
});

it('refuses a pasted video link that is not https or not an .mp4', function (string $link, bool $ok) {
    $result = Livewire::test(SiteSettingsEditor::class)
        ->call('save', settingsForm(['home.video' => $link]), SiteSettingsVersion::currentDraft()->revision)
        ->effects['returns'][0];

    expect($result['ok'])->toBe($ok);
    if (! $ok) {
        expect($result['message'])->toBe('The draft couldn’t be saved: Paste an https link to an .mp4 file.');
    }
})->with([
    ['http://cdn.example/hero.mp4', false],
    ['https://cdn.example/hero.mov', false],
    ['/hero.mp4', false],
    ['https://cdn.example/hero.mp4', true],
    ['', true],
]);

it('refuses an upload from a screen someone else has saved since', function () {
    $stale = SiteSettingsVersion::currentDraft()->revision;
    Livewire::test(SiteSettingsEditor::class)->call('save', settingsForm(['brand.name' => 'Other']), $stale);

    expect(uploadSetting('logo', imageUpload(400, 112), $stale))->toBe(['ok' => false, 'message' => 'Someone else changed these settings. Reload to see their changes.'])
        ->and(MediaAsset::query()->count())->toBe(0);
});

it('lets the browser clear a file on save but never set one', function () {
    uploadSetting('logo', imageUpload(400, 112));
    uploadSetting('fav', imageUpload(64, 64));
    $logo = draftFiles()['logo'];

    $form = settingsForm(['files.logo.url' => 'https://evil.example/logo.png', 'files.fav' => null]);
    Livewire::test(SiteSettingsEditor::class)->call('save', $form, SiteSettingsVersion::currentDraft()->revision);

    expect(draftFiles())->toMatchArray(['logo' => $logo, 'fav' => null, 'ico' => null]);
});

it('records the settings’ use of uploaded files, so the library keeps them', function () {
    uploadSetting('logo', imageUpload(400, 112));
    uploadSetting('videoFile', videoUpload(mp4File(3)));
    $draft = SiteSettingsVersion::currentDraft();

    expect(MediaUsage::query()->where('usable_id', $draft->id)->orderBy('field')->get(['field', 'state'])->toArray())
        ->toBe([['field' => 'files.logo', 'state' => 'draft'], ['field' => 'files.videoFile', 'state' => 'draft']]);

    Livewire::test(SiteSettingsEditor::class)->call('save', settingsForm(['files.logo' => null]), $draft->fresh()->revision);
    expect(MediaUsage::query()->where('usable_id', $draft->id)->pluck('field')->all())->toBe(['files.videoFile']);
});

it('keeps the media library’s own upload to JPG, PNG and WebP', function () {
    Livewire::test(MediaLibrary::class)->set('uploads', [svgUpload('clean', 'logo.svg'), videoUpload(mp4File(3))]);
    expect(MediaAsset::query()->count())->toBe(0);

    expect(fn () => app(AddMediaAsset::class)->handle(svgUpload()->getPathname(), 'logo.svg', null))->toThrow(InvalidArgumentException::class)
        ->and(fn () => app(AddMediaAsset::class)->handle(mp4File(3), 'hero.mp4', null))->toThrow(InvalidArgumentException::class);
});

it('lists uploaded SVGs in the library but not videos', function () {
    uploadSetting('logo', svgUpload('clean', 'logo.svg'));
    uploadSetting('videoFile', videoUpload(mp4File(3), 'hero-loop.mp4'));
    $this->actingAs($this->admin);

    $this->get(route('media.index'))->assertOk()->assertSee('logo.svg')->assertDontSee('hero-loop.mp4');
});

it('marks the live settings’ files as published in the media library once published', function () {
    uploadSetting('logo', imageUpload(400, 112));

    $live = app(PublishSettings::class)->handle($this->admin->fresh());

    expect(MediaUsage::query()->where('usable_id', $live->id)->pluck('state', 'field')->all())->toBe(['files.logo' => 'published']);
});

it('refuses a QuickTime movie with the video rule, not a 500', function () {
    expect(uploadSetting('videoFile', videoUpload(mp4File(3, brand: 'qt  '), 'clip.mov')))->toBe(['ok' => false, 'message' => 'MP4, muted, under 8 MB and 20 seconds.'])
        ->and(MediaAsset::query()->count())->toBe(0);
});
