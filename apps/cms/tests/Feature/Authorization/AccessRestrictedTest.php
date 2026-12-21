<?php

use App\Domain\Content\Models\Page;
use App\Domain\Identity\Enums\Role;
use App\Domain\Leads\Models\Lead;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Http\Middleware\EnsureUserIsEnabled;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * S35 (reference/cms access-restricted): a signed-in user refused by a Policy sees the screen in the
 * admin shell, with a 403. The area screens arrive in C3–C8, so these routes stand in for them.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);

    Route::middleware(['web', 'auth', EnsureUserIsEnabled::class])->group(function () {
        Route::get('/_test/leads', fn () => 'leads')->can('viewAny', Lead::class);
        Route::get('/_test/pages', fn () => 'pages')->can('viewAny', Page::class);
        Route::get('/_test/users', fn () => 'users')->can('viewAny', User::class);
        Route::get('/_test/settings', fn () => 'settings')->can('viewAny', SiteSettingsVersion::class);
        Route::get('/_test/code', fn () => 'code')->can('manageCode', SiteSettingsVersion::class);
        Route::get('/_test/abort', fn () => abort(403));
    });
    Route::get('/api/v1/_test/leads', fn () => 'leads')->middleware(['auth:sanctum'])->can('viewAny', Lead::class);
});

function signedInAs(Role $role): User
{
    return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role->value));
}

it('shows S35 to a Content Editor opening leads, as the reference does', function () {
    $this->actingAs(signedInAs(Role::ContentEditor))->get('/_test/leads')
        ->assertForbidden()
        ->assertSee('<title>Access restricted · Gigastack Technology CMS</title>', false)
        ->assertSee('<aside class="sidebar"', false)
        ->assertSee('<div class="card empty-state"><div class="icon-badge"><svg', false)
        ->assertSee('class="icon-xl lucide lucide-lock"', false)
        ->assertSee('<h1 class="h2">You don’t have access to this page</h1><p class="muted">Leads and user management are limited to Administrators and Lead Managers.</p><a class="btn btn-primary" href="'.route('dashboard').'">Back to content</a></div>', false);
});

it('explains each area in the reference pattern and sends others back to the dashboard', function (Role $role, string $path, string $text) {
    $this->actingAs(signedInAs($role))->get($path)
        ->assertForbidden()
        ->assertSee('<p class="muted">'.$text.'</p>', false)
        ->assertSee('>Back to '.($role === Role::ContentEditor ? 'content' : 'dashboard').'</a>', false);
})->with([
    'Lead Manager, pages' => [Role::LeadManager, '/_test/pages', 'Pages, services, case studies, insights and media are limited to Administrators and Content Editors.'],
    'Lead Manager, users' => [Role::LeadManager, '/_test/users', 'User management and site settings are limited to Administrators.'],
    'Content Editor, settings' => [Role::ContentEditor, '/_test/settings', 'User management and site settings are limited to Administrators.'],
    'Content Editor, code' => [Role::ContentEditor, '/_test/code', 'Custom scripts and CSS need the “manage code” permission. Ask an Administrator.'],
]);

it('lets a permitted user through', function (Role $role, string $path) {
    $this->actingAs(signedInAs($role))->get($path)->assertOk();
})->with([
    [Role::LeadManager, '/_test/leads'],
    [Role::ContentEditor, '/_test/pages'],
    [Role::Administrator, '/_test/users'],
    [Role::Administrator, '/_test/code'],
]);

it('shows S35 without an area sentence for any other refusal', function () {
    $this->actingAs(signedInAs(Role::Administrator))->get('/_test/abort')
        ->assertForbidden()
        ->assertSee('<h1 class="h2">You don’t have access to this page</h1><a class="btn btn-primary"', false);
});

it('answers the API with JSON, not the screen', function () {
    $this->actingAs(signedInAs(Role::ContentEditor), 'sanctum')->getJson('/api/v1/_test/leads')
        ->assertForbidden()
        ->assertJsonStructure(['type', 'title', 'status', 'errors'])
        ->assertDontSee('empty-state');
});

it('sends a guest to sign in', function () {
    $this->get('/_test/leads')->assertRedirect('/sign-in');
});

it('builds the sidebar from the Policies, so a refused area is never offered', function () {
    Gate::before(fn (User $user, string $ability, array $arguments) => $ability === 'viewAny' && ($arguments[0] ?? null) === Lead::class ? false : null);

    $this->actingAs(signedInAs(Role::Administrator))->get('/')
        ->assertOk()
        ->assertDontSee('>Operations<', false)
        ->assertSee('Users &amp; Roles', false);
});
