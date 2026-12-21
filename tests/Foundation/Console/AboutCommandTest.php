<?php

namespace Illuminate\Tests\Foundation\Console;

use Illuminate\Foundation\Console\AboutCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AboutCommandTest extends TestCase
{
    /**
     * @param  \Closure(bool):mixed  $format
     * @param  mixed  $expected
     */
    #[DataProvider('cliDataProvider')]
    public function testItCanFormatForCliInterface($format, string $expected): void
    {
        $this->assertSame($expected, value($format, false));
    }

    public static function cliDataProvider(): \Iterator
    {
        yield [AboutCommand::format(true, console: fn ($value): string => $value === true ? 'YES' : 'NO'), 'YES'];
        yield [AboutCommand::format(false, console: fn ($value): string => $value === true ? 'YES' : 'NO'), 'NO'];
    }

    /**
     * @param  \Closure(bool):mixed  $format
     * @param  mixed  $expected
     */
    #[DataProvider('jsonDataProvider')]
    public function testItCanFormatForJsonInterface($format, string $expected): void
    {
        $this->assertSame($expected, value($format, true));
    }

    public static function jsonDataProvider(): \Iterator
    {
        yield [AboutCommand::format(true, json: fn ($value): string => $value === true ? 'YES' : 'NO'), 'YES'];
        yield [AboutCommand::format(false, json: fn ($value): string => $value === true ? 'YES' : 'NO'), 'NO'];
    }
}
