<?php

namespace Illuminate\Tests\Foundation\Console;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Console\ApiInstallCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

class ApiInstallCommandTest extends TestCase
{
    protected $basePath;

    protected function setUp(): void
    {
        $this->basePath = sys_get_temp_dir().'/laravel-api-install-'.uniqid();

        $files = new Filesystem;
        $files->ensureDirectoryExists($this->basePath.'/bootstrap');
        $files->ensureDirectoryExists($this->basePath.'/routes');
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->basePath);

        Application::setInstance(null);
    }

    #[DataProvider('bootstrapApiEntries')]
    public function test_force_republishes_api_routes_without_registering_them_twice($apiEntry)
    {
        $bootstrap = $this->basePath.'/bootstrap/app.php';
        $routes = $this->basePath.'/routes/api.php';
        $webEntry = "        web: __DIR__.'/../routes/web.php',\n";
        $apiRegistration = "        api: __DIR__.'/../routes/api.php',\n";
        $expectedBootstrap = "<?php\n\nreturn Illuminate\\Foundation\\Application::configure()\n"
            ."    ->withRouting(\n".$webEntry.$apiRegistration."    )->create();\n";

        file_put_contents($bootstrap, str_replace($apiRegistration, $apiEntry, $expectedBootstrap));

        $command = new ApiInstallCommandTestStub;
        $command->setLaravel(new Application($this->basePath));
        $tester = new CommandTester($command);

        $this->assertSame(0, $tester->execute(['--without-migration-prompt' => true]));
        $installedBootstrap = file_get_contents($bootstrap);
        $this->assertSame($expectedBootstrap, str_replace("\r\n", "\n", $installedBootstrap));
        $publishedRoutes = file_get_contents($routes);

        file_put_contents($routes, "<?php\n\n// Changed routes.\n");

        $this->assertSame(0, $tester->execute([
            '--force' => true,
            '--without-migration-prompt' => true,
        ]));
        $this->assertStringEqualsFile($routes, $publishedRoutes);
        $this->assertStringEqualsFile($bootstrap, $installedBootstrap);
    }

    public static function bootstrapApiEntries()
    {
        return [
            'without an API entry' => [''],
            'with a commented API entry' => ["        // api: __DIR__.'/../routes/api.php',\n"],
        ];
    }
}

class ApiInstallCommandTestStub extends ApiInstallCommand
{
    protected function installSanctum()
    {
        //
    }
}
