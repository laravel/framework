<?php

namespace Illuminate\Foundation\Console;

use Illuminate\Console\Command;
use Illuminate\Foundation\PackageManifest;
use ReflectionClass;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'preload:cache')]
class PreloadCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'preload:cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an OPcache preload file for the vendor classes loaded while booting the application';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        $this->laravel->make('files')->replace(
            $path = $this->laravel->getCachedPreloadPath(),
            '<?php foreach ('.var_export($this->getFiles(), true).' as $file) { opcache_compile_file($file); }'.PHP_EOL
        );

        $this->components->info('Preload file cached successfully.');

        $this->line("  Set <options=bold>opcache.preload={$path}</> in php.ini and reload PHP-FPM after every deployment.");
        $this->newLine();
    }

    /**
     * Get the files of the vendor classes loaded while booting the application.
     *
     * @return array<int, string>
     */
    protected function getFiles()
    {
        $vendorPath = $this->laravel->make(PackageManifest::class)->vendorPath;

        $vendorPath = (realpath($vendorPath) ?: $vendorPath).DIRECTORY_SEPARATOR;

        $files = [];

        foreach ([...get_declared_classes(), ...get_declared_interfaces(), ...get_declared_traits()] as $class) {
            if (str_contains($class, '\\Console\\')) {
                continue;
            }

            $file = (new ReflectionClass($class))->getFileName();

            if ($file && str_starts_with($file, $vendorPath) && is_file($file)) {
                $files[$file] = true;
            }
        }

        return array_keys($files);
    }
}
