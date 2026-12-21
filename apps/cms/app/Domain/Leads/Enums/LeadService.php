<?php

namespace App\Domain\Leads\Enums;

/**
 * The service an enquiry is about (contract EnquiryRequest.service, with its x-enum-labels).
 */
enum LeadService: string
{
    case WebDesign = 'web-design';
    case WebDevelopment = 'web-development';
    case DigitalMarketing = 'digital-marketing';
    case Branding = 'branding';
    case MobileAppDevelopment = 'mobile-app-development';
    case NotSure = 'not-sure';

    public function label(): string
    {
        return match ($this) {
            self::WebDesign => 'Web Design',
            self::WebDevelopment => 'Web Development',
            self::DigitalMarketing => 'Digital Marketing',
            self::Branding => 'Branding',
            self::MobileAppDevelopment => 'Mobile App Development',
            self::NotSure => 'Not sure yet',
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
