<?php

namespace Illuminate\Tests\Database;

use Exception;
use Illuminate\Database\LostConnectionDetector;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;

final class DatabaseConnectionLostTest extends TestCase
{
    #[DataProvider('shouldBeLostProvider')]
    public function test_lost_connection_detector_matches_exception_message(string $message): void
    {
        $detector = new LostConnectionDetector;
        $this->assertTrue($detector->causedByLostConnection(new PDOException($message)));
    }

    public static function shouldBeLostProvider(): array
    {
        return [
            ['SQLSTATE[HY000]: General error: 7 SSL SYSCALL error: EOF detected'],
            ["SQLSTATE[HY000]: General error: 7 FATAL: server conn crashed?\nSSL SYSCALL error: EOF detected"],
            ["SQLSTATE[HY000]: General error: 7 FATAL: client_idle_timeout\nSSL SYSCALL error: EOF detected"],
            ['SQLSTATE[HY000] [2002] php_network_getaddresses: getaddrinfo failed: Try again'],
            ["SQLSTATE[08006] [7] connection to server at \"example.database.com\" (10.0.1.7), port 5432 failed: Connection refused\nIs the server running on that host and accepting TCP/IP connections? (Connection: pgsql, Host: example.database.com, Port: 5432, Database: forge, SQL: select * from \"cache\" where \"key\" in (illuminate:queue:restart))"],
            ['SQLSTATE[HY000]: General error: 2006 MySQL server has gone away'],
            ['SQLSTATE[08S01]: [Microsoft][ODBC Driver 17 for SQL Server]TCP Provider: Error code 0x68'],
            ['SQLSTATE[08S02]: [Microsoft][ODBC Driver 13 for SQL Server]SMux Provider: Physical connection is not usable [xFFFFFFFF]'],
            ['SQLSTATE[HY000]: General error: 1105 unknown: target: example.-.primary: vttablet: rpc error: code = Canceled desc = QueryList.TerminateAll(), elapsed time: 33.391648184s, killing connection ID 12345'],
            ['SQLSTATE[HY000]: General error: 2014 Cannot execute queries while other unbuffered queries are active.  Consider using PDOStatement::fetchAll().'],
        ];
    }

    public function test_lost_connection_detector_does_not_match_unrelated_eof_message(): void
    {
        $detector = new LostConnectionDetector;

        $this->assertFalse($detector->causedByLostConnection(new Exception('Unexpected EOF while parsing application data')));
    }

    public function test_lost_connection_detector_can_detect_using_callback(): void
    {
        $detector = new LostConnectionDetector;

        $this->assertFalse($detector->causedByLostConnection(new PDOException('Proxy hiccup')));

        LostConnectionDetector::detectUsing(fn (Throwable $e): bool => str_contains($e->getMessage(), 'Proxy hiccup'));

        $this->assertTrue($detector->causedByLostConnection(new PDOException('SQLSTATE[HY000]: Proxy hiccup')));
        $this->assertTrue($detector->causedByLostConnection(new PDOException('SQLSTATE[HY000]: General error: 2006 MySQL server has gone away')));
        $this->assertFalse($detector->causedByLostConnection(new PDOException('Syntax error')));

        LostConnectionDetector::detectUsing(null);

        $this->assertFalse($detector->causedByLostConnection(new PDOException('Proxy hiccup')));
    }
}
