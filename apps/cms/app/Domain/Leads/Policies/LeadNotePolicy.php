<?php

namespace App\Domain\Leads\Policies;

use App\Domain\Identity\Enums\Area;
use App\Domain\Leads\Models\LeadNote;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Lead notes are append-only: whoever works on leads adds them; nobody edits or deletes one.
 */
final class LeadNotePolicy
{
    public function create(User $user): Response
    {
        return Area::Leads->authorize($user);
    }

    public function update(User $user, LeadNote $note): bool
    {
        return false;
    }

    public function delete(User $user, LeadNote $note): bool
    {
        return false;
    }
}
