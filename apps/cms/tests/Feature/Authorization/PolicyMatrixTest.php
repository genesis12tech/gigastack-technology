<?php

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Models\LeadNote;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * Who can do what, from the PRD role table: Administrator everything (scripts and CSS only with
 * `manage code`), Content Editor the content areas and media, Lead Manager leads only.
 */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function userIn(Role $role): User
{
    return tap(User::factory()->create(), fn (User $user) => $user->assignRole($role->value));
}

/**
 * @param  class-string<Model>  $model
 */
function recordOf(string $model): Model
{
    return $model::factory()->create();
}

dataset('content models', [
    'pages' => Page::class,
    'legal pages' => LegalPage::class,
    'services' => Service::class,
    'sub-services' => SubService::class,
    'case studies' => CaseStudy::class,
    'insights' => Insight::class,
]);

describe('content', function () {
    it('lets Administrators and Content Editors work on content, and not Lead Managers', function (string $model) {
        foreach (['viewAny', 'create'] as $ability) {
            expect(userIn(Role::Administrator)->can($ability, $model))->toBeTrue()
                ->and(userIn(Role::ContentEditor)->can($ability, $model))->toBeTrue()
                ->and(userIn(Role::LeadManager)->can($ability, $model))->toBeFalse();
        }

        $record = recordOf($model);
        foreach (['view', 'update', 'delete', 'publish', 'unpublish'] as $ability) {
            expect(userIn(Role::Administrator)->can($ability, $record))->toBeTrue("Administrator {$ability}")
                ->and(userIn(Role::ContentEditor)->can($ability, $record))->toBeTrue("Content Editor {$ability}")
                ->and(userIn(Role::LeadManager)->can($ability, $record))->toBeFalse("Lead Manager {$ability}");
        }
    })->with('content models');

    it('lets Administrators and Content Editors manage media, and not Lead Managers', function () {
        $asset = recordOf(MediaAsset::class);

        foreach ([['viewAny', MediaAsset::class], ['create', MediaAsset::class], ['view', $asset], ['update', $asset], ['delete', $asset]] as [$ability, $argument]) {
            expect(userIn(Role::Administrator)->can($ability, $argument))->toBeTrue()
                ->and(userIn(Role::ContentEditor)->can($ability, $argument))->toBeTrue()
                ->and(userIn(Role::LeadManager)->can($ability, $argument))->toBeFalse();
        }
    });
});

describe('leads', function () {
    it('lets Administrators and Lead Managers view, update and export leads, and not Content Editors', function () {
        $lead = recordOf(Lead::class);

        foreach ([['viewAny', Lead::class], ['export', Lead::class], ['view', $lead], ['update', $lead], ['create', LeadNote::class]] as [$ability, $argument]) {
            expect(userIn(Role::Administrator)->can($ability, $argument))->toBeTrue()
                ->and(userIn(Role::LeadManager)->can($ability, $argument))->toBeTrue()
                ->and(userIn(Role::ContentEditor)->can($ability, $argument))->toBeFalse();
        }
    });

    it('keeps notes append-only and leads undeletable, for every role', function (Role $role) {
        $note = recordOf(LeadNote::class);

        expect(userIn($role)->can('update', $note))->toBeFalse()
            ->and(userIn($role)->can('delete', $note))->toBeFalse()
            ->and(userIn($role)->can('delete', $note->lead))->toBeFalse();
    })->with(Role::cases());
});

describe('users and roles', function () {
    it('lets only Administrators manage users', function (string $ability) {
        $other = User::factory()->create();
        $argument = in_array($ability, ['viewAny', 'create'], true) ? User::class : $other;

        expect(userIn(Role::Administrator)->can($ability, $argument))->toBeTrue()
            ->and(userIn(Role::ContentEditor)->can($ability, $argument))->toBeFalse()
            ->and(userIn(Role::LeadManager)->can($ability, $argument))->toBeFalse();
    })->with(['viewAny', 'view', 'create', 'update', 'changeRole', 'disable', 'enable']);

    it('does not let an Administrator disable their own account', function () {
        $admin = userIn(Role::Administrator);

        expect($admin->can('disable', $admin))->toBeFalse()
            ->and($admin->can('update', $admin))->toBeTrue();
    });
});

describe('site settings', function () {
    it('lets only Administrators manage site settings', function (string $ability) {
        expect(userIn(Role::Administrator)->can($ability, SiteSettingsVersion::class))->toBeTrue()
            ->and(userIn(Role::ContentEditor)->can($ability, SiteSettingsVersion::class))->toBeFalse()
            ->and(userIn(Role::LeadManager)->can($ability, SiteSettingsVersion::class))->toBeFalse();
    })->with(['viewAny', 'update', 'publish', 'restore', 'export', 'import']);

    it('needs manage code for custom scripts and CSS, which Administrators have', function () {
        expect(userIn(Role::Administrator)->can('manageCode', SiteSettingsVersion::class))->toBeTrue()
            ->and(userIn(Role::ContentEditor)->can('manageCode', SiteSettingsVersion::class))->toBeFalse()
            ->and(userIn(Role::LeadManager)->can('manageCode', SiteSettingsVersion::class))->toBeFalse();
    });

    it('refuses scripts and CSS to an Administrator without manage code', function () {
        RoleModel::findByName(Role::Administrator->value, 'web')->revokePermissionTo(Permission::ManageCode->value);
        $admin = userIn(Role::Administrator)->fresh();

        expect($admin->can('manageCode', SiteSettingsVersion::class))->toBeFalse()
            ->and($admin->can('update', SiteSettingsVersion::class))->toBeTrue();
    });
});

it('refuses everything to a user with no role', function () {
    $user = User::factory()->create();

    foreach ([Page::class, MediaAsset::class, Lead::class, User::class, SiteSettingsVersion::class] as $model) {
        expect($user->can('viewAny', $model))->toBeFalse();
    }
});
