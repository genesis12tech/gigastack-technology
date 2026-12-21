<?php

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Identity\Enums\Role;
use App\Domain\Leads\Models\Lead;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;

/**
 * The C2 gate: every CMS route, for a guest, each role and a disabled user. A route added without an entry
 * here fails the first test, so each phase states who may open what (NFR-05: Policies on every route).
 *
 * Each entry: [method, uri, request data, [actor => [status, redirect or null]]].
 */
const ACTORS = ['guest', 'administrator', 'content_editor', 'lead_manager', 'disabled'];

/** The homepage's id, so the Preview route has a fixed address. */
const MATRIX_HOME_ID = '01JF8Z5Q9W0000000000000001';

/** A user to edit, so the user form has a fixed address. */
const MATRIX_USER_ID = 4242;

/**
 * @return array<string, array{0: string, 1: string, 2: array<string, mixed>, 3: array<string, array{0: int, 1: string|null}>}>
 */
function routeMatrix(): array
{
    $signedIn = fn (int $status, ?string $to = null): array => [
        'guest' => [302, '/sign-in'],
        'administrator' => [$status, $to],
        'content_editor' => [$status, $to],
        'lead_manager' => [$status, $to],
        'disabled' => [302, '/sign-in'],
    ];
    $content = fn (int $status): array => [...$signedIn($status), 'lead_manager' => [403, null]];
    $leads = fn (int $status): array => [...$signedIn($status), 'content_editor' => [403, null]];
    $admin = fn (int $status): array => [...$signedIn($status), 'content_editor' => [403, null], 'lead_manager' => [403, null]];

    return [
        'GET sign-in' => ['GET', '/sign-in', [], [
            'guest' => [200, null],
            'administrator' => [302, '/'],
            'content_editor' => [302, '/'],
            'lead_manager' => [302, '/'],
            'disabled' => [302, '/'],
        ]],
        'GET /' => ['GET', '/', [], $signedIn(200)],
        'PATCH preferences/theme' => ['PATCH', '/preferences/theme', ['theme' => 'dark'], $signedIn(204)],
        'POST sign-out' => ['POST', '/sign-out', [], $signedIn(302, '/sign-in')],
        'GET dev/components' => ['GET', '/dev/components', [], $signedIn(200)],
        // C3: pages are for content work; a Lead Manager gets the Access restricted screen.
        'GET pages' => ['GET', '/pages', [], $content(200)],
        'GET pages/home' => ['GET', '/pages/home', [], $content(200)],
        'GET pages/about' => ['GET', '/pages/about', [], $content(200)],
        'GET pages/contact' => ['GET', '/pages/contact', [], $content(200)],
        'GET pages/legal/{legal}' => ['GET', '/pages/legal/privacy-policy', [], $content(200)],
        // Preview redirects to the website's draft mode with a fresh signed link.
        'GET content/{type}/{id}/preview' => ['GET', '/content/page/'.MATRIX_HOME_ID.'/preview', [], $content(302)],
        // C4: services are content work too.
        'GET services' => ['GET', '/services', [], $content(200)],
        'GET services/new' => ['GET', '/services/new', [], $content(200)],
        'GET services/{service}' => ['GET', '/services/web-design', [], $content(200)],
        'GET services/{service}/new' => ['GET', '/services/web-design/new', [], $content(200)],
        'GET services/{service}/{subService}' => ['GET', '/services/web-design/landing-page-design', [], $content(200)],
        'GET case-studies' => ['GET', '/case-studies', [], $content(200)],
        'GET case-studies/new' => ['GET', '/case-studies/new', [], $content(200)],
        'GET case-studies/{caseStudy}' => ['GET', '/case-studies/accounting-firm', [], $content(200)],
        'GET insights' => ['GET', '/insights', [], $content(200)],
        'GET insights/new' => ['GET', '/insights/new', [], $content(200)],
        'GET insights/{insight}' => ['GET', '/insights/enquiry-form-fixes', [], $content(200)],
        // C5: the media library.
        'GET media' => ['GET', '/media', [], $content(200)],

        'GET leads' => ['GET', '/leads', [], $leads(200)],
        'GET users' => ['GET', '/users', [], $admin(200)],
        'GET users/new' => ['GET', '/users/new', [], $admin(200)],
        // Open to everyone: without a valid signature it shows the expired message.
        'GET invite/{user}' => ['GET', '/invite/'.MATRIX_USER_ID, [], array_fill_keys(ACTORS, [200, null])],
        'GET users/{user}' => ['GET', '/users/'.MATRIX_USER_ID, [], $admin(200)],
        // C7: Site Settings.
        'GET settings' => ['GET', '/settings', [], $admin(200)],
        // Unsigned, so refused for everyone; FR-C14 tests follow a signed link.
        'GET email/verify/{id}/{hash}' => ['GET', '/email/verify/'.MATRIX_USER_ID.'/'.sha1('x'), [], array_fill_keys(ACTORS, [403, null])],
        'GET leads/export' => ['GET', '/leads/export', [], $leads(200)],
        'GET leads/{lead}' => ['GET', '/leads/LD-0148', [], $leads(200)],
    ];
}

/**
 * Routes that come with packages, not with the CMS.
 */
function isPackageRoute(RouteDefinition $route): bool
{
    return (bool) preg_match('#^(livewire-[^/]+/|_boost/|sanctum/|storage/|up$|api/)#', $route->uri());
}

beforeEach(function () {
    $this->seed(RoleSeeder::class);

    foreach (['home', 'about', 'contact'] as $key) {
        Page::factory()->create([
            'key' => $key,
            'draft' => contractFixture("getPage/{$key}.json"),
            ...($key === 'home' ? ['id' => MATRIX_HOME_ID] : []),
        ]);
    }
    LegalPage::factory()->create(['slug' => 'privacy-policy', 'draft' => contractFixture('getLegalPage/privacy-policy.json')]);
    $service = Service::factory()->create(['slug' => 'web-design', 'title' => 'Web Design', 'draft' => contractFixture('getService/web-design.json')]);
    SubService::factory()->for($service)->create(['slug' => 'landing-page-design', 'title' => 'Landing page design', 'draft' => contractFixture('getSubService/landing-page-design.json')]);
    CaseStudy::factory()->create(['slug' => 'accounting-firm', 'title' => 'Accounting firm', 'draft' => contractFixture('getCaseStudy/accounting-firm.json')]);
    Lead::factory()->create(['reference' => 'LD-0148']);
    User::factory()->create(['id' => MATRIX_USER_ID])->assignRole(Role::ContentEditor->value);
    Insight::factory()->create(['slug' => 'enquiry-form-fixes', 'title' => 'Enquiry forms', 'draft' => contractFixture('getInsight/enquiry-form-fixes.json')]);
});

function actor(string $name): ?User
{
    return match ($name) {
        'guest' => null,
        'disabled' => tap(User::factory()->create(['disabled_at' => now()]), fn (User $user) => $user->assignRole(Role::Administrator->value)),
        default => tap(User::factory()->create(), fn (User $user) => $user->assignRole($name)),
    };
}

it('has an entry for every CMS route', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->reject(fn (RouteDefinition $route) => isPackageRoute($route))
        ->map(fn (RouteDefinition $route) => collect($route->methods())->reject(fn (string $method) => $method === 'HEAD')->first().' '.$route->uri())
        ->sort()->values()->all();

    expect($routes)->toEqualCanonicalizing(array_keys(routeMatrix()));
});

it('answers each actor as the matrix says', function (string $route, string $actor) {
    [$method, $uri, $data, $expected] = routeMatrix()[$route];
    [$status, $location] = $expected[$actor];

    $user = actor($actor);
    if ($user !== null) {
        $this->actingAs($user);
    }

    $response = $this->call($method, $uri, $data);

    $response->assertStatus($status);
    if ($location !== null) {
        $response->assertRedirect($location);
    }
})->with(array_keys(routeMatrix()))->with(ACTORS);
