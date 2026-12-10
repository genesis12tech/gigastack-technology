<?php

use App\Http\Controllers\Auth\SignOutController;
use App\Http\Controllers\Preferences\UpdateThemeController;
use App\Http\Middleware\EnsureUserIsEnabled;
use App\Livewire\Auth\SignIn;
use App\Livewire\Dev\ComponentGallery;
use Illuminate\Support\Facades\Route;

/*
| The CMS has no registration and no self-service password reset: Administrators create users and
| reset passwords (reference/cms sign-in: "Ask an Administrator to reset it").
*/

Route::middleware('guest')->group(function (): void {
    Route::livewire('/sign-in', SignIn::class)->name('login');
});

Route::middleware(['auth', EnsureUserIsEnabled::class])->group(function (): void {
    // The cards and live counts arrive with the role-based dashboards in C2 step 6.
    Route::view('/', 'dashboard')->name('dashboard');

    Route::patch('/preferences/theme', UpdateThemeController::class)->name('preferences.theme');

    Route::post('/sign-out', SignOutController::class)->name('sign-out');

    // The component library in every state, for review and the browser tests. Never in production.
    if (app()->environment('local', 'testing')) {
        Route::livewire('/dev/components', ComponentGallery::class)->name('dev.components');
    }
});
