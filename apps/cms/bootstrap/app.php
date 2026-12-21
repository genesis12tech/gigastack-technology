<?php

use App\Domain\Identity\Enums\Area;
use App\Http\Middleware\CachePublishedRead;
use App\Http\Problem;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Token abilities for the API route groups (FR-A03).
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'cache.read' => CachePublishedRead::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every api/* error is application/problem+json with an `errors` object (FR-A01, NFR-06).
        $exceptions->render(fn (AuthenticationException $e, Request $request) => $request->is('api/*')
            ? Problem::response(401, Problem::TYPE_BASE.'unauthenticated', 'Authentication required', 'Send a valid bearer token.', [], ['WWW-Authenticate' => 'Bearer'])
            : null);

        $exceptions->render(fn (ValidationException $e, Request $request) => $request->is('api/*')
            ? Problem::response(422, Problem::TYPE_BASE.'validation', 'Some information needs another check.', null, $e->errors())
            : null);

        $exceptions->render(fn (ThrottleRequestsException $e, Request $request) => $request->is('api/*')
            ? Problem::response(429, Problem::TYPE_BASE.'too-many-requests', 'Too many attempts. Please wait and try again.', null, [], array_intersect_key($e->getHeaders(), ['Retry-After' => true]))
            : null);

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            // Laravel turns the Sanctum ability refusal into a 403 HttpException that wraps it.
            if ($e->getPrevious() instanceof MissingAbilityException) {
                return Problem::response(403, Problem::TYPE_BASE.'forbidden', 'Forbidden', 'This token does not have the '.implode(', ', $e->getPrevious()->abilities()).' ability.');
            }
            $status = $e->getStatusCode();

            return Problem::response(
                $status,
                Problem::TYPE_BASE.($status === 404 ? 'not-found' : "http-{$status}"),
                $status === 404 ? 'Not found' : (Response::$statusTexts[$status] ?? 'Error'),
                null,
                [],
                $e->getHeaders(),
            );
        });

        // Anything else that escapes on api/* (a QueryException, say) is a 500 problem that leaks nothing. This
        // only changes the response: reporting is untouched. With debug on, Laravel's own page helps.
        $exceptions->render(fn (Throwable $e, Request $request) => $request->is('api/*') && ! config('app.debug')
            ? Problem::response(500, Problem::TYPE_BASE.'http-500', 'Internal Server Error')
            : null);

        // A signed-in user refused in the admin sees Access restricted (S35), naming the area when a Policy
        // refused. Guests (an expired signed link, say) and the API keep Laravel's own 403.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 403 || $request->is('api/*') || $request->expectsJson() || $request->user() === null) {
                return null;
            }
            $refusal = $e->getPrevious();
            $area = $refusal instanceof AuthorizationException ? Area::tryFrom((string) $refusal->getCode()) : null;

            return response()->view('errors.access-restricted', ['area' => $area], 403);
        });
    })->create();
