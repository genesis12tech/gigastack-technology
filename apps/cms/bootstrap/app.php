<?php

use App\Domain\Identity\Enums\Area;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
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
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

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
