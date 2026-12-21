<?php

namespace App\Domain\Media\Policies;

use App\Domain\Identity\Enums\Area;
use App\Domain\Media\Models\MediaAsset;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * The media library: Administrators and Content Editors.
 */
final class MediaAssetPolicy
{
    public function viewAny(User $user): Response
    {
        return Area::Content->authorize($user);
    }

    public function view(User $user, MediaAsset $asset): Response
    {
        return Area::Content->authorize($user);
    }

    public function create(User $user): Response
    {
        return Area::Content->authorize($user);
    }

    public function update(User $user, MediaAsset $asset): Response
    {
        return Area::Content->authorize($user);
    }

    public function delete(User $user, MediaAsset $asset): Response
    {
        return Area::Content->authorize($user);
    }
}
