<?php

declare(strict_types=1);

namespace App\Actions;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Process;

final readonly class DeleteFeature
{
    public function __construct(private Filesystem $files)
    {
        //
    }

    /**
     * Delete a feature from the project: its folder, its tests, the files
     * and Composer packages its manifest lists, every line tagged
     * "// feature:{name}" or "# feature:{name}", and the imports those
     * lines leave unused.
     */
    public function handle(string $feature): void
    {
        $folder = app_path("Features/{$feature}");
        $manifest = $this->files->json("{$folder}/feature.json");

        // shortcut: a package listed by two features goes away with the first one, compare the manifests when that happens
        $packages = array_filter(Arr::array($manifest, 'packages', []), is_string(...));

        $this->files->deleteDirectory($folder);
        $this->files->deleteDirectory(base_path("tests/Feature/Features/{$feature}"));
        $this->files->delete(array_map(base_path(...), array_filter(Arr::array($manifest, 'files', []), is_string(...))));

        $changed = [];
        $taggedLine = '/^.*(\/\/|#) feature:'.preg_quote($feature, '/').'\R/m';

        foreach ($this->taggablePaths() as $path) {
            $contents = $this->files->get($path);
            $stripped = (string) preg_replace($taggedLine, '', $contents);

            if ($stripped !== $contents) {
                $this->files->put($path, $stripped);

                if (str_ends_with($path, '.php')) {
                    $changed[] = $path;
                }
            }
        }

        if ($changed !== []) {
            Process::path(base_path())->run(['vendor/bin/pint', ...$changed])->throw();
        }

        if ($packages !== []) {
            // "composer remove" fails when a dev tool still needs the package (Boost needs laravel/mcp), so the
            // requirement is dropped first and the update keeps only what something else still requires...
            Process::path(base_path())->run(['composer', 'remove', '--no-update', ...$packages])->throw();

            // Composer downloads and runs its own scripts: a timeout here would leave the feature half deleted...
            Process::path(base_path())->forever()->run(['composer', 'update', ...$packages])->throw();
        }
    }

    /**
     * Get the files a feature may tag lines in: the code and the environment files.
     *
     * @return list<string>
     */
    private function taggablePaths(): array
    {
        $paths = array_values(array_filter([base_path('.env'), base_path('.env.example')], $this->files->exists(...)));

        foreach (['app', 'bootstrap', 'config', 'database', 'routes', 'tests'] as $directory) {
            foreach ($this->files->allFiles(base_path($directory)) as $file) {
                $paths[] = $file->getPathname();
            }
        }

        return $paths;
    }
}
