<?php

namespace Illuminate\Tests\Validation;

use Illuminate\Validation\ValidationData;
use PHPUnit\Framework\TestCase;

class ValidationDataTest extends TestCase
{
    public function test_wildcard_parent_values_are_gathered_once_in_input_order()
    {
        $data = ['items' => [
            5 => ['name' => 'first', 'details' => ['price' => 10, 'stock' => 2]],
            'sku' => ['name' => 'second', 'details' => ['price' => 20]],
            1 => [],
        ]];

        $gathered = ValidationData::initializeAndGatherData('items.*', $data);

        $this->assertSame($data['items'][5], $gathered['items.5']);
        $this->assertSame($data['items']['sku'], $gathered['items.sku']);
        $this->assertSame([], $gathered['items.1']);
        $this->assertSame(['items.5', 'items.sku'], array_values(array_filter(
            array_keys($gathered), fn ($key) => in_array($key, ['items.5', 'items.sku'])
        )));
    }

    public function test_root_wildcards_preserve_nested_values_in_input_order()
    {
        $data = [2 => ['name' => 'first', 'price' => 1], 0 => ['name' => 'second']];

        $gathered = ValidationData::initializeAndGatherData('*', $data);

        $this->assertSame($data[2], $gathered[0]);
        $this->assertSame($data[0], $gathered[1]);
    }
}
