<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Enums\SubServiceLayout;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Identity\Enums\Role;
use App\Domain\Publishing\MediaReferences;
use App\Domain\Publishing\Models\ContentRevision;
use App\Domain\Publishing\Models\Redirect;
use App\Domain\Settings\Enums\SettingsStatus;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsDefaults;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;

/**
 * C1 step 4: db:seed starts the CMS with the live content from packages/contracts/fixtures (case
 * studies flagged sample, legal pages Draft), the three roles and three users whose passwords are
 * printed once.
 */
beforeEach(function () {
    // db:seed imports the website's images into the media library (C5): keep them off the real disk, and
    // leave the WebP sizes queued, which this file does not test.
    fakeMediaDisk();
    Queue::fake();
});

/**
 * A payload with each image reduced to what the media library keeps from the fixture: size and alt text.
 * The address and srcset change when the seeder moves the image into the library.
 *
 * @param  array<array-key, mixed>  $payload
 * @return array<array-key, mixed>
 */
function withImagesAsLibraryKeepsThem(array $payload): array
{
    return MediaReferences::replace($payload, fn (array $media): array => ['width' => $media['width'], 'height' => $media['height'], 'alt' => $media['alt']]);
}

function runSeed(): string
{
    Artisan::call('db:seed', ['--no-interaction' => true]);

    return Artisan::output();
}

it('seeds the expected number of rows per model', function () {
    runSeed();

    expect(Page::count())->toBe(6)
        ->and(LegalPage::count())->toBe(2)
        ->and(Service::count())->toBe(5)
        ->and(SubService::count())->toBe(27)
        ->and(CaseStudy::count())->toBe(3)
        ->and(Insight::count())->toBe(3)
        ->and(Redirect::count())->toBe(2)
        ->and(SiteSettingsVersion::count())->toBe(1)
        ->and(ContentRevision::count())->toBe(44)
        ->and(User::count())->toBe(3)
        ->and(Spatie\Permission\Models\Role::count())->toBe(3);
});

it('publishes the live content as the fixtures hold it, with its images in the media library', function () {
    runSeed();
    $same = fn (array $published, array $fixture) => expect(withImagesAsLibraryKeepsThem($published))->toEqual(withImagesAsLibraryKeepsThem($fixture));

    $same(Page::firstWhere('key', 'home')->published, contractFixture('getPage/home.json'));
    $same(Page::firstWhere('key', 'insights-hub')->published, contractFixture('listInsights/default.json')['hub']);
    $same(Service::firstWhere('slug', 'branding')->published, contractFixture('getService/branding.json'));
    $same(SubService::firstWhere('slug', 'wordpress')->published, contractFixture('getSubService/wordpress.json'));
    $same(Insight::firstWhere('slug', 'mobile-performance')->published, contractFixture('getInsight/mobile-performance.json'));

    expect(Page::firstWhere('key', 'home')->published['hero']['image']['url'])->toContain('/storage/media/')
        ->and(Page::query()->publishedOnly()->count())->toBe(6)
        ->and(Service::query()->publishedOnly()->count())->toBe(5)
        ->and(SubService::query()->publishedOnly()->count())->toBe(27)
        ->and(Insight::query()->publishedOnly()->count())->toBe(3);
});

it('keeps menu order, sub-service parents and layouts from the fixtures', function () {
    runSeed();

    $order = collect(contractFixture('listServices/default.json')['items'])->pluck('slug')->all();
    $branding = Service::firstWhere('slug', 'branding');
    $brandingSubs = collect(contractFixture('getService/branding.json')['subServices'])->pluck('slug')->all();

    expect(Service::orderBy('position')->pluck('slug')->all())->toBe($order)
        ->and($branding->subServices()->pluck('slug')->all())->toBe($brandingSubs)
        ->and(SubService::firstWhere('slug', 'wordpress')->service->slug)->toBe('web-development')
        ->and(SubService::firstWhere('slug', 'wordpress')->layout)->toBe(SubServiceLayout::from(contractFixture('getSubService/wordpress.json')['layout']))
        ->and(Service::firstWhere('slug', 'branding')->title)->toBe('Branding');
});

it('flags the case studies as samples and leaves the legal pages in Draft', function () {
    runSeed();

    expect(CaseStudy::where('is_sample', true)->count())->toBe(3)
        ->and(LegalPage::where('status', ContentStatus::Draft)->whereNull('published')->count())->toBe(2)
        ->and(LegalPage::firstWhere('slug', 'terms')->draft)->toEqual(contractFixture('getLegalPage/terms.json'))
        ->and(LegalPage::firstWhere('slug', 'terms')->revisions()->count())->toBe(0);
});

it('seeds the redirects and the settings as version 1', function () {
    runSeed();

    expect(Redirect::orderBy('from_path')->get(['from_path', 'to_path', 'type'])->toArray())->toBe([
        ['from_path' => '/blog', 'to_path' => '/insights', 'type' => 301],
        ['from_path' => '/our-services', 'to_path' => '/services', 'type' => 301],
    ])
        ->and(SiteSettingsVersion::first()->version)->toBe(1)
        ->and(SiteSettingsVersion::first()->status)->toBe(SettingsStatus::Published)
        ->and(SiteSettingsVersion::first()->data)->toEqual(SettingsDefaults::draft()->toArray());
});

it('creates the three roles, with manage code for the Administrator only', function () {
    runSeed();

    expect(Spatie\Permission\Models\Role::pluck('name')->sort()->values()->all())
        ->toBe(collect(Role::cases())->map->value->sort()->values()->all())
        ->and(Spatie\Permission\Models\Role::findByName(Role::Administrator->value)->hasPermissionTo('manage code'))->toBeTrue()
        ->and(Spatie\Permission\Models\Role::findByName(Role::ContentEditor->value)->hasPermissionTo('manage code'))->toBeFalse();
});

it('creates one user per role and prints each password once, which then signs in', function () {
    $output = runSeed();

    $users = [
        'stephanie@gigastacktechnology.in' => Role::Administrator,
        'neha@gigastacktechnology.in' => Role::LeadManager,
        'priya@gigastacktechnology.in' => Role::ContentEditor,
    ];
    foreach ($users as $email => $role) {
        $user = User::firstWhere('email', $email);
        expect($user->hasRole($role->value))->toBeTrue()
            ->and(preg_match('/'.preg_quote($email, '/').'\s*\|\s*'.preg_quote($role->label(), '/').'\s*\|\s*(\S{20})\s*\|/', $output, $m))->toBe(1)
            ->and(Hash::check($m[1], $user->password))->toBeTrue()
            ->and($user->password)->not->toBe($m[1]);
    }
    expect(Page::firstWhere('key', 'home')->publishedBy->email)->toBe('stephanie@gigastacktechnology.in');
});

it('changes nothing and prints no password when run again', function () {
    runSeed();
    $page = Page::firstWhere('key', 'home');
    $page->draft = ['edited' => true];
    $page->save();
    $hash = User::firstWhere('email', 'neha@gigastacktechnology.in')->password;

    $output = runSeed();

    expect(Page::count())->toBe(6)
        ->and(ContentRevision::count())->toBe(44)
        ->and(User::count())->toBe(3)
        ->and($page->fresh()->draft)->toBe(['edited' => true])
        ->and(User::firstWhere('email', 'neha@gigastacktechnology.in')->password)->toBe($hash)
        ->and($output)->not->toContain('neha@gigastacktechnology.in');
});
