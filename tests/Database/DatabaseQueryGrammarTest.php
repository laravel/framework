<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Query\Grammars\Grammar;
use Illuminate\Support\Collection;
use PDO;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class DatabaseQueryGrammarTest extends TestCase
{
    public function testWrapOnlyPrefixesTheTableSegment(): void
    {
        $grammar = new Grammar(new Connection(null, '', 'prefix_'));

        $this->assertSame('"name"', $grammar->wrap('name'));
        $this->assertSame('"prefix_users"."name"', $grammar->wrap('users.name'));
        $this->assertSame('"prefix_users".*', $grammar->wrap('users.*'));
        $this->assertSame('"prefix_users"."a""b"."name"', $grammar->wrap('users.a"b.name'));
    }

    public function testWrapSegmentsRespectsCustomGrammarWrapping(): void
    {
        $grammar = new class(new Connection(null, '', 'prefix_')) extends Grammar
        {
            protected function wrapValue($value)
            {
                // Collection::implode('.') reads the two empty segments of the dot path.
                return (object) ['' => ['' => '['.$value.']']];
            }
        };

        $this->assertSame('[prefix_users][name]', $grammar->wrap('users.name'));

        $method = (new ReflectionClass($grammar))->getMethod('wrapSegments');

        $this->assertSame('[prefix_users][name]', $method->invoke($grammar, new Collection(['users', 'name'])));
    }

    public function testWhereRawReturnsStringWhenExpressionPassed(): void
    {
        $connection = new Connection(new PDO('sqlite::memory:'));
        $grammar = new Grammar($connection);
        $builder = new Builder($connection, $grammar);
        $reflection = new ReflectionClass($grammar);
        $method = $reflection->getMethod('whereRaw');
        $expressionArray = ['sql' => new Expression('select * from "users"')];

        $rawQuery = $method->invoke($grammar, $builder, $expressionArray);

        $this->assertSame('select * from "users"', $rawQuery);
    }

    public function testWhereRawReturnsStringWhenStringPassed(): void
    {
        $connection = new Connection(new PDO('sqlite::memory:'));
        $grammar = new Grammar($connection);
        $builder = new Builder($connection, $grammar);
        $reflection = new ReflectionClass($grammar);
        $method = $reflection->getMethod('whereRaw');
        $stringArray = ['sql' => 'select * from "users"'];

        $rawQuery = $method->invoke($grammar, $builder, $stringArray);

        $this->assertSame('select * from "users"', $rawQuery);
    }

    public function testCompileOrdersAcceptsExpression(): void
    {
        $connection = new Connection(new PDO('sqlite::memory:'));
        $grammar = new Grammar($connection);
        $builder = new Builder($connection, $grammar);

        $orders = [
            ['sql' => new Expression('length("name") desc')], // mimics orderByRaw(DB::raw(...))
        ];

        $ref = new \ReflectionClass($grammar);
        $method = $ref->getMethod('compileOrders'); // protected
        $sql = $method->invoke($grammar, $builder, $orders);

        $this->assertSame('order by length("name") desc', strtolower($sql));
    }

    public function testCompileOrdersAcceptsExpressionWithPlaceholders(): void
    {
        $connection = new Connection(new PDO('sqlite::memory:'));
        $grammar = new Grammar($connection);
        $builder = new Builder($connection, $grammar);

        $orders = [
            ['sql' => new Expression('field(status, ?, ?) asc')],
        ];

        $ref = new \ReflectionClass($grammar);
        $method = $ref->getMethod('compileOrders');
        $sql = $method->invoke($grammar, $builder, $orders);

        $this->assertSame('order by field(status, ?, ?) asc', strtolower($sql));
    }
}
