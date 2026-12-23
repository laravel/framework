<?php

namespace Illuminate\Tests\JsonSchema;

use Illuminate\JsonSchema\Types\StringType;
use PHPUnit\Framework\TestCase;

final class StringTypeTest extends TestCase
{
    public function test_it_sets_min_length(): void
    {
        $type = (new StringType)->min(5);

        $this->assertEquals([
            'type' => 'string',
            'minLength' => 5,
        ], $type->toArray());
    }

    public function test_it_sets_max_length(): void
    {
        $type = (new StringType)->description('User handle')->max(10);

        $this->assertEquals([
            'type' => 'string',
            'description' => 'User handle',
            'maxLength' => 10,
        ], $type->toArray());
    }

    public function test_it_sets_pattern(): void
    {
        $type = (new StringType)->default('foo')->pattern('^foo.*$');

        $this->assertEquals([
            'type' => 'string',
            'default' => 'foo',
            'pattern' => '^foo.*$',
        ], $type->toArray());
    }

    public function test_it_sets_format(): void
    {
        $type = (new StringType)->default('foo')->format('date');

        $this->assertEquals([
            'type' => 'string',
            'default' => 'foo',
            'format' => 'date',
        ], $type->toArray());
    }

    public function test_it_sets_enum(): void
    {
        $type = (new StringType)->enum(['draft', 'published']);

        $this->assertEquals([
            'type' => 'string',
            'enum' => ['draft', 'published'],
        ], $type->toArray());
    }
}
