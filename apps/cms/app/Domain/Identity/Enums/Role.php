<?php

namespace App\Domain\Identity\Enums;

/**
 * The three CMS roles (reference/cms user form, Role radio).
 */
enum Role: string
{
    case Administrator = 'administrator';
    case LeadManager = 'lead_manager';
    case ContentEditor = 'content_editor';

    public function label(): string
    {
        return match ($this) {
            self::Administrator => 'Administrator',
            self::LeadManager => 'Lead Manager',
            self::ContentEditor => 'Content Editor',
        };
    }

    /**
     * The line under the role on the user form.
     */
    public function description(): string
    {
        return match ($this) {
            self::Administrator => 'Everything, including users',
            self::LeadManager => 'Leads only: view, update, export',
            self::ContentEditor => 'Pages, services, case studies, insights, media',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(fn (self $case): array => [$case->value, $case->label()], self::cases()), 1, 0);
    }
}
