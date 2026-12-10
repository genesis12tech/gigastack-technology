<?php

namespace App\Domain\Content\Policies;

use App\Domain\Identity\Enums\Area;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Content (pages, legal, services, sub-services, case studies, insights): Administrators and Content
 * Editors. Rules of a single screen (a fixed page that cannot be deleted, say) narrow these when that
 * screen is built.
 */
abstract class ContentPolicy
{
    public function viewAny(User $user): Response
    {
        return Area::Content->authorize($user);
    }

    public function view(User $user, Model $record): Response
    {
        return Area::Content->authorize($user);
    }

    public function create(User $user): Response
    {
        return Area::Content->authorize($user);
    }

    public function update(User $user, Model $record): Response
    {
        return Area::Content->authorize($user);
    }

    public function delete(User $user, Model $record): Response
    {
        return Area::Content->authorize($user);
    }

    public function publish(User $user, Model $record): Response
    {
        return Area::Content->authorize($user);
    }

    public function unpublish(User $user, Model $record): Response
    {
        return Area::Content->authorize($user);
    }
}
