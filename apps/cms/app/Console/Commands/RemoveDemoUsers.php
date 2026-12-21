<?php

namespace App\Console\Commands;

use App\Domain\Identity\Actions\RemoveDemoUsers as RemoveDemoUsersAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

#[Signature('users:remove-demo {--force : Run in production without asking}')]
#[Description('Delete the demo accounts (Neha, Priya) once real users hold their roles')]
class RemoveDemoUsers extends Command
{
    use ConfirmableTrait;

    public function handle(RemoveDemoUsersAction $remove): int
    {
        if (! $this->confirmToProceed()) {
            return self::FAILURE;
        }

        $result = $remove->handle();

        foreach ($result['missing'] as $role) {
            $this->error("No other enabled {$role->label()} has accepted an invite yet. Invite the real {$role->label()} first.");
        }

        if ($result['missing'] !== []) {
            return self::FAILURE;
        }

        if ($result['removed'] === []) {
            $this->info('No demo users left.');

            return self::SUCCESS;
        }

        foreach ($result['removed'] as $user) {
            $this->line("Removed {$user->name} ({$user->email})");
        }

        return self::SUCCESS;
    }
}
