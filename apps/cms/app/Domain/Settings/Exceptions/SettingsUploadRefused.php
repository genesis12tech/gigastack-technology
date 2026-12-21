<?php

namespace App\Domain\Settings\Exceptions;

use DomainException;

/**
 * A Site Settings upload that fails its slot's on-screen check; the message is shown under the tile.
 */
final class SettingsUploadRefused extends DomainException {}
