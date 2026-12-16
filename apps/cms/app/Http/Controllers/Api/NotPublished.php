<?php

namespace App\Http\Controllers\Api;

use App\Http\Problem;
use Illuminate\Http\JsonResponse;

/**
 * The 404 the four site endpoints answer until the site settings are first published.
 */
final class NotPublished
{
    public static function problem(): JsonResponse
    {
        return Problem::response(404, Problem::TYPE_BASE.'not-found', 'Not found', 'Site settings are not published yet.');
    }
}
