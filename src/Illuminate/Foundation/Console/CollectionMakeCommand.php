<?php

namespace Illuminate\Foundation\Console;

use Illuminate\Console\GeneratorCommand;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use function Laravel\Prompts\suggest;

#[AsCommand(name: 'make:collection')]
class CollectionMakeCommand extends GeneratorCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:collection
                    {name : The name of the collection}
                    {--f|force : Create the class even if the collection already exists}
                    {--m|model= : The model that the collection should be used by}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new collection class';

    /**
     * The type of class being generated.
     *
     * @var string
     */
    protected $type = 'Collection';

    /**
     * Execute the console command.
     */
    public function handle(): ?bool
    {
        if (parent::handle() === false) {
            return false;
        }

        $model = $this->modelOption();

        if ($model !== null) {
            $this->addCollectedByAttributeToModel($model);
        }

        return null;
    }

    /**
     * Build the class with the given name.
     *
     * @param  string  $name
     */
    protected function buildClass($name): string
    {
        $stub = parent::buildClass($name);

        $model = $this->modelOption();

        if ($model === null) {
            return $stub;
        }

        $modelClass = $this->parseModel($model);

        $replace = [
            '{{ namespacedModel }}' => $modelClass,
            '{{namespacedModel}}' => $modelClass,
            '{{ model }}' => class_basename($modelClass),
            '{{model}}' => class_basename($modelClass),
        ];

        return str_replace(
            array_keys($replace), array_values($replace), $stub
        );
    }

    /**
     * Add the "CollectedBy" attribute to the model so it uses the generated collection.
     */
    protected function addCollectedByAttributeToModel(string $model): void
    {
        $model = $this->parseModel($model);

        $path = $this->getPath($model);

        if (! $this->files->exists($path)) {
            $this->components->warn("Model [{$model}] does not exist, add the CollectedBy attribute to it yourself.");

            return;
        }

        $contents = $this->files->get($path);

        if (str_contains($contents, '#[CollectedBy(')) {
            $this->components->warn("Model [{$model}] already has a CollectedBy attribute.");

            return;
        }

        $collection = $this->qualifyClass($this->getNameInput());

        $eol = str_contains($contents, "\r\n") ? "\r\n" : "\n";

        $attributed = preg_replace(
            '/^((?:(?:abstract|final|readonly)\s+)*class\s+'.preg_quote(class_basename($model), '/').'\b)/m',
            '#[CollectedBy('.class_basename($collection).'::class)]'.$eol.'$1',
            $contents,
            1,
            $count,
        );

        if ($attributed === null || $count === 0) {
            $this->components->warn("Unable to find the [{$model}] class declaration, add the CollectedBy attribute to it yourself.");

            return;
        }

        $this->files->put($path, $this->addImportsToModel($attributed, [
            'Illuminate\Database\Eloquent\Attributes\CollectedBy',
            $collection,
        ], $eol));

        $this->components->info(sprintf('Model [%s] now uses the [%s] collection.', $path, $collection));
    }

    /**
     * Add the given imports to the model if they are missing.
     *
     * @param  array<int, string>  $imports
     */
    protected function addImportsToModel(string $contents, array $imports, string $eol): string
    {
        $imports = array_filter($imports, fn (string $import): bool => ! str_contains($contents, "use {$import};"));

        if ($imports === []) {
            return $contents;
        }

        $uses = implode('', array_map(fn (string $import): string => "use {$import};".$eol, $imports));

        if (preg_match_all('/^use [^;]+;\R/m', $contents, $matches, PREG_OFFSET_CAPTURE) > 0) {
            [$lastUse, $offset] = $matches[0][count($matches[0]) - 1];

            return substr_replace($contents, $uses, $offset + strlen($lastUse), 0);
        }

        return preg_replace('/^(namespace [^;]+;\R)/m', '$1'.$eol.$uses, $contents, 1) ?? $contents;
    }

    /**
     * Get the model given through the "model" option.
     */
    protected function modelOption(): ?string
    {
        $model = $this->option('model');

        return is_string($model) && $model !== '' ? $model : null;
    }

    /**
     * Get the fully-qualified model class name.
     *
     * @throws \InvalidArgumentException
     */
    protected function parseModel(string $model): string
    {
        if (preg_match('/[^A-Za-z0-9_\/\\\\]/', $model)) {
            throw new InvalidArgumentException('Model name contains invalid characters.');
        }

        return $this->qualifyModel($model);
    }

    /**
     * Get the stub file for the generator.
     */
    protected function getStub(): string
    {
        return $this->modelOption() !== null
            ? $this->resolveStubPath('/stubs/collection.model.stub')
            : $this->resolveStubPath('/stubs/collection.stub');
    }

    /**
     * Resolve the fully-qualified path to the stub.
     */
    protected function resolveStubPath(string $stub): string
    {
        return file_exists($customPath = $this->laravel->basePath(trim($stub, '/')))
            ? $customPath
            : __DIR__.$stub;
    }

    /**
     * Get the default namespace for the class.
     *
     * @param  string  $rootNamespace
     */
    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Collections';
    }

    /**
     * Interact further with the user if they were prompted for missing arguments.
     */
    protected function afterPromptingForMissingArguments(InputInterface $input, OutputInterface $output): void
    {
        if ($this->isReservedName($this->getNameInput()) || $this->didReceiveOptions($input)) {
            return;
        }

        $model = suggest(
            'What model should use this collection? (Optional)',
            $this->findAvailableModels(),
        );

        if ($model !== '') {
            $input->setOption('model', $model);
        }
    }
}
