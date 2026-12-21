<?php

use App\Http\Controllers\Auth\SignOutController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Content\PreviewController;
use App\Http\Controllers\Leads\ExportLeadsController;
use App\Http\Controllers\Preferences\UpdateThemeController;
use App\Http\Middleware\EnsureUserIsEnabled;
use App\Livewire\Auth\SetPassword;
use App\Livewire\Auth\SignIn;
use App\Livewire\Content\AboutEditor;
use App\Livewire\Content\ArticleEditor;
use App\Livewire\Content\CaseStudiesList;
use App\Livewire\Content\CaseStudyEditor;
use App\Livewire\Content\ContactEditor;
use App\Livewire\Content\HomepageEditor;
use App\Livewire\Content\InsightsList;
use App\Livewire\Content\LegalEditor;
use App\Livewire\Content\PagesList;
use App\Livewire\Content\ServiceEditor;
use App\Livewire\Content\ServicesList;
use App\Livewire\Content\SubServiceEditor;
use App\Livewire\Dev\ComponentGallery;
use App\Livewire\Leads\LeadDetail;
use App\Livewire\Leads\LeadInbox;
use App\Livewire\Media\MediaLibrary;
use App\Livewire\Settings\SiteSettingsEditor;
use App\Livewire\Users\UserEditor;
use App\Livewire\Users\UsersList;
use Illuminate\Support\Facades\Route;

/*
| The CMS has no registration and no self-service password reset: Administrators create users and
| reset passwords (reference/cms sign-in: "Ask an Administrator to reset it").
*/

Route::middleware('guest')->group(function (): void {
    Route::livewire('/sign-in', SignIn::class)->name('login');
});

// The verification link sent to a changed email address (FR-C14); signed, so it works signed in or out.
Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

// The invite link (FR-C14): 48 hours, signed; SetPassword checks the signature so an old link explains itself.
Route::livewire('/invite/{user}', SetPassword::class)->whereNumber('user')->middleware('throttle:20,1')->name('invite.accept');

Route::middleware(['auth', EnsureUserIsEnabled::class])->group(function (): void {
    // The cards and live counts arrive with the role-based dashboards in C2 step 6.
    Route::view('/', 'dashboard')->name('dashboard');

    Route::patch('/preferences/theme', UpdateThemeController::class)->name('preferences.theme');

    Route::post('/sign-out', SignOutController::class)->name('sign-out');

    // Pages (FR-C03, FR-C04). Each editor authorises its page through the content Policies.
    Route::livewire('/pages', PagesList::class)->name('pages.index');
    Route::livewire('/pages/home', HomepageEditor::class)->name('pages.home');
    Route::livewire('/pages/about', AboutEditor::class)->name('pages.about');
    Route::livewire('/pages/contact', ContactEditor::class)->name('pages.contact');
    Route::livewire('/pages/legal/{legal:slug}', LegalEditor::class)->name('pages.legal');

    // Services (FR-C05): the five services with their sub-services nested under them.
    Route::livewire('/services', ServicesList::class)->name('services.index');
    Route::livewire('/services/new', ServiceEditor::class)->name('services.create');
    Route::livewire('/services/{service:slug}', ServiceEditor::class)->name('services.edit');
    Route::livewire('/services/{service:slug}/new', SubServiceEditor::class)->name('services.sub-services.create');
    Route::livewire('/services/{service:slug}/{subService:slug}', SubServiceEditor::class)->scopeBindings()->name('services.sub-services.edit');

    // Case studies (FR-C06): samples until approved work is supplied; unverified results cannot publish.
    Route::livewire('/case-studies', CaseStudiesList::class)->name('case-studies.index');
    Route::livewire('/case-studies/new', CaseStudyEditor::class)->name('case-studies.create');
    Route::livewire('/case-studies/{caseStudy:slug}', CaseStudyEditor::class)->name('case-studies.edit');

    // Insights (FR-C07): articles with a body of blocks; the read time follows the words.
    Route::livewire('/insights', InsightsList::class)->name('insights.index');
    Route::livewire('/insights/new', ArticleEditor::class)->name('insights.create');
    Route::livewire('/insights/{insight:slug}', ArticleEditor::class)->name('insights.edit');

    // Media (FR-C08): the library; images are chosen in editors through the Add media dialog.
    Route::livewire('/media', MediaLibrary::class)->name('media.index');

    // Leads (FR-C12, FR-C13): Administrators and Lead Managers, through LeadPolicy.
    Route::livewire('/leads', LeadInbox::class)->name('leads.index');
    Route::get('/leads/export', ExportLeadsController::class)->name('leads.export');
    Route::livewire('/leads/{lead:reference}', LeadDetail::class)->name('leads.show');

    // Users & Roles (FR-C14): Administrators only, through UserPolicy.
    Route::livewire('/users', UsersList::class)->name('users.index');
    Route::livewire('/users/new', UserEditor::class)->name('users.create');
    Route::livewire('/users/{user}', UserEditor::class)->whereNumber('user')->name('users.edit');

    // Site Settings (FR-C15, FR-C16): Administrators only, through SiteSettingsPolicy.
    Route::livewire('/settings', SiteSettingsEditor::class)->name('settings.edit');

    // An editor's Preview: a fresh signed link to the website's draft mode.
    Route::get('/content/{type}/{id}/preview', PreviewController::class)->name('content.preview');

    // The component library in every state, for review and the browser tests. Never in production.
    if (app()->environment('local', 'testing')) {
        Route::livewire('/dev/components', ComponentGallery::class)->name('dev.components');
    }
});
