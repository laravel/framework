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
     *
     * @return bool|null
     */
    public function handle()
    {
        if (parent::handle() === false) {
            return false;
        }

        if ($this->option('model')) {
            $this->addCollectedByAttributeToModel();
        }
    }

    /**
     * Build the class with the given name.
     *
     * @param  string  $name
     * @return string
     */
    protected function buildClass($name)
    {
        $stub = parent::buildClass($name);

        if (! $this->option('model')) {
            return $stub;
        }

        $modelClass = $this->parseModel($this->option('model'));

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
     *
     * @return void
     */
    protected function addCollectedByAttributeToModel()
    {
        $model = $this->parseModel($this->option('model'));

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

        $contents = preg_replace(
            '/^((?:(?:abstract|final|readonly)\s+)*class\s+'.preg_quote(class_basename($model), '/').'\b)/m',
            '#[CollectedBy('.class_basename($collection).'::class)]'.$eol.'$1',
            $contents,
            1,
            $count,
        );

        if ($count === 0) {
            $this->components->warn("Unable to find the [{$model}] class declaration, add the CollectedBy attribute to it yourself.");

            return;
        }

        $this->files->put($path, $this->addImportsToModel($contents, [
            'Illuminate\Database\Eloquent\Attributes\CollectedBy',
            $collection,
        ], $eol));

        $this->components->info(sprintf('Model [%s] now uses the [%s] collection.', $path, $collection));
    }

    /**
     * Add the given imports to the model if they are missing.
     *
     * @param  string  $contents
     * @param  array<int, string>  $imports
     * @param  string  $eol
     * @return string
     */
    protected function addImportsToModel($contents, array $imports, $eol)
    {
        $imports = array_filter($imports, fn ($import) => ! str_contains($contents, "use {$import};"));

        if ($imports === []) {
            return $contents;
        }

        $uses = implode('', array_map(fn ($import) => "use {$import};".$eol, $imports));

        return preg_match_all('/^use [^;]+;\R/m', $contents, $matches, PREG_OFFSET_CAPTURE) > 0
            ? substr_replace($contents, $uses, end($matches[0])[1] + strlen(end($matches[0])[0]), 0)
            : preg_replace('/^(namespace [^;]+;\R)/m', '$1'.$eol.$uses, $contents, 1);
    }

    /**
     * Get the fully-qualified model class name.
     *
     * @param  string  $model
     * @return string
     *
     * @throws \InvalidArgumentException
     */
    protected function parseModel($model)
    {
        if (preg_match('/[^A-Za-z0-9_\/\\\\]/', $model)) {
            throw new InvalidArgumentException('Model name contains invalid characters.');
        }

        return $this->qualifyModel($model);
    }

    /**
     * Get the stub file for the generator.
     *
     * @return string
     */
    protected function getStub()
    {
        return $this->option('model')
            ? $this->resolveStubPath('/stubs/collection.model.stub')
            : $this->resolveStubPath('/stubs/collection.stub');
    }

    /**
     * Resolve the fully-qualified path to the stub.
     *
     * @param  string  $stub
     * @return string
     */
    protected function resolveStubPath($stub)
    {
        return file_exists($customPath = $this->laravel->basePath(trim($stub, '/')))
            ? $customPath
            : __DIR__.$stub;
    }

    /**
     * Get the default namespace for the class.
     *
     * @param  string  $rootNamespace
     * @return string
     */
    protected function getDefaultNamespace($rootNamespace)
    {
        return $rootNamespace.'\Collections';
    }

    /**
     * Interact further with the user if they were prompted for missing arguments.
     *
     * @return void
     */
    protected function afterPromptingForMissingArguments(InputInterface $input, OutputInterface $output)
    {
        if ($this->isReservedName($this->getNameInput()) || $this->didReceiveOptions($input)) {
            return;
        }

        $model = suggest(
            'What model should use this collection? (Optional)',
            $this->findAvailableModels(),
        );

        if ($model) {
            $input->setOption('model', $model);
        }
    }
}
