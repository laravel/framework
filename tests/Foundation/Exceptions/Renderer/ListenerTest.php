<?php

namespace Illuminate\Tests\Foundation\Exceptions\Renderer;

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Exceptions\Renderer\Listener;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;

class ListenerTest extends TestCase
{
    use VerifiesDoubles;

    protected function getRealConnection(): Connection
    {
        $capsule = new Manager;
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:'], 'testing');

        return $capsule->getConnection('testing');
    }

    public function test_queries_returns_expected_shape_after_query_executed(): void
    {
        $connection = $this->getRealConnection();

        $event = new QueryExecuted('select * from users where id = ?', ['foo'], 5.2, $connection);

        $listener = new Listener();

        $listener->onQueryExecuted($event);

        $queries = $listener->queries();

        $this->assertIsArray($queries);
        $this->assertCount(1, $queries);

        $query = $queries[0];

        $this->assertArrayHasKey('connectionName', $query);
        $this->assertArrayHasKey('time', $query);
        $this->assertArrayHasKey('sql', $query);
        $this->assertArrayHasKey('bindings', $query);

        $this->assertSame('testing', $query['connectionName']);
        $this->assertSame(5.2, $query['time']);
        $this->assertSame('select * from users where id = ?', $query['sql']);
        $this->assertEquals(['foo'], $query['bindings']);
    }

    public function test_listener_caps_at_100_queries(): void
    {
        $listener = new Listener();

        $connection = Double::for(Connection::class);
        $connection->expects('getName')->times(150)->returns('testing');
        $connection->expects('prepareBindings')->times(100)->resolves(fn ($b) => $b);

        for ($i = 0; $i < 150; $i++) {
            $listener->onQueryExecuted(
                new QueryExecuted("select {$i}", [], 1.0, $connection)
            );
        }

        $this->assertCount(100, $listener->queries());
        $this->assertSame('select 0', $listener->queries()[0]['sql']);
        $this->assertSame('select 99', $listener->queries()[99]['sql']);
    }

    public function test_large_sql_is_truncated(): void
    {
        $listener = new Listener();

        $connection = $this->getRealConnection();

        $largeSql = str_repeat('x', 5000);
        $listener->onQueryExecuted(
            new QueryExecuted($largeSql, [], 1.0, $connection)
        );

        $this->assertLessThanOrEqual(2000, strlen($listener->queries()[0]['sql']));
    }

    public function test_bindings_match_placeholder_count_in_truncated_sql(): void
    {
        $listener = new Listener();

        $connection = $this->getRealConnection();

        // Build SQL with 500 placeholders — when truncated to 2000 bytes,
        // only some ? will remain, and bindings should match that count.
        $placeholders = implode(', ', array_fill(0, 500, '?'));
        $sql = "INSERT INTO t (a) VALUES ({$placeholders})";
        $bindings = array_fill(0, 500, 'value');

        $listener->onQueryExecuted(
            new QueryExecuted($sql, $bindings, 1.0, $connection)
        );

        $storedQuery = $listener->queries()[0];
        $storedPlaceholders = substr_count($storedQuery['sql'], '?');

        $this->assertCount($storedPlaceholders, $storedQuery['bindings']);
    }

    public function test_excess_bindings_are_trimmed_to_match_placeholders(): void
    {
        $listener = new Listener();

        $connection = $this->getRealConnection();

        // 1 placeholder but 1000 bindings — only 1 binding should be kept
        $listener->onQueryExecuted(
            new QueryExecuted('select ?', array_fill(0, 1000, 'v'), 1.0, $connection)
        );

        $this->assertCount(1, $listener->queries()[0]['bindings']);
    }

    public function test_short_sql_and_bindings_are_not_modified(): void
    {
        $listener = new Listener();

        $connection = $this->getRealConnection();

        $sql = 'select * from users where name = ?';
        $listener->onQueryExecuted(
            new QueryExecuted($sql, ['John'], 1.0, $connection)
        );

        $this->assertEquals($sql, $listener->queries()[0]['sql']);
        $this->assertEquals(['John'], $listener->queries()[0]['bindings']);
    }

    public function test_query_with_no_bindings_is_unchanged(): void
    {
        $listener = new Listener();

        $connection = $this->getRealConnection();

        $listener->onQueryExecuted(
            new QueryExecuted('select count(*) from users', [], 1.0, $connection)
        );

        $this->assertSame('select count(*) from users', $listener->queries()[0]['sql']);
        $this->assertEmpty($listener->queries()[0]['bindings']);
    }

    public function test_normal_query_skips_truncation(): void
    {
        $listener = new Listener();

        $connection = $this->getRealConnection();

        $sql = 'select * from users where id = ? and name = ? and email = ?';
        $bindings = [1, 'John', 'john@example.com'];

        $listener->onQueryExecuted(
            new QueryExecuted($sql, $bindings, 1.0, $connection)
        );

        $storedQuery = $listener->queries()[0];

        // Nothing should be modified — SQL is short and bindings match placeholders
        $this->assertEquals($sql, $storedQuery['sql']);
        $this->assertEquals($bindings, $storedQuery['bindings']);
    }
}
