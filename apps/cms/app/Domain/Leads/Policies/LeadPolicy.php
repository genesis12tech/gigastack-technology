<?php

namespace App\Domain\Leads\Policies;

use App\Domain\Identity\Enums\Area;
use App\Domain\Leads\Models\Lead;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Leads: Administrators and Lead Managers view, update the status and export CSV. No screen deletes a
 * lead, so nobody can.
 */
final class LeadPolicy
{
    public function viewAny(User $user): Response
    {
        return Area::Leads->authorize($user);
    }

    public function view(User $user, Lead $lead): Response
    {
        return Area::Leads->authorize($user);
    }

    public function update(User $user, Lead $lead): Response
    {
        return Area::Leads->authorize($user);
    }

    public function export(User $user): Response
    {
        return Area::Leads->authorize($user);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return false;
    }
}
