<?php

namespace Illuminate\Tests\Testing\Concerns;

use Exception;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\Concerns\TestDatabases;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class TestDatabasesTest extends TestCase
{
    use VerifiesDoubles;

    protected function setUp(): void
    {
        Container::setInstance($container = new Container);

        DB::clearResolvedInstance();
        DB::setFacadeApplication(null);

        $container->singleton('config', function () {
            $config = Double::for(Config::class);
            $config->expects('get')->with('database.default', null)->returns('mysql');

            return $config;
        });

        $_SERVER['LARAVEL_PARALLEL_TESTING'] = 1;
    }

    public function testSwitchToDatabaseWithoutUrl()
    {
        DB::expects('purge');

        config()->expects('get')->with('database.connections.mysql.url', null)->returns(false);

        config()->expects('set')
            ->with('database.connections.mysql.database', 'my_database_test_1');

        $this->switchToDatabase('my_database_test_1');
    }

    #[DataProvider('databaseUrls')]
    public function testSwitchToDatabaseWithUrl(string $testDatabase, string $url, string $testUrl)
    {
        DB::expects('purge');

        config()->expects('get')->with('database.connections.mysql.url', null)->returns($url);

        config()->expects('set')
            ->with('database.connections.mysql.url', $testUrl);

        $this->switchToDatabase($testDatabase);
    }

    public function testEnsureTestDatabaseExistsChecksTheDatabaseOnce()
    {
        $instance = new TestDatabasesTestDatabases('existing_database_test_1');

        $this->assertSame(['existing_database_test_1', false], $instance->ensureTestDatabaseExists('existing_database'));
        $this->assertSame(['existing_database_test_1', false], $instance->ensureTestDatabaseExists('existing_database'));
        $this->assertSame(['existing_database_test_1'], $instance->usedDatabases);
    }

    public function testEnsureTestDatabaseExistsChecksTheDatabaseOnceAfterCreatingIt()
    {
        $instance = new TestDatabasesTestDatabases('missing_database_test_1', exists: false);

        $this->assertSame(['missing_database_test_1', true], $instance->ensureTestDatabaseExists('missing_database'));
        $this->assertSame(['missing_database_test_1', false], $instance->ensureTestDatabaseExists('missing_database'));
        $this->assertSame(['missing_database_test_1', 'missing_database'], $instance->usedDatabases);
    }

    public function switchToDatabase($database)
    {
        $instance = new class
        {
            use TestDatabases;
        };

        $method = new ReflectionMethod($instance, 'switchToDatabase');
        $method->invoke($instance, $database);
    }

    public static function databaseUrls()
    {
        return [
            [
                'my_database_test_1',
                'mysql://root:@127.0.0.1/my_database?charset=utf8mb4',
                'mysql://root:@127.0.0.1/my_database_test_1?charset=utf8mb4',
            ],
            [
                'my_database_test_1',
                'mysql://my-user:@localhost/my_database',
                'mysql://my-user:@localhost/my_database_test_1',
            ],
            [
                'my-database_test_1',
                'postgresql://my_database_user:@127.0.0.1/my-database?charset=utf8',
                'postgresql://my_database_user:@127.0.0.1/my-database_test_1?charset=utf8',
            ],
        ];
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
        DB::clearResolvedInstance();
        DB::setFacadeApplication(null);

        unset($_SERVER['LARAVEL_PARALLEL_TESTING']);
    }
}

class TestDatabasesTestDatabases
{
    use TestDatabases {
        ensureTestDatabaseExists as public;
    }

    public array $usedDatabases = [];

    public function __construct(protected string $testDatabaseName, protected bool $exists = true)
    {
    }

    protected function testDatabase($database): string
    {
        return $this->testDatabaseName;
    }

    protected function usingDatabase($database, $callable)
    {
        $this->usedDatabases[] = $database;

        if ($database === $this->testDatabaseName && ! $this->exists) {
            throw new QueryException('testing', 'select 1', [], new Exception);
        }
    }
}
