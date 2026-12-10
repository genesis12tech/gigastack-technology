<?php

namespace App\Domain\Content\Data\Attributes;

use Attribute;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Support\Validation\RequiringRule;

/**
 * The key must be in the payload, but its value may be empty or null: the contract lists it in
 * `required` without a minimum length, so laravel-data must not infer `required` (which rejects
 * '' and []) for it.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class RequiredKey extends Present implements RequiringRule {}
