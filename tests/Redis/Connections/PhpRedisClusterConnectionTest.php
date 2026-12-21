<?php

namespace Illuminate\Tests\Redis\Connections;

use Illuminate\Redis\Connections\PhpRedisClusterConnection;
use Illuminate\Tests\Redis\Fixtures\FakeRedisCluster;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PhpRedisClusterConnectionTest extends TestCase
{
    public function testItScansStartingFromTheFirstMaster(): void
    {
        $client = (new FakeRedisCluster([['127.0.0.1', '6379']]))->willScan(['key']);

        $connection = new PhpRedisClusterConnection($client);
        $this->assertEquals([0, ['key']], $connection->scan(0));
        $this->assertSame([[0, ['127.0.0.1', '6379'], '*', 10]], $client->scans);
    }

    public function testItScansUsingOptionNode(): void
    {
        $client = (new FakeRedisCluster([]))->willScan(['key']);

        $connection = new PhpRedisClusterConnection($client);
        $this->assertEquals([0, ['key']], $connection->scan(0, ['node' => 'option-node']));
        $this->assertSame([[0, 'option-node', '*', 10]], $client->scans);
        $this->assertSame(0, $client->mastersRequested);
    }

    public function testItThrowsExceptionWithoutNodes(): void
    {
        $client = new FakeRedisCluster([]);

        $this->expectExceptionObject(new InvalidArgumentException('No master nodes found in the cluster.'));

        try {
            (new PhpRedisClusterConnection($client))->scan(0);
        } finally {
            $this->assertSame([], $client->scans);
        }
    }

    public function testItReturnsFalseWhenCursorIsZeroAndResultIsEmpty(): void
    {
        $client = (new FakeRedisCluster([['127.0.0.1', '6379']]))->willScan(false);

        $connection = new PhpRedisClusterConnection($client);
        $this->assertFalse($connection->scan(0));
        $this->assertSame([[0, ['127.0.0.1', '6379'], '*', 10]], $client->scans);
    }

    public function testItFlushesAllMasterNodes(): void
    {
        $client = new FakeRedisCluster([['127.0.0.1', '6379'], ['127.0.0.2', '6379']]);

        (new PhpRedisClusterConnection($client))->flushdb();

        $this->assertSame([
            ['flushdb', ['127.0.0.1', '6379']],
            ['flushdb', ['127.0.0.2', '6379']],
        ], $client->commands);
    }

    public function testItFlushesAllMasterNodesAsync(): void
    {
        $client = new FakeRedisCluster([['127.0.0.1', '6379'], ['127.0.0.2', '6379']]);

        (new PhpRedisClusterConnection($client))->flushdb('ASYNC');

        $this->assertSame([
            ['rawCommand', ['127.0.0.1', '6379'], 'flushdb', 'async'],
            ['rawCommand', ['127.0.0.2', '6379'], 'flushdb', 'async'],
        ], $client->commands);
    }

    public function testItScansEveryMasterInTurn(): void
    {
        $masters = [['127.0.0.1', '6379'], ['127.0.0.2', '6379'], ['127.0.0.3', '6379']];

        $client = (new FakeRedisCluster($masters))->willScan(['a'])->willScan(['b'])->willScan(['c']);

        $connection = new PhpRedisClusterConnection($client);

        [$cursor, $keys] = $connection->scan(0);
        $this->assertSame(['a'], $keys);

        [$cursor, $keys] = $connection->scan($cursor);
        $this->assertSame(['b'], $keys);

        $this->assertSame([0, ['c']], $connection->scan($cursor));
        $this->assertSame(
            [$masters[0], $masters[1], $masters[2]],
            array_column($client->scans, 1)
        );
    }

    public function testItResumesAMasterFromTheEncodedCursor(): void
    {
        $masters = [['127.0.0.1', '6379']];

        $client = (new FakeRedisCluster($masters))->willScan(['first'], 42)->willScan(['last'], 0);

        $connection = new PhpRedisClusterConnection($client);

        [$cursor, $keys] = $connection->scan(0);

        $this->assertStringStartsWith('laravel:', $cursor);
        $this->assertSame(['first'], $keys);
        $this->assertSame([0, ['last']], $connection->scan($cursor));
        $this->assertSame([0, 42], array_column($client->scans, 0));
    }

    public function testItKeepsScanningWhenAMasterReturnsNoKeys(): void
    {
        $masters = [['127.0.0.1', '6379'], ['127.0.0.2', '6379']];

        $client = (new FakeRedisCluster($masters))->willScan([])->willScan(['key']);

        $connection = new PhpRedisClusterConnection($client);
        $this->assertEquals([0, ['key']], $connection->scan(0));
        $this->assertSame([$masters[0], $masters[1]], array_column($client->scans, 1));
    }

    public function testItPreservesLargeStringCursors(): void
    {
        $master = ['127.0.0.1', '6379'];
        $largeCursor = '18446744073709551615';

        $client = (new FakeRedisCluster([$master]))->willScan(['first'], $largeCursor)->willScan(['last'], '0');

        $connection = new PhpRedisClusterConnection($client);

        [$cursor] = $connection->scan(null);

        $this->assertSame([null, ['last']], $connection->scan($cursor));
        $this->assertSame([null, $largeCursor], array_column($client->scans, 0));
    }

    public function testItKeepsNodeAffinityWhenMastersAreReordered(): void
    {
        $masters = [['127.0.0.1', '6379'], ['127.0.0.2', '6379']];

        $client = (new FakeRedisCluster($masters, array_reverse($masters)))->willScan(['a'])->willScan(['b']);

        $connection = new PhpRedisClusterConnection($client);

        [$cursor] = $connection->scan(0);

        $this->assertSame([0, ['b']], $connection->scan($cursor));
        $this->assertSame([$masters[0], $masters[1]], array_column($client->scans, 1));
        $this->assertSame(2, $client->mastersRequested);
    }

    public function testItContinuesWithAnotherMasterWhenTheCurrentMasterDisappears(): void
    {
        $masters = [['127.0.0.1', '6379'], ['127.0.0.2', '6379']];

        $client = (new FakeRedisCluster($masters, [$masters[1]]))->willScan(['a'], 42)->willScan(['b']);

        $connection = new PhpRedisClusterConnection($client);

        [$cursor] = $connection->scan(0);

        $this->assertSame([0, ['b']], $connection->scan($cursor));
        $this->assertSame([$masters[0], $masters[1]], array_column($client->scans, 1));
    }
}
