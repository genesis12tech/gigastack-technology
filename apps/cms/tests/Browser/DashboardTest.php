<?php

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Models\Lead;
use App\Domain\Media\Models\MediaAsset;
use App\Models\User;
use Database\Seeders\RoleSeeder;

/**
 * The C2 gate in a real browser: the three dashboards at 1440 in both themes, with data shaped like the
 * reference's (screenshots compared by eye with reference/cms dashboard and dashboard-content-editor).
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->travelTo(now()->setTimezone('Asia/Kolkata')->setTime(14, 30)->utc());

    $this->users = [
        Role::Administrator->value => User::factory()->create(['name' => 'Stephanie']),
        Role::ContentEditor->value => User::factory()->create(['name' => 'Priya Ghosh']),
        Role::LeadManager->value => User::factory()->create(['name' => 'Anna Rossi']),
    ];
    foreach ($this->users as $role => $user) {
        $user->assignRole($role);
    }
    $by = $this->users[Role::Administrator->value];

    foreach (['home', 'about', 'contact'] as $key) {
        Page::factory()->published($by)->create(['key' => $key]);
    }
    LegalPage::factory()->count(2)->create();
    Service::factory()->count(5)->create();
    CaseStudy::factory()->published($by)->count(3)->create();
    Insight::factory()->published($by)->count(3)->create();
    MediaAsset::factory()->count(24)->create();
    Lead::factory()->count(2)->create(['status' => LeadStatus::New]);
});

it('shows each role its dashboard with no JavaScript errors or accessibility issues, in both themes', function (Role $role, ThemePreference $theme) {
    $user = $this->users[$role->value];
    $user->forceFill(['theme' => $theme])->save();
    $this->actingAs($user);

    visit('/')
        ->resize(1440, 900)
        ->assertScript('document.documentElement.dataset.theme', $theme->value)
        ->assertSee('Good afternoon, '.$user->firstName())
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'dashboard-'.$role->value.'-'.$theme->value);
})->with([Role::Administrator, Role::ContentEditor, Role::LeadManager])->with(ThemePreference::cases());
