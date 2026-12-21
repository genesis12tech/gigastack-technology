<?php

namespace App\Domain\Identity\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ends every session a user has (database sessions) and forgets "remember me", so removed access applies now.
 */
final class SignOutEverywhere
{
    public function handle(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->getKey())->delete();
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }
}
