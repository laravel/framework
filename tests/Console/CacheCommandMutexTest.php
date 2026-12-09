<?php

namespace Illuminate\Tests\Console;

use Illuminate\Cache\ArrayStore;
use Illuminate\Console\CacheCommandMutex;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\Repository;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use JMac\Testing\Matching\Argument;
use PHPUnit\Framework\TestCase;

class CacheCommandMutexTest extends TestCase
{
    use VerifiesDoubles;

    /**
     * @var \Illuminate\Console\CacheCommandMutex
     */
    protected $mutex;

    /**
     * @var \Illuminate\Console\Command
     */
    protected $command;

    /**
     * @var \Illuminate\Contracts\Cache\Factory
     */
    protected $cacheFactory;

    /**
     * @var \Illuminate\Contracts\Cache\Repository
     */
    protected $cacheRepository;

    protected function setUp(): void
    {
        $this->cacheFactory = Double::for(Factory::class);
        $this->cacheRepository = Double::for(Repository::class);
        $this->mutex = new CacheCommandMutex($this->cacheFactory);
        $this->command = new class extends Command
        {
            protected $name = 'command-name';
        };
    }

    public function testCanCreateMutex(): void
    {
        $this->mockUsingCacheStore();
        $this->cacheRepository->expects('add')->returns(true);
        $actual = $this->mutex->create($this->command);

        $this->assertTrue($actual);
    }

    public function testCannotCreateMutexIfAlreadyExist(): void
    {
        $this->mockUsingCacheStore();
        $this->cacheRepository->expects('add')->returns(false);
        $actual = $this->mutex->create($this->command);

        $this->assertFalse($actual);
    }

    public function testCanCreateMutexWithCustomConnection(): void
    {
        $this->cacheFactory->expects('store')->with('test')->returns($this->cacheRepository);
        $this->cacheRepository->expects('getStore')->returns(null);
        $this->cacheRepository->expects('add')->returns(false);
        $this->mutex->useStore('test');

        $actual = $this->mutex->create($this->command);

        $this->assertFalse($actual);
    }

    public function testCanCreateMutexWithLockProvider(): void
    {
        $this->cacheFactory->expects('store')->returns($this->cacheRepository);
        $this->cacheRepository->expects('getStore')->times(2)->returns(new ArrayStore);

        $actual = $this->mutex->create($this->command);

        $this->assertTrue($actual);
    }

    public function testCannotCreateMutexIfAlreadyExistWithLockProvider(): void
    {
        $store = new ArrayStore;
        $this->cacheFactory->expects('store')->times(2)->returns($this->cacheRepository);
        $this->cacheRepository->expects('getStore')->times(4)->returns($store);

        $this->mutex->create($this->command);
        $actual = $this->mutex->create($this->command);

        $this->assertFalse($actual);
    }

    public function testCanCreateMutexWithCustomConnectionWithLockProvider(): void
    {
        $this->cacheFactory->expects('store')->with('test')->returns($this->cacheRepository);
        $this->cacheRepository->expects('getStore')->times(2)->returns(new ArrayStore);
        $this->mutex->useStore('test');

        $actual = $this->mutex->create($this->command);

        $this->assertTrue($actual);
    }

    private function mockUsingCacheStore(): void
    {
        $this->cacheFactory->expects('store')->returns($this->cacheRepository);
        $this->cacheRepository->expects('getStore')->returns(null);
    }

    public function testCommandMutexNameWithoutIsolatedMutexNameMethod(): void
    {
        $this->mockUsingCacheStore();

        $this->cacheRepository->expects('add')
            ->with('framework'.DIRECTORY_SEPARATOR.'command-command-name', Argument::remaining())
            ->returns(true);

        $this->mutex->create($this->command);
    }

    public function testCommandMutexNameWithIsolatedMutexNameMethod(): void
    {
        $command = new class extends Command
        {
            protected $name = 'command-name';

            public function isolatableId()
            {
                return 'isolated';
            }
        };

        $this->mockUsingCacheStore();

        $this->cacheRepository->expects('add')
            ->with('framework'.DIRECTORY_SEPARATOR.'command-command-name-isolated', Argument::remaining())
            ->returns(true);

        $this->mutex->create($command);
    }
}
