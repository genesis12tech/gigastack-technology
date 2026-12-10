<?php

namespace App\Domain\Identity\Enums;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * The CMS areas and who reaches them (PRD role table). Policies ask this, and a refusal carries the area
 * so the Access restricted screen (S35) can say why.
 */
enum Area: string
{
    /** Pages (with legal), services, sub-services, case studies, insights and media. */
    case Content = 'content';
    case Leads = 'leads';
    /** Users & Roles and Site Settings. */
    case Administration = 'administration';
    /** Integrations scripts and Advanced CSS: the `manage code` permission, not a role. */
    case Code = 'code';

    public function allows(User $user): bool
    {
        if ($this === self::Code) {
            return $user->checkPermissionTo(Permission::ManageCode->value);
        }

        return in_array($user->cmsRole(), $this->roles(), true);
    }

    /**
     * Allow, or refuse with this area named for S35.
     */
    public function authorize(User $user): Response
    {
        return $this->allows($user) ? Response::allow() : Response::deny($this->restrictedMessage(), $this->value);
    }

    /**
     * @return list<Role>
     */
    public function roles(): array
    {
        return match ($this) {
            self::Content => [Role::Administrator, Role::ContentEditor],
            self::Leads => [Role::Administrator, Role::LeadManager],
            self::Administration, self::Code => [Role::Administrator],
        };
    }

    /**
     * The sentence under "You don’t have access to this page". Leads is the reference's own text; the
     * others follow its pattern (approved for C2 step 4).
     */
    public function restrictedMessage(): string
    {
        return match ($this) {
            self::Content => 'Pages, services, case studies, insights and media are limited to Administrators and Content Editors.',
            self::Leads => 'Leads and user management are limited to Administrators and Lead Managers.',
            self::Administration => 'User management and site settings are limited to Administrators.',
            self::Code => 'Custom scripts and CSS need the “manage code” permission. Ask an Administrator.',
        };
    }
}
