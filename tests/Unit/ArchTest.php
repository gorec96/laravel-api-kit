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
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

arch()->preset()->php();

// The email verification link carries sha1(email) like Laravel's own, its signature is what protects it...
arch()->preset()->security()->ignoring([
    CreateEmailVerificationRequest::class,
    AppServiceProvider::class,
]);

// Every feature in app/Features follows the same conventions as the core...
$roots = ['App', ...array_map(
    fn (string $folder): string => 'App\\Features\\'.basename($folder),
    glob(dirname(__DIR__, 2).'/app/Features/*', GLOB_ONLYDIR) ?: [],
)];

/**
 * @return array<int, SplFileInfo>
 */
function layerFiles(string $layer): array
{
    $app = dirname(__DIR__, 2).'/app';

    return array_merge(...array_map(
        fn (string $folder): array => new Filesystem()->allFiles($folder),
        [...glob("{$app}/{$layer}", GLOB_ONLYDIR) ?: [], ...glob("{$app}/Features/*/{$layer}", GLOB_ONLYDIR) ?: []],
    ));
}

arch('no policies or gates')
    ->expect('App')
    ->not->toHaveSuffix('Policy')
    ->not->toUse([
        Gate::class,
        Illuminate\Contracts\Auth\Access\Gate::class,
        HandlesAuthorization::class,
        AuthorizesRequests::class,
    ]);

foreach ($roots as $root) {
    arch("form requests reject unknown fields in {$root}")
        ->expect("{$root}\\Http\\Requests")
        ->toHaveAttribute(FailOnUnknownFields::class);

    arch("notifications are sent through the queue in {$root}")
        ->expect("{$root}\\Notifications")
        ->toImplement(ShouldQueue::class);

    foreach (['Http\\Controllers', 'Actions'] as $layer) {
        arch("{$root}\\{$layer} leaves authorization and validation to form requests")
            ->expect("{$root}\\{$layer}")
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
    }
}

test('actions only create, update, or delete', function (): void {
    foreach (layerFiles('Actions') as $file) {
        expect($file->getFilenameWithoutExtension())->toMatch('/^(Create|Update|Delete)[A-Z]/');
    }
});

test('controllers are cruddy by design, or invokable', function (): void {
    foreach (layerFiles('Http/Controllers') as $file) {
        $controller = 'App'.str_replace(['/', '.php'], ['\\', ''], Str::after($file->getPathname(), dirname(__DIR__, 2).'/app'));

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
    foreach (layerFiles('Http/Requests') as $file) {
        expect($file->getFilenameWithoutExtension())->toMatch('/^(List|Show|Create|Update|Delete)[A-Z]\w*Request$/');
    }
});

test('migrations only go up', function (): void {
    foreach ([...new Filesystem()->files(dirname(__DIR__, 2).'/database/migrations'), ...layerFiles('migrations')] as $file) {
        expect(method_exists(require $file->getPathname(), 'down'))->toBeFalse("{$file->getFilename()} may not have a down method.");
    }
});
