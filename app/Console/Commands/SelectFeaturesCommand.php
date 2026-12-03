<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\DeleteFeature;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\multiselect;

#[Signature('features:select {--delete=* : Delete this feature without asking}')]
#[Description('Choose the features this project keeps, and delete the others')]
final class SelectFeaturesCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(DeleteFeature $deleteFeature, Filesystem $files): int
    {
        $manifests = [];

        foreach (array_filter($files->glob(app_path('Features/*/feature.json')), is_string(...)) as $manifest) {
            $manifests[basename(dirname($manifest))] = $files->json($manifest);
        }

        if ($manifests === []) {
            return self::SUCCESS;
        }

        $features = array_keys($manifests);
        $deleted = array_filter(Arr::wrap($this->option('delete')), is_string(...));

        if ($deleted === []) {
            // Without a terminal nothing can be unselected, so every feature is kept...
            $kept = multiselect(
                label: 'Which features does this project keep?',
                options: array_map(fn (array $manifest): string => Arr::string($manifest, 'description'), $manifests),
                default: $features,
                hint: 'The others are deleted from the project.',
            );

            $deleted = array_diff($features, $kept);

            if ($deleted === [] || ! confirm('Delete '.implode(', ', $deleted).' from this project?', default: false)) {
                return self::SUCCESS;
            }
        }

        foreach (array_diff($deleted, $features) as $unknown) {
            $this->components->error("There is no feature named {$unknown}.");

            return self::INVALID;
        }

        foreach (array_diff($features, $deleted) as $feature) {
            foreach (array_intersect(array_filter(Arr::array($manifests[$feature], 'requires', []), is_string(...)), $deleted) as $required) {
                $this->components->error("{$feature} needs {$required}: keep both or delete both.");

                return self::INVALID;
            }
        }

        foreach ($deleted as $feature) {
            $deleteFeature->handle($feature);

            $this->components->info("{$feature} deleted.");
        }

        return self::SUCCESS;
    }
}
