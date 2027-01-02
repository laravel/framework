<?php

namespace Illuminate\Tests\Filesystem;

use Aws\CommandInterface;
use Aws\MockHandler;
use Aws\Result;
use Aws\S3\Exception\S3Exception;
use Illuminate\Container\Container;
use Illuminate\Filesystem\FilesystemManager;
use League\Flysystem\PathTraversalDetected;
use League\Flysystem\UnableToDeleteFile;
use PHPUnit\Framework\TestCase;

final class AwsS3V3AdapterTest extends TestCase
{
    protected array $commands = [];

    public function testMultipleFilesAreDeletedInOneRequest()
    {
        $disk = $this->disk([new Result], ['root' => 'root', 'prefix' => 'prefix']);

        $this->assertTrue($disk->delete(['a.jpg', '/images//b.jpg']));
        $this->assertSame([
            ['DeleteObjects', ['root/prefix/a.jpg', 'root/prefix/images/b.jpg']],
        ], $this->commands);
    }

    public function testFilesAreDeletedInChunksOfOneThousand()
    {
        $disk = $this->disk([new Result, new Result]);

        $this->assertTrue($disk->delete(array_map(fn ($i) => "{$i}.jpg", range(1, 1001))));
        $this->assertCount(2, $this->commands);
        $this->assertCount(1000, $this->commands[0][1]);
        $this->assertSame(['DeleteObjects', ['1001.jpg']], $this->commands[1]);
    }

    public function testSingleFileIsDeletedWithoutABatch()
    {
        $disk = $this->disk([new Result, new Result]);

        $this->assertTrue($disk->delete('a.jpg'));
        $this->assertTrue($disk->delete(['b.jpg']));
        $this->assertSame([['DeleteObject', 'a.jpg'], ['DeleteObject', 'b.jpg']], $this->commands);
    }

    public function testFilesAreDeletedIndividuallyWhenSomeCannotBeDeleted()
    {
        $disk = $this->disk([
            new Result(['Errors' => [['Key' => 'b.jpg', 'Code' => 'AccessDenied', 'Message' => 'Access Denied']]]),
            new Result,
            $this->accessDenied(...),
            new Result,
        ]);

        $this->assertFalse($disk->delete(['a.jpg', 'b.jpg', 'c.jpg']));
        $this->assertSame([
            ['DeleteObjects', ['a.jpg', 'b.jpg', 'c.jpg']],
            ['DeleteObject', 'a.jpg'],
            ['DeleteObject', 'b.jpg'],
            ['DeleteObject', 'c.jpg'],
        ], $this->commands);
    }

    public function testFilesAreDeletedIndividuallyWhenTheServiceDoesNotSupportBatches()
    {
        $disk = $this->disk([$this->accessDenied(...), new Result, new Result]);

        $this->assertTrue($disk->delete(['a.jpg', 'b.jpg']));
        $this->assertCount(3, $this->commands);
    }

    public function testExceptionContainsTheFileThatCannotBeDeleted()
    {
        $disk = $this->disk([$this->accessDenied(...), new Result, $this->accessDenied(...)], ['throw' => true]);

        $this->expectException(UnableToDeleteFile::class);
        $this->expectExceptionMessage('Unable to delete file located at: b.jpg.');

        $disk->delete(['a.jpg', 'b.jpg']);
    }

    public function testPathsOutsideOfTheDiskAreNotDeleted()
    {
        $disk = $this->disk([], ['root' => 'root']);

        try {
            $disk->delete(['../a.jpg', 'b.jpg']);

            $this->fail('The path traversal was not detected.');
        } catch (PathTraversalDetected) {
            $this->assertSame([], $this->commands);
        }
    }

    public function testFilesOnReadOnlyDisksAreNotDeleted()
    {
        $disk = $this->disk([], ['read-only' => true]);

        $this->assertFalse($disk->delete(['a.jpg', 'b.jpg']));
        $this->assertSame([], $this->commands);
    }

    protected function accessDenied(CommandInterface $command)
    {
        return new S3Exception('Access Denied', $command);
    }

    protected function disk(array $results, array $config = [])
    {
        $disk = (new FilesystemManager(new Container))->createS3Driver($config + [
            'region' => 'us-east-1',
            'bucket' => 'bucket',
            'key' => 'key',
            'secret' => 'secret',
            'handler' => new MockHandler($results),
        ]);

        $disk->getClient()->getHandlerList()->appendInit(fn ($handler) => function ($command, $request = null) use ($handler) {
            $this->commands[] = [
                $command->getName(),
                $command['Key'] ?? array_column($command['Delete']['Objects'] ?? [], 'Key'),
            ];

            return $handler($command, $request);
        });

        return $disk;
    }
}
