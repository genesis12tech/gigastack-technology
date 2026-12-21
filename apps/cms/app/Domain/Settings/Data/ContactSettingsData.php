<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Data;

/**
 * Contact & social (reference data-k contact.*). Empty strings mean not set.
 */
final class ContactSettingsData extends Data
{
    public function __construct(
        #[RequiredKey]
        public string $company,
        #[RequiredKey]
        public string $email,
        #[RequiredKey]
        public string $phone,
        #[RequiredKey]
        public string $whatsapp,
        #[RequiredKey]
        public string $address,
        #[RequiredKey]
        public string $hours,
        #[RequiredKey]
        public string $map,
        #[RequiredKey]
        public string $linkedin,
        #[RequiredKey]
        public string $instagram,
        #[RequiredKey]
        public string $facebook,
        #[RequiredKey]
        public string $x,
        #[RequiredKey]
        public string $youtube,
    ) {}
}
