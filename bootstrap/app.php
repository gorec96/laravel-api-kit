<?php

declare(strict_types=1);

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\ReplayIdempotentRequests;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Middleware\PrefersJsonResponses;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // Every feature in app/Features brings its own routes, served like the ones in routes/api.php...
        api: [__DIR__.'/../routes/api.php', ...new Filesystem()->glob(__DIR__.'/../app/Features/*/routes.php')],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend([AssignRequestId::class, PrefersJsonResponses::class]);

        $middleware->throttleApi();

        $middleware->api(append: [ReplayIdempotentRequests::class]);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        // A token is refused for what it may not do before a route model is looked up, whether or not it exists...
        $middleware->prependToPriorityList(SubstituteBindings::class, CheckAbilities::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, CheckForAnyAbility::class);

        // There is no login page to send guests to, they just get a 401...
        $middleware->redirectGuestsTo(fn (): null => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (): true => true);

        // Every 404 looks the same, so what is hidden can not be told apart from what does not exist...
        $exceptions->render(fn (HttpExceptionInterface $exception): ?JsonResponse => $exception->getStatusCode() === 404
            ? response()->json(['message' => 'Not Found'], 404)
            : null);
    })->create();
