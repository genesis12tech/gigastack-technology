<?php

namespace App\Domain\Leads\Enums;

/**
 * The rough budget on an enquiry (contract EnquiryRequest.budget, with its x-enum-labels).
 */
enum LeadBudget: string
{
    case Under50k = 'under-50k';
    case From50kTo150k = '50k-1.5l';
    case From150kTo5l = '1.5l-5l';
    case Above5l = '5l-plus';
    case NotSure = 'not-sure';

    public function label(): string
    {
        return match ($this) {
            self::Under50k => 'Under ₹50,000',
            self::From50kTo150k => '₹50,000 – ₹1.5 lakh',
            self::From150kTo5l => '₹1.5 lakh – ₹5 lakh',
            self::Above5l => 'Above ₹5 lakh',
            self::NotSure => 'Not sure yet',
        };
    }
}
