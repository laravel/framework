<?php

namespace Illuminate\Tests\Support;

use Illuminate\Support\Benchmark;
use PHPUnit\Framework\TestCase;

final class SupportBenchmarkTest extends TestCase
{
    public function testMeasure(): void
    {
        $this->assertIsNumeric(Benchmark::measure(fn (): int => 1 + 1));

        $this->assertIsArray(Benchmark::measure([
            'first' => fn (): int => 1 + 1,
            'second' => fn (): int => 2 + 2,
        ], 3));
    }

    public function testValue(): void
    {
        $this->assertIsArray(Benchmark::value(fn (): int => 1 + 1));
    }

    public function testMacroable(): void
    {
        $macroName = __FUNCTION__;

        $this->assertFalse(Benchmark::hasMacro($macroName));

        // Register a macro to test
        Benchmark::macro($macroName, fn (): bool => true);

        $this->assertTrue(Benchmark::hasMacro($macroName));
        $this->assertTrue(Benchmark::$macroName());
    }
}
