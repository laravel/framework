<?php

namespace Illuminate\Tests\Integration\Concurrency;

use Exception;
use Illuminate\Concurrency\ProcessDriver;
use Illuminate\Concurrency\SyncDriver;
use Illuminate\Foundation\Application;
use Illuminate\Process\Factory as ProcessFactory;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\Context;
use Orchestra\Testbench\Attributes\UsesVendor;
use Orchestra\Testbench\Attributes\WithEnv;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;

#[RequiresOperatingSystem('Linux|Darwin')]
#[UsesVendor]
#[WithEnv('APP_KEY', 'AckfSECXIvnK5r28GVIWUAxmbBSjTsmF')]
final class ConcurrencyTest extends TestCase
{
    public function testWorkCanBeDistributed(): void
    {
        $this->defineCacheRoutes(<<<PHP
<?php
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\Route;

Route::any('/concurrency', function () {
    return Concurrency::run([
        fn () => 1 + 1,
        fn () => 2 + 2,
    ]);
});
PHP);

        $response = $this->get('concurrency')
            ->assertOk();

        [$first, $second] = $response->original;

        $this->assertEquals(2, $first);
        $this->assertEquals(4, $second);
    }

    public function testRunHandlerProcessErrorCode(): void
    {
        $this->expectException(Exception::class);
        $app = new Application(__DIR__);
        $processDriver = new ProcessDriver($app->make(ProcessFactory::class));
        $processDriver->run([
            fn () => exit(1),
        ]);
    }

    public function testOutputIsMappedToArrayInput(): void
    {
        $input = [
            'first' => fn (): int => 1 + 1,
            'second' => fn (): int => 2 + 2,
        ];

        $processOutput = Concurrency::driver('process')->run($input);

        $this->assertIsArray($processOutput);
        $this->assertArrayHasKey('first', $processOutput);
        $this->assertArrayHasKey('second', $processOutput);

        $syncOutput = Concurrency::driver('sync')->run($input);

        $this->assertIsArray($syncOutput);
        $this->assertArrayHasKey('first', $syncOutput);
        $this->assertArrayHasKey('second', $syncOutput);

        /**
         * As of now, the spatie/fork package is not included by default,
         * as it is practically incompatible with Windows.
         */
        // $forkOutput = Concurrency::driver('fork')->run([
        //     'first' => fn () => 1 + 1,
        //     'second' => fn () => 2 + 2,
        // ]);

        // $this->assertIsArray($forkOutput);
        // $this->assertArrayHasKey('first', $forkOutput);
        // $this->assertArrayHasKey('second', $forkOutput);
        // $this->assertEquals(2, $forkOutput['first']);
        // $this->assertEquals(4, $forkOutput['second']);
    }

    public function testProcessDriverRunMayUseCustomTimeout(): void
    {
        $factory = $this->app->make(ProcessFactory::class);

        $factory->fake(function ($process) use ($factory) {
            $encoded = base64_encode(json_encode([
                'successful' => true,
                'result' => serialize('result'),
            ]));

            $signature = hash_hmac('sha256', $encoded, $process->environment['LARAVEL_CONCURRENCY_HMAC_KEY']);

            return $factory->result("\n@@LARAVEL-CONCURRENCY-V1@@{$encoded}@@{$signature}@@\n");
        });

        $result = (new ProcessDriver($factory))->run([
            fn (): string => 'result',
        ], timeout: 120);

        $this->assertSame(['result'], $result);

        $factory->assertRan(function ($process): bool {
            return $process->timeout === 120;
        });
    }

    public function testDriverCanBeResolvedUsingBackedEnum(): void
    {
        $this->assertInstanceOf(
            SyncDriver::class,
            Concurrency::driver(ConcurrencyDriverEnum::Sync),
        );
    }

    public function testRunHandlerProcessErrorWithDefaultExceptionWithoutParam(): void
    {
        $this->expectExceptionObject(new Exception('This is a different exception'));

        Concurrency::run([
            fn (): never => throw new Exception(
                'This is a different exception',
            ),
        ]);
    }

    public function testRunHandlerProcessErrorWithCustomExceptionWithoutParam(): void
    {
        $this->expectExceptionObject(new ExceptionWithoutParam('Test'));
        Concurrency::run([
            fn (): never => throw new ExceptionWithoutParam('Test'),
        ]);
    }

    public function testRunHandlerProcessErrorWithCustomExceptionWithParam(): void
    {
        $this->expectException(ExceptionWithParam::class);
        $this->expectExceptionMessage('API request to https://api.example.com failed with status 400 Bad Request');
        Concurrency::run([
            fn (): never => throw new ExceptionWithParam(
                'https://api.example.com',
                400,
                'Bad Request',
                'Invalid payload'
            ),
        ]);
    }

    #[DataProvider('falseyExceptionParameters')]
    public function testRunHandlerProcessErrorWithFalseyParam(int|bool|string $value): void
    {
        try {
            Concurrency::run([
                fn (): never => throw new ExceptionWithFalseyParam($value),
            ]);
        } catch (ExceptionWithFalseyParam $e) {
            $this->assertSame($value, $e->value);

            return;
        }

        $this->fail('The expected exception was not thrown.');
    }

    public static function falseyExceptionParameters(): array
    {
        return [
            'zero' => [0],
            'false' => [false],
            'empty string' => [''],
        ];
    }

    public function testContextIsPropagatedToConcurrentProcesses(): void
    {
        Context::add('task', 'concurrency');
        Context::addHidden('token', 'secret');

        [$task, $token] = Concurrency::driver('process')->run([
            fn () => Context::get('task'),
            fn () => Context::getHidden('token'),
        ]);

        $this->assertSame('concurrency', $task);
        $this->assertSame('secret', $token);
    }

    public function testContextIsPropagatedToDeferredConcurrentProcesses(): void
    {
        $this->withoutDefer();

        Context::add('task', 'concurrency');

        $factory = $this->app->make(ProcessFactory::class);
        $factory->fake();

        (new ProcessDriver($factory))->defer([fn (): string => 'result']);

        $factory->assertRan(fn ($process): bool => ($process->environment['__LARAVEL_CONTEXT'] ?? null) === json_encode(Context::dehydrate()));
    }

    public static function getConcurrencyDrivers(): array
    {
        return [
            ['sync'],
            ['process'],
            // spatie/fork package is not included by default
            // ['fork'],
        ];
    }

    #[DataProvider('getConcurrencyDrivers')]
    public function testRunPreservesCallbackOrder(string $driver): void
    {
        [$first, $second, $third] = Concurrency::driver($driver)->run([
            function (): string {
                usleep(200000);

                return 'first';
            },
            function (): string {
                usleep(100000);

                return 'second';
            },
            function (): string {
                usleep(20000);

                return 'third';
            },
        ]);

        $this->assertSame('first', $first);
        $this->assertSame('second', $second);
        $this->assertSame('third', $third);
    }
}

enum ConcurrencyDriverEnum: string
{
    case Sync = 'sync';
}

class ExceptionWithoutParam extends Exception
{
}

class ExceptionWithParam extends Exception
{
    public function __construct(
        public string $uri,
        public int $statusCode,
        public string $reason,
        public string|array $responseBody = '',
    ) {
        parent::__construct("API request to {$uri} failed with status $statusCode $reason");
    }
}

class ExceptionWithFalseyParam extends Exception
{
    public function __construct(public int|bool|string $value)
    {
        parent::__construct('Exception with falsey parameter');
    }
}
