<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\Role;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Launch checklist: delete the demo accounts (UserSeeder::DEMO), but only once every role they hold has
 * another enabled user who has accepted an invite, so the CMS never loses its Lead Manager or Content
 * Editor. All or nothing. Their sessions go with them; content they published keeps published_by null.
 */
final class RemoveDemoUsers
{
    /**
     * @return array{removed: list<User>, missing: list<Role>}
     */
    public function handle(): array
    {
        $demo = User::query()->whereIn('email', UserSeeder::DEMO)->orderBy('email')->get();

        $missing = [];
        foreach ($demo as $user) {
            $role = $user->cmsRole();
            if ($role !== null && ! in_array($role, $missing, true) && ! $this->hasReplacement($role)) {
                $missing[] = $role;
            }
        }

        if ($missing !== []) {
            return ['removed' => [], 'missing' => $missing];
        }

        DB::transaction(function () use ($demo): void {
            foreach ($demo as $user) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $user->delete();
                activity()->event('deleted')
                    ->withProperties(['email' => $user->email])
                    ->log("Demo account removed: {$user->name} ({$user->email})");
            }
        });

        return ['removed' => array_values($demo->all()), 'missing' => []];
    }

    private function hasReplacement(Role $role): bool
    {
        return User::role($role->value)
            ->whereNotIn('email', UserSeeder::DEMO)
            ->whereNull('disabled_at')
            ->where(fn ($query) => $query->whereNull('invited_at')->orWhereNotNull('invite_accepted_at'))
            ->exists();
    }
}
