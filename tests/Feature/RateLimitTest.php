<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    Notification::fake();

    $this->call = fn (string $routeName, string $ip = '127.0.0.1'): TestResponse => $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->json(Route::getRoutes()->getByName($routeName)->methods()[0], route($routeName, absolute: false));

    // Every other function limited the same way for the same kind of caller, whichever features the project keeps...
    $this->otherFunctions = fn (string $routeName): array => collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RegisteredRoute $route): bool => in_array('throttle:endpoint', $route->gatherMiddleware(), true) && $route->parameterNames() === [])
        ->filter(fn (RegisteredRoute $route): bool => in_array('auth:sanctum', $route->gatherMiddleware(), true) === in_array('auth:sanctum', Route::getRoutes()->getByName($routeName)->gatherMiddleware(), true))
        ->map(fn (RegisteredRoute $route): ?string => $route->getName())
        ->reject(fn (?string $name): bool => $name === $routeName)
        ->values()
        ->all();

    $this->assertNotThrottled = fn (TestResponse $response): mixed => expect($response->status())->not->toBe(429);
});

test('a signed-in user who reaches the limit of one function can still use the others', function (string $routeName): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user, ['*']);

    foreach (range(1, 6) as $ignored) {
        ($this->assertNotThrottled)(($this->call)($routeName));
    }

    ($this->call)($routeName)->assertTooManyRequests();

    expect(($this->otherFunctions)($routeName))->not->toBe([]);

    foreach (($this->otherFunctions)($routeName) as $other) {
        ($this->assertNotThrottled)(($this->call)($other));
    }

    $this->app['auth']->forgetGuards();
    Sanctum::actingAs(User::factory()->create(), ['*']);
    ($this->assertNotThrottled)(($this->call)($routeName));

    $this->travel(1)->minute();
    $this->app['auth']->forgetGuards();
    Sanctum::actingAs($user, ['*']);
    ($this->assertNotThrottled)(($this->call)($routeName));
})->with([
    'create a token' => 'tokens.store',
    'confirm two-factor authentication' => 'two-factor.confirmation.store',
    'request a new verification link' => 'verification.send',
]);

test('an address that reaches the limit of one function can still use the others', function (string $routeName): void {
    foreach (range(1, 6) as $ignored) {
        ($this->assertNotThrottled)(($this->call)($routeName, '203.0.113.10'));
    }

    ($this->call)($routeName, '203.0.113.10')->assertTooManyRequests();

    expect(($this->otherFunctions)($routeName))->not->toBe([]);

    foreach (($this->otherFunctions)($routeName) as $other) {
        ($this->assertNotThrottled)(($this->call)($other, '203.0.113.10'));
    }

    ($this->assertNotThrottled)(($this->call)($routeName, '203.0.113.20'));

    $this->travel(1)->minute();
    ($this->assertNotThrottled)(($this->call)($routeName, '203.0.113.10'));
})->with([
    'register' => 'register',
    'request a password reset link' => 'password.email',
    'reset the password' => 'password.store',
]);

test('token creations refused with 403 for an unconfirmed account still use up the token counter only', function (): void {
    Sanctum::actingAs(User::factory()->unverified()->create(), ['*']);

    foreach (range(1, 6) as $ignored) {
        ($this->call)('tokens.store')->assertForbidden();
    }

    ($this->call)('tokens.store')->assertTooManyRequests();
    ($this->call)('verification.send')->assertAccepted();
});

test('every throttled route counts on a named limiter, never on a bare number shared with other routes', function (): void {
    $shared = collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RegisteredRoute $route): bool => collect($route->gatherMiddleware())
            ->contains(fn (mixed $middleware): bool => is_string($middleware)
                && ($middleware === 'throttle' || Str::startsWith($middleware, 'throttle:'))
                && RateLimiter::limiter(Str::after($middleware, 'throttle:')) === null))
        ->map(fn (RegisteredRoute $route): string => implode('|', $route->methods()).' '.$route->uri())
        ->values()
        ->all();

    expect($shared)->toBe([], 'These routes need a named rate limiter, such as throttle:endpoint.');
});
