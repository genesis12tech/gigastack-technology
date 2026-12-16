<?php

namespace App\Http;

use Illuminate\Http\JsonResponse;

/**
 * An RFC 9457 problem document, as the contract's Problem schema defines it. `errors` is always a JSON object.
 */
final class Problem
{
    public const TYPE_BASE = 'https://gigastacktechnology.in/problems/';

    /**
     * @param  array<string, mixed>  $errors
     * @param  array<string, string>  $headers
     */
    public static function response(int $status, string $type, string $title, ?string $detail = null, array $errors = [], array $headers = []): JsonResponse
    {
        $body = ['type' => $type, 'title' => $title, 'status' => $status];

        if ($detail !== null) {
            $body['detail'] = $detail;
        }

        $body['errors'] = (object) $errors;

        return new JsonResponse($body, $status, ['Content-Type' => 'application/problem+json'] + $headers);
    }
}
