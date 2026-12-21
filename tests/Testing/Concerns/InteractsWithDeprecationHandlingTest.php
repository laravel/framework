<?php

namespace Illuminate\Tests\Testing\Concerns;

use ErrorException;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Foundation\Testing\Concerns\InteractsWithDeprecationHandling;
use PHPUnit\Framework\TestCase;

final class InteractsWithDeprecationHandlingTest extends TestCase
{
    use InteractsWithDeprecationHandling;

    private bool $deprecationsFound = false;

    protected function setUp(): void
    {
        set_error_handler(function (): void {
            $this->deprecationsFound = true;
        });
    }

    protected function tearDown(): void
    {
        $this->deprecationsFound = false;

        HandleExceptions::flushHandlersState($this);
    }

    public function testWithDeprecationHandling(): void
    {
        $this->withDeprecationHandling();

        trigger_error('Something is deprecated', E_USER_DEPRECATED);

        $this->assertTrue($this->deprecationsFound);
    }

    public function testWithoutDeprecationHandling(): void
    {
        $this->withoutDeprecationHandling();

        $this->expectExceptionObject(new ErrorException('Something is deprecated'));

        trigger_error('Something is deprecated', E_USER_DEPRECATED);
    }
}
