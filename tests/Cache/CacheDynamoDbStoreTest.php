<?php

namespace Illuminate\Tests\Cache;

use Aws\DynamoDb\DynamoDbClient;
use Illuminate\Cache\DynamoDbStore;
use PHPUnit\Framework\TestCase;

use function count;

final class CacheDynamoDbStoreTest extends TestCase
{
    public function testTouchMethodCorrectlyCallsDynamoDb(): void
    {
        $table = 'table';
        $key = 'key';
        $ttl = 60;

        $this->assertTrue((new DynamoDbStore($dynamo = new TestDynamo, $table))->touch($key, $ttl));

        $this->assertTrue(
            isset($dynamo->args['UpdateExpression'], $dynamo->args['TableName'], $dynamo->args['Key']['key']['S'])
                && $dynamo->args['TableName'] === $table
                && $dynamo->args['Key']['key']['S'] === $key
                && str_contains($dynamo->args['UpdateExpression'], 'SET')
        );

        $this->assertSame(
            $ttl, $dynamo->args['ExpressionAttributeValues'][':expiry']['N']
            - $dynamo->args['ExpressionAttributeValues'][':now']['N']
        );
    }

    public function testManyMethodPreservesNumericKeys(): void
    {
        $dynamo = new TestDynamo;
        $dynamo->batchGetItemResponse = ['Responses' => ['table' => [
            ['key' => ['S' => '10'], 'value' => ['S' => serialize('Taylor')]],
        ]]];

        $this->assertSame(
            [10 => 'Taylor', 20 => null],
            (new DynamoDbStore($dynamo, 'table'))->many([10, 20])
        );
    }

    public function testManyMethodRetrievesKeysInChunks(): void
    {
        $dynamo = new TestDynamo;
        $dynamo->items = ['prefix:key-1' => 'first', 'prefix:key-100' => 'hundredth', 'prefix:key-201' => 'last'];

        $keys = array_map(fn (int $i): string => 'key-'.$i, range(1, 201));

        $values = (new DynamoDbStore($dynamo, 'table', prefix: 'prefix:'))->many($keys);

        $this->assertSame([100, 100, 1], $dynamo->batchSizes);
        $this->assertSame($keys, array_keys($values));
        $this->assertSame(
            ['key-1' => 'first', 'key-100' => 'hundredth', 'key-201' => 'last'],
            array_filter($values)
        );
    }

    public function testPutManyMethodStoresValuesInChunks(): void
    {
        $dynamo = new TestDynamo;

        $values = [];

        foreach (range(1, 51) as $i) {
            $values[$i] = 'value-'.$i;
        }

        $this->assertTrue((new DynamoDbStore($dynamo, 'table'))->putMany($values, 60));

        $this->assertSame([25, 25, 1], $dynamo->batchSizes);
        $this->assertSame($values, $dynamo->items);
    }
}

class TestDynamo extends DynamoDbClient
{
    public array $args;

    public array $batchGetItemResponse = [];

    public array $batchSizes = [];

    public array $items = [];

    public function __construct()
    {
    }

    public function updateItem(array $args): bool
    {
        $this->args = $args;

        return true;
    }

    public function batchGetItem(array $args): array
    {
        $this->args = $args;

        if ($this->batchGetItemResponse !== []) {
            return $this->batchGetItemResponse;
        }

        $keys = array_column(array_column($args['RequestItems']['table']['Keys'], 'key'), 'S');

        $this->batchSizes[] = count($keys);

        $found = array_filter($keys, fn (string $key): bool => isset($this->items[$key]));

        return ['Responses' => ['table' => array_values(array_map(fn (string $key): array => [
            'key' => ['S' => $key],
            'value' => ['S' => serialize($this->items[$key])],
        ], $found))]];
    }

    public function batchWriteItem(array $args): array
    {
        $this->args = $args;

        $this->batchSizes[] = count($args['RequestItems']['table']);

        foreach ($args['RequestItems']['table'] as $request) {
            $item = $request['PutRequest']['Item'];

            $this->items[$item['key']['S']] = unserialize($item['value']['S']);
        }

        return [];
    }
}
