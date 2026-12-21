<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;

/**
 * The link in the "Verify Email Address" mail sent after an Administrator changes someone's email. The route
 * is signed and expires; the hash must match the current address, so a link sent to an older address no
 * longer works. Nobody needs to be signed in to follow it.
 */
final class VerifyEmailController
{
    public function __invoke(string $id, string $hash): RedirectResponse
    {
        $user = User::query()->findOrFail($id);

        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->route(auth()->check() ? 'dashboard' : 'login')->with('toast', ['message' => 'Email address verified']);
    }
}
