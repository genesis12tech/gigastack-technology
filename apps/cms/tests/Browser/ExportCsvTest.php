<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

/**
 * C6 in a real browser: reference/cms export-csv, -no-rows, -preparing and -error, at 1440 in both themes.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->travelTo(Carbon::parse('2026-10-30 12:00', 'Asia/Kolkata'));
    $this->manager = tap(User::factory()->create(['name' => 'Neha Das']), fn (User $user) => $user->assignRole(Role::LeadManager->value));
    $this->actingAs($this->manager);
    referenceLeads();
});

function openExport(User $user, ThemePreference $theme, string $query = ''): mixed
{
    $user->forceFill(['theme' => $theme])->save();

    return visit('/leads'.$query)->resize(1440, 1024)->click('#export')->assertVisible('#export-dialog');
}

it('opens the dialog with the count and the filters', function (ThemePreference $theme) {
    openExport($this->manager, $theme, '?status=new')
        ->assertSeeIn('#ex-title', 'Export 2 leads')
        ->assertSeeIn('#ex-chips', 'Status: New')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'export-csv-'.$theme->value);
})->with(ThemePreference::cases());

it('says when no leads match, with Export disabled', function (ThemePreference $theme) {
    openExport($this->manager, $theme, '?q=nobody')
        ->assertSeeIn('#ex-title', 'Export 0 leads')
        ->assertSee('No leads match these filters')
        ->assertAttribute('#ex-go', 'aria-disabled', 'true')
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'export-csv-no-rows-'.$theme->value);
})->with(ThemePreference::cases());

it('downloads the file and says so', function () {
    openExport($this->manager, ThemePreference::Light, '?status=new')
        ->click('#ex-go')
        ->assertSee('CSV downloaded · 2 leads')
        ->assertMissing('#export-dialog:not([style*="display: none"])')
        ->assertNoJavaScriptErrors();
});

it('shows "Preparing file…" while the file is made', function () {
    Route::get('/leads/export', function () {
        usleep(1_500_000);

        return response('x', 200, ['Content-Type' => 'text/csv']);
    })->middleware('web');

    openExport($this->manager, ThemePreference::Light)
        ->click('#ex-go')
        ->assertSeeIn('#ex-go', 'Preparing file…')
        ->screenshot(filename: 'export-csv-preparing-light');
});

it('says "Export failed. Try again." when the file cannot be made', function (ThemePreference $theme) {
    Route::get('/leads/export', fn () => abort(500))->middleware('web');

    openExport($this->manager, $theme)
        ->click('#ex-go')
        ->assertSee('Export failed. Try again.')
        ->assertNoAccessibilityIssues()
        ->screenshot(filename: 'export-csv-error-'.$theme->value);
})->with(ThemePreference::cases());
