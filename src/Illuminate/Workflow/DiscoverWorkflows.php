<?php

namespace Illuminate\Workflow;

use Illuminate\Container\Container;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionException;
use SplFileInfo;
use Symfony\Component\Finder\Finder;

class DiscoverWorkflows
{
    /**
     * The callback to be used to guess class names.
     *
     * @var (callable(SplFileInfo, string): class-string)|null
     */
    public static $guessClassNamesUsingCallback;

    /**
     * Get all of the workflow classes within the given paths.
     *
     * @param  array<int, string>|string  $paths
     * @return array<int, class-string<\Illuminate\Workflow\Workflow>>
     */
    public static function within($paths, string $basePath): array
    {
        $paths = array_filter(Arr::wrap($paths), is_dir(...));

        if ($paths === []) {
            return [];
        }

        $workflows = [];

        foreach (Finder::create()->files()->name('*.php')->in($paths) as $file) {
            try {
                $class = new ReflectionClass(static::classFromFile($file, $basePath));
            } catch (ReflectionException) {
                continue;
            }

            if ($class->isInstantiable() && $class->isSubclassOf(Workflow::class)) {
                $workflows[] = $class->getName();
            }
        }

        return $workflows;
    }

    /**
     * Extract the class name from the given file path.
     *
     * @return class-string
     */
    protected static function classFromFile(SplFileInfo $file, string $basePath): string
    {
        if (static::$guessClassNamesUsingCallback) {
            return call_user_func(static::$guessClassNamesUsingCallback, $file, $basePath);
        }

        $app = Container::getInstance();

        $class = trim(Str::replaceFirst($basePath, '', $file->getRealPath()), DIRECTORY_SEPARATOR);

        return ucfirst(Str::camel(str_replace(
            [DIRECTORY_SEPARATOR, ucfirst(basename($app->path())).'\\'],
            ['\\', $app->getNamespace()],
            ucfirst(Str::replaceLast('.php', '', $class))
        )));
    }

    /**
     * Specify a callback to be used to guess class names.
     *
     * @param  callable(SplFileInfo, string): class-string  $callback
     */
    public static function guessClassNamesUsing(callable $callback): void
    {
        static::$guessClassNamesUsingCallback = $callback;
    }
}
