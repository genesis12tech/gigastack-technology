<?php

namespace Database\Seeders;

use App\Domain\Identity\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * One user per role, as on the reference Users & Roles screen. Each new user gets a random password
 * that is stored hashed and printed once; users that already exist are left alone.
 */
class UserSeeder extends Seeder
{
    public const string ADMINISTRATOR = 'stephanie@gigastacktechnology.in';

    /**
     * The people from the reference CMS demo. They stand in until the real Lead Manager and Content
     * Editor are invited, then `users:remove-demo` deletes them before launch. Stephanie stays.
     */
    public const array DEMO = ['neha@gigastacktechnology.in', 'priya@gigastacktechnology.in'];

    /**
     * @var list<array{name: string, email: string, role: Role}>
     */
    private const array USERS = [
        ['name' => 'Stephanie', 'email' => self::ADMINISTRATOR, 'role' => Role::Administrator],
        ['name' => 'Neha Das', 'email' => 'neha@gigastacktechnology.in', 'role' => Role::LeadManager],
        ['name' => 'Priya Ghosh', 'email' => 'priya@gigastacktechnology.in', 'role' => Role::ContentEditor],
    ];

    public function run(): void
    {
        $printed = [];

        foreach (self::USERS as $seed) {
            if (User::where('email', $seed['email'])->exists()) {
                continue;
            }

            $password = Str::password(20, symbols: false);
            $user = User::create(['name' => $seed['name'], 'email' => $seed['email'], 'password' => $password]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($seed['role']->value);
            activity()->performedOn($user)->event('created')->log('Account created');

            $printed[] = [$seed['name'], $seed['email'], $seed['role']->label(), $password];
        }

        if ($printed !== [] && $this->command !== null) {
            $this->command->warn('One-time passwords: shown once, never stored in plain text. Hand them over now.');
            $this->command->table(['Name', 'Email', 'Role', 'Password'], $printed);
        }
    }
}
