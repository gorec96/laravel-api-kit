<?php

declare(strict_types=1);

use App\Http\Requests\Auth\CreateEmailVerificationRequest;
use App\Providers\AppServiceProvider;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

arch()->preset()->php();

// The email verification link carries sha1(email) like Laravel's own, its signature is what protects it...
arch()->preset()->security()->ignoring([
    CreateEmailVerificationRequest::class,
    AppServiceProvider::class,
]);

arch('form requests reject unknown fields')
    ->expect('App\Http\Requests')
    ->toHaveAttribute(FailOnUnknownFields::class);

arch('notifications are sent through the queue')
    ->expect('App\Notifications')
    ->toImplement(ShouldQueue::class);

arch('no policies or gates')
    ->expect('App')
    ->not->toHaveSuffix('Policy')
    ->not->toUse([
        Gate::class,
        Illuminate\Contracts\Auth\Access\Gate::class,
        HandlesAuthorization::class,
        AuthorizesRequests::class,
    ]);

arch('controllers leave authorization and validation to form requests')
    ->expect('App\Http\Controllers')
    ->not->toUse([
        'abort',
        'abort_if',
        'abort_unless',
        'throw_if',
        'throw_unless',
        'validator',
        Validator::class,
        ValidationException::class,
    ]);

arch('actions leave authorization and validation to form requests')
    ->expect('App\Actions')
    ->not->toUse([
        'abort',
        'abort_if',
        'abort_unless',
        'throw_if',
        'throw_unless',
        'validator',
        Validator::class,
        ValidationException::class,
    ]);

test('actions only create, update, or delete', function (): void {
    foreach (new Filesystem()->allFiles(dirname(__DIR__, 2).'/app/Actions') as $file) {
        expect($file->getFilenameWithoutExtension())->toMatch('/^(Create|Update|Delete)[A-Z]/');
    }
});

test('controllers are cruddy by design, or invokable', function (): void {
    foreach (new Filesystem()->allFiles(dirname(__DIR__, 2).'/app/Http/Controllers') as $file) {
        $controller = 'App\\Http\\Controllers\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

        $methods = array_values(array_map(
            fn (ReflectionMethod $method): string => $method->getName(),
            array_filter(
                new ReflectionClass($controller)->getMethods(ReflectionMethod::IS_PUBLIC),
                fn (ReflectionMethod $method): bool => ! $method->isConstructor(),
            ),
        ));

        expect($methods === ['__invoke'] || array_diff($methods, ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']) === [])
            ->toBeTrue("{$controller} may only have the resource methods, or a single __invoke method.");
    }
});

test('form requests are named after the controller method they serve', function (): void {
    foreach (new Filesystem()->allFiles(dirname(__DIR__, 2).'/app/Http/Requests') as $file) {
        expect($file->getFilenameWithoutExtension())->toMatch('/^(List|Show|Create|Update|Delete)[A-Z]\w*Request$/');
    }
});

test('migrations only go up', function (): void {
    foreach (new Filesystem()->files(dirname(__DIR__, 2).'/database/migrations') as $file) {
        expect(method_exists(require $file->getPathname(), 'down'))->toBeFalse("{$file->getFilename()} may not have a down method.");
    }
});
