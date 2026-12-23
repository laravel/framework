<?php

namespace Illuminate\Tests\Foundation\Console;

use Illuminate\Foundation\Console\ServeCommand;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ServeCommandLogParserTest extends TestCase
{
    public function testExtractRequestPortWithValidLogLine(): void
    {
        $line = '[Mon Nov 19 10:30:45 2024] :8080 Info';

        $this->assertEquals(8080, ServeCommand::getRequestPortFromLine($line));
    }

    public function testExtractRequestPortWithValidLogLineAndExtraData(): void
    {
        $line = '[Mon Nov 19 10:30:45 2024] :3000 [Client Connected]';

        $this->assertEquals(3000, ServeCommand::getRequestPortFromLine($line));
    }

    public function testExtractRequestPortWithValidLogLineWithoutDate(): void
    {
        $line = ':5000 [Server Started]';

        $this->assertEquals(5000, ServeCommand::getRequestPortFromLine($line));
    }

    public function testExtractRequestPortWithMissingPort(): void
    {
        $line = '[Mon Nov 19 10:30:45 2024] Info';

        $this->expectExceptionObject(new InvalidArgumentException('Failed to extract the request port. Ensure the log line contains a valid port: [Mon Nov 19 10:30:45 2024] Info'));

        ServeCommand::getRequestPortFromLine($line);
    }

    public function testExtractRequestPortWithInvalidPortFormat(): void
    {
        $line = '[Mon Nov 19 10:30:45 2024] :abcd Info';

        $this->expectExceptionObject(new InvalidArgumentException('Failed to extract the request port. Ensure the log line contains a valid port: [Mon Nov 19 10:30:45 2024] :abcd Info'));

        ServeCommand::getRequestPortFromLine($line);
    }

    public function testExtractRequestPortWithEmptyLogLine(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Failed to extract the request port. Ensure the log line contains a valid port: '));

        ServeCommand::getRequestPortFromLine('');
    }

    public function testExtractRequestPortWithWhitespaceOnlyLine(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Failed to extract the request port. Ensure the log line contains a valid port: '));

        ServeCommand::getRequestPortFromLine('   ');
    }

    public function testExtractRequestPortWithRandomString(): void
    {
        $line = 'Random log entry without port';

        $this->expectExceptionObject(new InvalidArgumentException('Failed to extract the request port. Ensure the log line contains a valid port: Random log entry without port'));

        ServeCommand::getRequestPortFromLine($line);
    }
}
