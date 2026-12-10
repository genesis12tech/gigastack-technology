<?php

use App\Http\Controllers\Auth\SignOutController;
use App\Http\Middleware\EnsureUserIsEnabled;
use App\Livewire\Auth\SignIn;
use Illuminate\Support\Facades\Route;

/*
| The CMS has no registration and no self-service password reset: Administrators create users and
| reset passwords (reference/cms sign-in: "Ask an Administrator to reset it").
*/

Route::middleware('guest')->group(function (): void {
    Route::livewire('/sign-in', SignIn::class)->name('login');
});

Route::middleware(['auth', EnsureUserIsEnabled::class])->group(function (): void {
    // Replaced by the role-based dashboards in C2 step 6.
    Route::view('/', 'dashboard')->name('dashboard');

    Route::post('/sign-out', SignOutController::class)->name('sign-out');
});
