<?php

declare(strict_types=1);

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

// The command deletes code, so it only ever runs against a throwaway project...
beforeEach(function (): void {
    $this->project = sys_get_temp_dir().'/'.uniqid('features-');

    foreach ([
        'app/Features/Blog/feature.json' => '{"description": "Posts and authors", "requires": ["Roles"], "packages": ["acme/markdown"], "files": ["config/blog.php"]}',
        'app/Features/Blog/routes.php' => '<?php',
        'app/Features/Roles/feature.json' => '{"description": "Roles and permissions"}',
        'app/Models/User.php' => "<?php\nuse HasPosts; // feature:Blog\nuse HasRoles; // feature:Roles\n",
        'config/blog.php' => '<?php',
        'tests/Feature/Features/Blog/PostTest.php' => '<?php',
        'tests/Feature/Features/Roles/RoleTest.php' => '<?php',
        '.env.example' => "APP_NAME=Laravel\nBLOG_KEY= # feature:Blog\n",
    ] as $path => $contents) {
        File::ensureDirectoryExists(dirname("{$this->project}/{$path}"));
        File::put("{$this->project}/{$path}", $contents);
    }

    foreach (['bootstrap', 'database', 'routes'] as $directory) {
        File::makeDirectory("{$this->project}/{$directory}");
    }

    $this->app->setBasePath($this->project);
    $this->features = ['Blog' => 'Posts and authors', 'Roles' => 'Roles and permissions'];

    Process::fake();
});

afterEach(fn () => File::deleteDirectory($this->project));

test('unselected features are deleted with everything they brought', function (): void {
    $this->artisan('features:select')
        ->expectsChoice('Which features does this project keep?', ['Roles'], $this->features)
        ->expectsConfirmation('Delete Blog from this project?', 'yes')
        ->assertSuccessful();

    expect("{$this->project}/app/Features/Blog")->not->toBeDirectory()
        ->and("{$this->project}/tests/Feature/Features/Blog")->not->toBeDirectory()
        ->and("{$this->project}/config/blog.php")->not->toBeFile()
        ->and("{$this->project}/app/Features/Roles/feature.json")->toBeFile()
        ->and("{$this->project}/tests/Feature/Features/Roles/RoleTest.php")->toBeFile()
        ->and(File::get("{$this->project}/app/Models/User.php"))->toBe("<?php\nuse HasRoles; // feature:Roles\n")
        ->and(File::get("{$this->project}/.env.example"))->toBe("APP_NAME=Laravel\n");

    // Pint drops the imports the tagged lines leave unused, and only ever sees PHP files...
    Process::assertRan(fn (PendingProcess $process): bool => $process->command === ['vendor/bin/pint', "{$this->project}/app/Models/User.php"]
        && $process->path === $this->project);

    Process::assertRan(fn (PendingProcess $process): bool => $process->command === ['composer', 'remove', '--no-update', 'acme/markdown']
        && $process->path === $this->project);

    Process::assertRan(fn (PendingProcess $process): bool => $process->command === ['composer', 'update', 'acme/markdown']
        && $process->path === $this->project);
});

test('nothing is deleted without confirmation', function (): void {
    $this->artisan('features:select')
        ->expectsChoice('Which features does this project keep?', [], $this->features)
        ->expectsConfirmation('Delete Blog, Roles from this project?', 'no')
        ->assertSuccessful();

    expect("{$this->project}/app/Features/Blog/routes.php")->toBeFile()
        ->and(File::get("{$this->project}/app/Models/User.php"))->toContain('HasPosts', 'HasRoles');

    Process::assertNothingRan();
});

test('features can be deleted without being asked', function (): void {
    $this->artisan('features:select', ['--delete' => ['Blog']])->assertSuccessful();

    expect("{$this->project}/app/Features/Blog")->not->toBeDirectory()
        ->and("{$this->project}/app/Features/Roles")->toBeDirectory();
});

test('a feature another one needs can not be deleted alone', function (): void {
    $this->artisan('features:select', ['--delete' => ['Roles']])
        ->expectsOutputToContain('Blog needs Roles')
        ->assertExitCode(2);

    expect("{$this->project}/app/Features/Roles")->toBeDirectory();

    $this->artisan('features:select', ['--delete' => ['Roles', 'Blog']])->assertSuccessful();

    expect("{$this->project}/app/Features/Roles")->not->toBeDirectory();
});

test('an unknown feature deletes nothing', function (): void {
    $this->artisan('features:select', ['--delete' => ['Blog', 'Shop']])
        ->expectsOutputToContain('There is no feature named Shop')
        ->assertExitCode(2);

    expect("{$this->project}/app/Features/Blog")->toBeDirectory();
});

test('nothing is asked once no feature is left', function (): void {
    File::deleteDirectory("{$this->project}/app/Features");

    $this->artisan('features:select')->assertSuccessful();
});
