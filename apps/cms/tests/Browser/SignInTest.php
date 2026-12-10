<?php

use App\Models\User;

/**
 * C2 step 1 in a real browser: the Alpine parts of the reference sign-in screen (show password, Caps
 * Lock hint, field errors that clear while typing) and a full sign-in, with no accessibility issues.
 */
beforeEach(function () {
    User::factory()->create(['email' => 'stephanie@gigastacktechnology.in', 'password' => 'correct-horse-battery']);
});

it('renders the sign-in screen with no JavaScript errors or accessibility issues', function () {
    visit('/sign-in')
        ->assertSee('Authorized users only')
        ->assertSee('Sign in securely')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues();
});

it('shows and hides the password', function () {
    visit('/sign-in')
        ->type('#password', 'secret-value')
        ->assertAttribute('#password', 'type', 'password')
        ->assertAttribute('#reveal', 'aria-label', 'Show password')
        ->click('#reveal')
        ->assertAttribute('#password', 'type', 'text')
        ->assertAttribute('#reveal', 'aria-pressed', 'true')
        ->assertAttribute('#reveal', 'aria-label', 'Hide password')
        ->click('#reveal')
        ->assertAttribute('#password', 'type', 'password')
        ->assertAttribute('#reveal', 'aria-pressed', 'false');
});

it('warns when Caps Lock is on, and hides the warning on blur', function () {
    $page = visit('/sign-in')->assertMissing('#caps');

    $page->script("document.querySelector('#password').dispatchEvent(new KeyboardEvent('keyup', { key: 'A', bubbles: true, modifierCapsLock: true }))");
    $page->assertVisible('#caps')->assertSeeIn('#caps', 'Caps Lock is on');

    $page->script("document.querySelector('#password').dispatchEvent(new FocusEvent('blur'))");
    $page->assertMissing('#caps');
});

it('marks empty fields and clears the mark as the user types', function () {
    $page = visit('/sign-in')
        ->press('Sign in securely')
        ->assertVisible('#email-err')
        ->assertSeeIn('#email-err', 'Enter your email address.')
        ->assertAttribute('#email', 'aria-invalid', 'true');

    $page->type('#email', 's')
        ->assertMissing('#email-err')
        ->assertAttribute('#email', 'aria-invalid', 'false');
});

it('shows the generic error and clears the password after a failed attempt', function () {
    visit('/sign-in')
        ->type('#email', 'stephanie@gigastacktechnology.in')
        ->type('#password', 'wrong-password')
        ->press('Sign in securely')
        ->assertVisible('#fail')
        ->assertSeeIn('#fail', 'Sign-in failed. Check your details and try again.')
        ->assertValue('#password', '')
        ->assertNoAccessibilityIssues();
});

it('signs in and opens the dashboard', function () {
    visit('/sign-in')
        ->type('#email', 'stephanie@gigastacktechnology.in')
        ->type('#password', 'correct-horse-battery')
        ->press('Sign in securely')
        ->assertPathIs('/')
        ->assertSee('Gigastack Technology CMS')
        ->assertSee('choose where to start.');
});
