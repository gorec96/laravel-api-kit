<?php

declare(strict_types=1);

use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

test('every authenticated route declares what it requires from a token', function (): void {
    // Revoking the token itself is open to any token.
    $exempt = ['logout'];
    $exempt[] = 'mcp'; // feature:Mcp

    $undeclared = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RegisteredRoute $route): bool => in_array('auth:sanctum', $route->gatherMiddleware(), true))
        ->reject(fn (RegisteredRoute $route): bool => in_array($route->getName(), $exempt, true) || in_array($route->uri(), $exempt, true))
        ->reject(fn (RegisteredRoute $route): bool => collect($route->gatherMiddleware())
            ->contains(fn (mixed $middleware): bool => is_string($middleware) && Str::startsWith($middleware, ['abilities:', 'ability:'])))
        ->map(fn (RegisteredRoute $route): string => implode('|', $route->methods()).' '.$route->uri())
        ->values()
        ->all();

    expect($undeclared)->toBe([], 'These routes need an abilities:/ability: middleware.');
});
