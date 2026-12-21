<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ETag and Cache-Control for successful published reads (FR-A02). Acts only on a 200 to GET/HEAD: it sets
 * ETag (md5 of the body) and `Cache-Control: private, max-age=0`, and answers 304 when If-None-Match holds
 * the ETag. Anything else, a 404 included, passes through untouched.
 */
final class CachePublishedRead
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $response;
        }
        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        $etag = '"'.md5((string) $response->getContent()).'"';
        $response->headers->set('ETag', $etag);
        $response->headers->set('Cache-Control', 'private, max-age=0');

        if ($this->matches((string) $request->headers->get('If-None-Match'), $etag)) {
            $response->setContent('');
            $response->setStatusCode(304);
            $response->headers->remove('Content-Type');
            $response->headers->remove('Content-Length');
        }

        return $response;
    }

    private function matches(string $header, string $etag): bool
    {
        foreach (explode(',', $header) as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '*' || preg_replace('/^W\//', '', $candidate) === $etag) {
                return true;
            }
        }

        return false;
    }
}
