<?php

namespace Illuminate\Tests\Filesystem;

use Aws\Exception\CredentialsException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Filesystem\Filesystem as FilesystemContract;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Filesystem\ReadThroughFilesystemAdapter;
use Illuminate\Foundation\Application;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use League\Flysystem\FileAttributes;
use League\Flysystem\Filesystem as Flysystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use stdClass;

use function strlen;

final class FilesystemManagerTest extends TestCase
{
    private array $temporaryDirectories = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryDirectories as $directory) {
            (new Filesystem)->deleteDirectory($directory);
        }

        parent::tearDown();
    }

    public function testEcsS3DiskUsesExplicitEndpointAndIgnoresStaticCredentials(): void
    {
        $environment = [
            'AWS_ACCESS_KEY_ID' => 'ambient-r2-key',
            'AWS_SECRET_ACCESS_KEY' => 'ambient-r2-secret',
            'AWS_ENDPOINT_URL' => 'https://r2.example.com',
            'AWS_ENDPOINT_URL_S3' => 'https://r2.example.com',
            'AWS_CONTAINER_CREDENTIALS_RELATIVE_URI' => '',
            'AWS_CONTAINER_CREDENTIALS_FULL_URI' => 'http://192.0.2.1/credentials',
        ];
        $previous = [];

        foreach ($environment as $key => $value) {
            $previous[$key] = getenv($key);
            putenv($key.'='.$value);
        }

        try {
            $disk = (new FilesystemManager(new Application))->build([
                'driver' => 's3',
                'credentials' => 'ecs',
                'region' => 'us-east-2',
                'bucket' => 'arn:aws:s3:us-east-2:123456789012:accesspoint/environment-bucket',
                'key' => 'disk-r2-key',
                'secret' => 'disk-r2-secret',
                'endpoint' => 'https://s3-accesspoint.us-east-2.amazonaws.com',
            ]);

            $client = $disk->getClient();
            $this->assertSame('us-east-2', $client->getRegion());
            $this->assertSame('https://s3-accesspoint.us-east-2.amazonaws.com', (string) $client->getEndpoint());

            // An invalid container host fails before HTTP, rather than falling back to R2 keys.
            $this->expectException(CredentialsException::class);
            $this->expectExceptionMessage('unsupported host');
            $client->getCredentials()->wait();
        } finally {
            foreach ($previous as $key => $value) {
                putenv($value === false ? $key : $key.'='.$value);
            }
        }
    }

    public function testS3DisksRouteAccessPointsAndR2ToTheirOwnEndpoints(): void
    {
        $previous = getenv('AWS_ENDPOINT_URL');
        putenv('AWS_ENDPOINT_URL=https://ambient.example.com');
        $manager = new FilesystemManager(new Application);

        try {
            $aws = $manager->build([
                'driver' => 's3',
                'region' => 'us-east-2',
                'endpoint' => 'https://s3-accesspoint.us-east-2.amazonaws.com',
                'bucket' => 'arn:aws:s3:us-east-2:123456789012:accesspoint/environment-bucket',
                'credentials' => false,
            ]);
            $r2 = $manager->build([
                'driver' => 's3',
                'region' => 'auto',
                'endpoint' => 'https://account.r2.cloudflarestorage.com',
                'bucket' => 'archive',
                'key' => 'r2-key',
                'secret' => 'r2-secret',
            ]);

            // Serialize requests without sending them to either provider.
            foreach (['GetObject', 'PutObject', 'DeleteObject'] as $operation) {
                $awsRequest = \Aws\serialize($aws->getClient()->getCommand($operation, [
                    'Bucket' => $aws->getConfig()['bucket'], 'Key' => 'hello.txt',
                ]));
                $r2Request = \Aws\serialize($r2->getClient()->getCommand($operation, [
                    'Bucket' => $r2->getConfig()['bucket'], 'Key' => 'hello.txt',
                ]));

                $this->assertSame('https://environment-bucket-123456789012.s3-accesspoint.us-east-2.amazonaws.com/hello.txt', (string) $awsRequest->getUri());
                $this->assertSame('https://archive.account.r2.cloudflarestorage.com/hello.txt', (string) $r2Request->getUri());
            }
        } finally {
            putenv($previous === false ? 'AWS_ENDPOINT_URL' : 'AWS_ENDPOINT_URL='.$previous);
        }
    }

    public function testS3CredentialProviderOptionsAndMemoization(): void
    {
        $previous = getenv('AWS_CONTAINER_CREDENTIALS_RELATIVE_URI');
        putenv('AWS_CONTAINER_CREDENTIALS_RELATIVE_URI=/credentials');
        $requests = 0;

        try {
            $config = $this->s3Config([
                'credentials' => [
                    'provider' => 'ecs',
                    'timeout' => 7,
                    'client' => function ($request, $options) use (&$requests): PromiseInterface {
                        $requests++;
                        $this->assertEquals(7, $options['timeout']);

                        return Create::promiseFor(new Response(200, [], json_encode([
                            'AccessKeyId' => 'container-key',
                            'SecretAccessKey' => 'container-secret',
                            'Token' => 'container-token',
                            'Expiration' => gmdate('c', time() + 3600),
                        ])));
                    },
                ],
                'endpoint' => 'https://custom-s3.example.com',
            ]);

            $this->assertSame('container-key', $config['credentials']()->wait()->getAccessKeyId());
            $this->assertSame('container-token', $config['credentials']()->wait()->getSecurityToken());
            $this->assertSame(1, $requests);
            $this->assertSame('https://custom-s3.example.com', $config['endpoint']);
        } finally {
            putenv($previous === false ? 'AWS_CONTAINER_CREDENTIALS_RELATIVE_URI' : 'AWS_CONTAINER_CREDENTIALS_RELATIVE_URI='.$previous);
        }
    }

    public function testS3InstanceCredentialProvider(): void
    {
        $config = $this->s3Config(['credentials' => 'instance']);

        $this->assertIsCallable($config['credentials']);
    }

    public function testS3RejectsUnknownCredentialProviders(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid credential provider [unknown].');

        $this->s3Config(['credentials' => 'unknown']);
    }

    public function testS3PreservesExistingCredentialConfigurations(): void
    {
        foreach ([false, ['key' => 'key', 'secret' => 'secret'], fn (): null => null] as $credentials) {
            $this->assertSame($credentials, $this->s3Config(['credentials' => $credentials])['credentials']);
        }

        $this->assertArrayNotHasKey('credentials', $this->s3Config([]));
        $this->assertSame(['key' => 'key', 'secret' => 'secret', 'token' => 'token'], $this->s3Config([
            'key' => 'key', 'secret' => 'secret', 'token' => 'token',
        ])['credentials']);
    }

    protected function s3Config(array $config): array
    {
        return (new class(new Application) extends FilesystemManager
        {
            public function config(array $config): array
            {
                return $this->formatS3Config($config);
            }
        })->config($config);
    }

    public function testExceptionThrownOnUnsupportedDriver(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid credential provider [unknown].');

        $this->s3Config(['credentials' => 'unknown']);
    }

    public function testCanBuildOnDemandDisk(): void
    {
        $filesystem = new FilesystemManager(new Application);

        $this->assertInstanceOf(FilesystemContract::class, $filesystem->build('my-custom-path'));

        $this->assertInstanceOf(FilesystemContract::class, $filesystem->build([
            'driver' => 'local',
            'root' => 'my-custom-path',
            'url' => 'my-custom-url',
            'visibility' => 'public',
        ]));

        rmdir(__DIR__.'/../../my-custom-path');
    }

    public function testCanSetDiskUsingEnum(): void
    {
        $filesystem = new FilesystemManager(new Application);
        $filesystem->set(FilesystemManagerTestDisk::Local, $disk = new stdClass);

        $this->assertSame($disk, $filesystem->disk('local'));
    }

    public function testCanForgetDiskUsingEnum(): void
    {
        $filesystem = $this->filesystemManagerWithLocalDisks();
        $filesystem->set('local', $local = new stdClass);
        $filesystem->set('backup', $backup = new stdClass);

        $filesystem->forgetDisk(FilesystemManagerTestDisk::Local);

        $this->assertNotSame($local, $filesystem->disk('local'));
        $this->assertSame($backup, $filesystem->disk('backup'));

        $filesystem->forgetDisk([FilesystemManagerTestDisk::Backup]);

        $this->assertNotSame($backup, $filesystem->disk('backup'));
    }

    public function testCanPurgeDiskUsingEnum(): void
    {
        $filesystem = $this->filesystemManagerWithLocalDisks();
        $filesystem->set('local', $local = new stdClass);

        $filesystem->purge(FilesystemManagerTestDisk::Local);

        $this->assertNotSame($local, $filesystem->disk('local'));
    }

    public function testCanBuildLocalDisksThatLazilyCreateTheirRootDirectory(): void
    {
        $filesystem = new FilesystemManager(new Application);
        $root = $this->temporaryDirectory('lazy-root');

        $disk = $filesystem->build([
            'driver' => 'local',
            'root' => $root,
            'lazy_root_creation' => true,
        ]);

        $this->assertDirectoryDoesNotExist($root);

        $disk->put('filename.txt', 'file content');

        $this->assertDirectoryExists($root);
        $this->assertSame('file content', $disk->get('filename.txt'));
    }

    public function testCanBuildLocalDisksThatEagerlyCreateTheirRootDirectory(): void
    {
        $filesystem = new FilesystemManager(new Application);
        $root = $this->temporaryDirectory('eager-root');

        $filesystem->build([
            'driver' => 'local',
            'root' => $root,
        ]);

        $this->assertDirectoryExists($root);
    }

    #[TestWith(['sftp'])]
    #[TestWith(['ftp'])]
    public function testCanBuildRemoteDisksThatDetectMimeTypesUsingThePath(string $driver): void
    {
        $filesystem = new FilesystemManager(new Application);

        $disk = $filesystem->build([
            'driver' => $driver,
            'host' => 'localhost',
            'username' => 'laravel',
            'password' => 'secret',
            'detect_mime_type_using_path' => true,
        ]);

        $this->assertSame('text/csv', $disk->mimeType('export.csv'));
    }

    public function testCanBuildReadOnlyDisks(): void
    {
        $filesystem = new FilesystemManager(new Application);

        $disk = $filesystem->build([
            'driver' => 'local',
            'read-only' => true,
            'root' => 'my-custom-path',
            'url' => 'my-custom-url',
            'visibility' => 'public',
        ]);

        file_put_contents(__DIR__.'/../../my-custom-path/path.txt', 'contents');

        // read operations work
        $this->assertSame('contents', $disk->get('path.txt'));
        $this->assertEquals(['path.txt'], $disk->files());

        // write operations fail
        $this->assertFalse($disk->put('path.txt', 'contents'));
        $this->assertFalse($disk->delete('path.txt'));
        $this->assertFalse($disk->deleteDirectory('directory'));
        $this->assertFalse($disk->prepend('path.txt', 'data'));
        $this->assertFalse($disk->append('path.txt', 'data'));
        $handle = fopen('php://memory', 'rw');
        fwrite($handle, 'content');
        $this->assertFalse($disk->writeStream('path.txt', $handle));
        fclose($handle);

        unlink(__DIR__.'/../../my-custom-path/path.txt');
        rmdir(__DIR__.'/../../my-custom-path');
    }

    public function testCanBuildScopedDisks(): void
    {
        try {
            $filesystem = new FilesystemManager(tap(new Application, function ($app): void {
                $app['config'] = [
                    'filesystems.disks.local' => [
                        'driver' => 'local',
                        'root' => 'to-be-scoped',
                    ],
                ];
            }));

            $local = $filesystem->disk('local');
            $scoped = $filesystem->build([
                'driver' => 'scoped',
                'disk' => 'local',
                'prefix' => 'path-prefix',
            ]);

            $scoped->put('dirname/filename.txt', 'file content');
            $this->assertSame('file content', $local->get('path-prefix/dirname/filename.txt'));
            $local->deleteDirectory('path-prefix');
        } finally {
            rmdir(__DIR__.'/../../to-be-scoped');
        }
    }

    public function testCanBuildScopedDiskFromScopedDisk(): void
    {
        try {
            $filesystem = new FilesystemManager(tap(new Application, function ($app): void {
                $app['config'] = [
                    'filesystems.disks.local' => [
                        'driver' => 'local',
                        'root' => 'root-to-be-scoped',
                    ],
                    'filesystems.disks.scoped-from-root' => [
                        'driver' => 'scoped',
                        'disk' => 'local',
                        'prefix' => 'scoped-from-root-prefix',
                    ],
                ];
            }));

            $root = $filesystem->disk('local');
            $nestedScoped = $filesystem->build([
                'driver' => 'scoped',
                'disk' => 'scoped-from-root',
                'prefix' => 'nested-scoped-prefix',
            ]);

            $nestedScoped->put('dirname/filename.txt', 'file content');
            $this->assertSame('file content', $root->get('scoped-from-root-prefix/nested-scoped-prefix/dirname/filename.txt'));
            $root->deleteDirectory('scoped-from-root-prefix');
        } finally {
            rmdir(__DIR__.'/../../root-to-be-scoped');
        }
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testCanBuildScopedDisksWithVisibility(): void
    {
        try {
            $filesystem = new FilesystemManager(tap(new Application, function ($app): void {
                $app['config'] = [
                    'filesystems.disks.local' => [
                        'driver' => 'local',
                        'root' => 'to-be-scoped',
                        'visibility' => 'public',
                    ],
                ];
            }));

            $scoped = $filesystem->build([
                'driver' => 'scoped',
                'disk' => 'local',
                'prefix' => 'path-prefix',
                'visibility' => 'private',
            ]);

            $scoped->put('dirname/filename.txt', 'file content');

            $this->assertSame('private', $scoped->getVisibility('dirname/filename.txt'));
        } finally {
            unlink(__DIR__.'/../../to-be-scoped/path-prefix/dirname/filename.txt');
            rmdir(__DIR__.'/../../to-be-scoped/path-prefix/dirname');
            rmdir(__DIR__.'/../../to-be-scoped/path-prefix');
            rmdir(__DIR__.'/../../to-be-scoped');
        }
    }

    public function testCanBuildScopedDisksWithThrow(): void
    {
        try {
            $filesystem = new FilesystemManager(tap(new Application, function ($app): void {
                $app['config'] = [
                    'filesystems.disks.local' => [
                        'driver' => 'local',
                        'root' => 'to-be-scoped',
                        'throw' => false,
                    ],
                ];
            }));

            $scoped = $filesystem->build([
                'driver' => 'scoped',
                'disk' => 'local',
                'prefix' => 'path-prefix',
                'throw' => true,
            ]);

            $this->expectException(UnableToReadFile::class);
            $scoped->get('dirname/filename.txt');
        } finally {
            rmdir(__DIR__.'/../../to-be-scoped');
        }
    }

    public function testCanBuildInlineScopedDisks(): void
    {
        try {
            $filesystem = new FilesystemManager(new Application);

            $scoped = $filesystem->build([
                'driver' => 'scoped',
                'disk' => [
                    'driver' => 'local',
                    'root' => 'to-be-scoped',
                ],
                'prefix' => 'path-prefix',
            ]);

            $scoped->put('dirname/filename.txt', 'file content');
            $this->assertDirectoryExists(__DIR__.'/../../to-be-scoped/path-prefix');
            $this->assertSame('file content', file_get_contents(__DIR__.'/../../to-be-scoped/path-prefix/dirname/filename.txt'));
        } finally {
            unlink(__DIR__.'/../../to-be-scoped/path-prefix/dirname/filename.txt');
            rmdir(__DIR__.'/../../to-be-scoped/path-prefix/dirname');
            rmdir(__DIR__.'/../../to-be-scoped/path-prefix');
            rmdir(__DIR__.'/../../to-be-scoped');
        }
    }

    public function testCanBuildReadThroughDisks(): void
    {
        $filesystem = $this->readThroughFilesystemManager();
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('fallback.txt', 'fallback contents');
        $fallback->put('hidden-from-listing.txt', 'contents');
        $primary->put('primary.txt', 'primary contents');
        $primary->put('preferred.txt', 'primary version');
        $fallback->put('preferred.txt', 'fallback version');

        $this->assertTrue($readThrough->exists('fallback.txt'));
        $this->assertSame(strlen('fallback contents'), $readThrough->size('fallback.txt'));
        $this->assertTrue($primary->missing('fallback.txt'));
        $this->assertSame(['preferred.txt', 'primary.txt'], $readThrough->files());

        $this->assertSame('fallback contents', $readThrough->get('fallback.txt'));
        $this->assertSame('fallback contents', $primary->get('fallback.txt'));
        $this->assertSame('primary version', $readThrough->get('preferred.txt'));

        $readThrough->put('written.txt', 'written contents');

        $this->assertSame('written contents', $primary->get('written.txt'));
        $this->assertTrue($fallback->missing('written.txt'));
    }

    public function testReadThroughDisksPromoteStreams(): void
    {
        $filesystem = $this->readThroughFilesystemManager();
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('stream.txt', 'stream contents');

        $stream = $readThrough->readStream('stream.txt');

        $this->assertSame('stream contents', stream_get_contents($stream));
        $this->assertSame('stream contents', $primary->get('stream.txt'));

        fclose($stream);
    }

    public function testReadThroughDisksDoNotCopyWhenDisabled(): void
    {
        $filesystem = $this->readThroughFilesystemManager([
            'copy' => false,
        ]);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('fallback.txt', 'fallback contents');

        $this->assertSame('fallback contents', $readThrough->get('fallback.txt'));
        $this->assertTrue($primary->missing('fallback.txt'));

        $fallback->put('stream.txt', 'stream contents');

        $stream = $readThrough->readStream('stream.txt');

        $this->assertSame('stream contents', stream_get_contents($stream));
        $this->assertTrue($primary->missing('stream.txt'));

        fclose($stream);
    }

    public function testReadThroughDisksDeleteFilesFromBothDisks(): void
    {
        $filesystem = $this->readThroughFilesystemManager();
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('file.txt', 'contents');
        $readThrough->get('file.txt');

        $this->assertTrue($readThrough->delete('file.txt'));
        $this->assertTrue($primary->missing('file.txt'));
        $this->assertTrue($fallback->missing('file.txt'));
        $this->assertTrue($readThrough->missing('file.txt'));
    }

    public function testReadThroughDisksPreserveReadOnlyFallbackFilesOnDelete(): void
    {
        $filesystem = $this->readThroughFilesystemManager(['read_only_fallback' => true]);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('promoted.txt', 'first');
        $fallback->put('fallback.txt', 'second');

        $this->assertSame('first', $readThrough->get('promoted.txt'));
        $this->assertSame('first', $primary->get('promoted.txt'));

        $this->assertTrue($readThrough->delete(['promoted.txt', 'fallback.txt']));
        $this->assertTrue($primary->missing('promoted.txt'));
        $this->assertSame('first', $fallback->get('promoted.txt'));
        $this->assertSame('second', $fallback->get('fallback.txt'));
    }

    public function testReadThroughDisksDeleteDirectoriesFromBothDisks(): void
    {
        $filesystem = $this->readThroughFilesystemManager();
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $primary->put('directory/primary.txt', 'primary contents');
        $fallback->put('directory/fallback.txt', 'fallback contents');

        $this->assertTrue($readThrough->deleteDirectory('directory'));
        $this->assertTrue($primary->directoryMissing('directory'));
        $this->assertTrue($fallback->directoryMissing('directory'));
        $this->assertTrue($readThrough->directoryMissing('directory'));
    }

    public function testReadThroughDisksPreserveReadOnlyFallbackDirectoriesOnDelete(): void
    {
        $filesystem = $this->readThroughFilesystemManager(['read_only_fallback' => true]);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $primary->put('directory/primary.txt', 'primary contents');
        $fallback->put('directory/fallback.txt', 'fallback contents');

        $this->assertTrue($readThrough->deleteDirectory('directory'));
        $this->assertTrue($primary->directoryMissing('directory'));
        $this->assertSame('fallback contents', $fallback->get('directory/fallback.txt'));
    }

    public function testReadThroughDisksDoNotResurrectMovedFiles(): void
    {
        $filesystem = $this->readThroughFilesystemManager();
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('source.txt', 'contents');
        $readThrough->get('source.txt');

        $this->assertTrue($readThrough->move('source.txt', 'destination.txt'));
        $this->assertSame('contents', $primary->get('destination.txt'));
        $this->assertTrue($primary->missing('source.txt'));
        $this->assertTrue($fallback->missing('source.txt'));
        $this->assertTrue($readThrough->missing('source.txt'));
    }

    public function testReadThroughDisksPreserveReadOnlyFallbackFilesOnMove(): void
    {
        $filesystem = $this->readThroughFilesystemManager(['read_only_fallback' => true]);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('source.txt', 'original');
        $readThrough->put('source.txt', 'updated');

        $this->assertTrue($readThrough->move('source.txt', 'destination.txt'));
        $this->assertSame('updated', $primary->get('destination.txt'));
        $this->assertTrue($primary->missing('source.txt'));
        $this->assertSame('original', $fallback->get('source.txt'));
    }

    public function testReadThroughDisksMoveFilesThatOnlyExistOnTheFallbackDisk(): void
    {
        $filesystem = $this->readThroughFilesystemManager();
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('source.txt', 'contents');

        $this->assertTrue($readThrough->move('source.txt', 'destination.txt'));
        $this->assertSame('contents', $primary->get('destination.txt'));
        $this->assertTrue($fallback->missing('source.txt'));
        $this->assertTrue($readThrough->missing('source.txt'));
    }

    public function testReadThroughDisksCopyFilesThatOnlyExistOnTheFallbackDisk(): void
    {
        $filesystem = $this->readThroughFilesystemManager();
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('source.txt', 'contents');

        $this->assertTrue($readThrough->copy('source.txt', 'destination.txt'));
        $this->assertSame('contents', $primary->get('destination.txt'));
        $this->assertSame('contents', $fallback->get('source.txt'));
        $this->assertSame('contents', $readThrough->get('source.txt'));
    }

    public function testReadThroughDisksCopyFromTheFallbackDiskWithoutPromotingTheSourceWhenDisabled(): void
    {
        $filesystem = $this->readThroughFilesystemManager([
            'copy' => false,
        ]);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('source.txt', 'contents');

        $this->assertTrue($readThrough->copy('source.txt', 'destination.txt'));
        $this->assertSame('contents', $primary->get('destination.txt'));
        $this->assertTrue($primary->missing('source.txt'));
        $this->assertSame('contents', $fallback->get('source.txt'));

        $this->assertTrue($readThrough->move('source.txt', 'moved.txt'));
        $this->assertSame('contents', $primary->get('moved.txt'));
        $this->assertTrue($primary->missing('source.txt'));
        $this->assertTrue($fallback->missing('source.txt'));
    }

    public function testReadThroughDisksMoveFilesFromAReadOnlyFallbackWithoutDeletingTheSource(): void
    {
        $filesystem = $this->readThroughFilesystemManager([
            'read_only_fallback' => true,
            'copy' => false,
            'throw' => true,
        ]);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('source.txt', 'original');

        $this->assertTrue($readThrough->move('source.txt', 'destination.txt'));
        $this->assertSame('original', $primary->get('destination.txt'));
        $this->assertSame('original', $fallback->get('source.txt'));
        $this->assertSame('original', $readThrough->get('source.txt'));
        $this->assertTrue($primary->missing('source.txt'));
    }

    public function testReadThroughDisksFailToMoveOrCopyMissingFiles(): void
    {
        $filesystem = $this->readThroughFilesystemManager();
        $readThrough = $filesystem->disk('read-through');

        $this->assertFalse($readThrough->move('missing.txt', 'destination.txt'));
        $this->assertFalse($readThrough->copy('missing.txt', 'destination.txt'));
    }

    public function testReadThroughDisksFailToMoveOrCopyWhenThePrimaryDiskIsUnwritable(): void
    {
        $filesystem = $this->readThroughFilesystemManager([
            'primary' => [
                'driver' => 'local',
                'root' => $this->temporaryDirectory('primary'),
                'read-only' => true,
            ],
        ]);
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('source.txt', 'contents');

        $this->assertFalse($readThrough->move('source.txt', 'destination.txt'));
        $this->assertFalse($readThrough->copy('source.txt', 'destination.txt'));
        $this->assertSame('contents', $fallback->get('source.txt'));
    }

    public function testReadThroughDiskPromotionFailuresAreBestEffortByDefault(): void
    {
        $filesystem = $this->readThroughFilesystemManager([
            'primary' => [
                'driver' => 'local',
                'root' => $this->temporaryDirectory('primary'),
                'read-only' => true,
            ],
        ]);

        $filesystem->disk('fallback')->put('fallback.txt', 'fallback contents');

        $this->assertSame('fallback contents', $filesystem->disk('read-through')->get('fallback.txt'));
    }

    public function testReadThroughDiskCanThrowOnPromotionFailures(): void
    {
        $filesystem = $this->readThroughFilesystemManager([
            'primary' => [
                'driver' => 'local',
                'root' => $this->temporaryDirectory('primary'),
                'read-only' => true,
            ],
            'throw' => true,
            'throw_on_promotion_failure' => true,
        ]);

        $filesystem->disk('fallback')->put('fallback.txt', 'fallback contents');

        $this->expectException(UnableToReadFile::class);

        $filesystem->disk('read-through')->get('fallback.txt');
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testReadThroughDisksSetVisibilityOnTheDiskContainingTheFile(): void
    {
        $filesystem = $this->readThroughFilesystemManager();
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('fallback.txt', 'fallback contents');
        $primary->put('primary.txt', 'primary contents');

        $this->assertTrue($readThrough->setVisibility('fallback.txt', 'private'));
        $this->assertSame('private', $fallback->getVisibility('fallback.txt'));
        $this->assertSame('private', $readThrough->getVisibility('fallback.txt'));
        $this->assertTrue($primary->missing('fallback.txt'));

        $this->assertTrue($readThrough->setVisibility('primary.txt', 'private'));
        $this->assertSame('private', $primary->getVisibility('primary.txt'));
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testReadThroughDisksCopyReadOnlyFallbackFilesToThePrimaryWhenSettingVisibility(): void
    {
        $filesystem = $this->readThroughFilesystemManager([
            'read_only_fallback' => true,
            'copy' => false,
            'throw' => true,
        ], ['visibility' => 'public']);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('file.txt', 'original', 'public');

        $this->assertTrue($readThrough->setVisibility('file.txt', 'private'));
        $this->assertSame('original', $primary->get('file.txt'));
        $this->assertSame('private', $primary->getVisibility('file.txt'));
        $this->assertSame('public', $fallback->getVisibility('file.txt'));

        $primary->put('file.txt', 'updated', 'private');

        $this->assertTrue($readThrough->setVisibility('file.txt', 'public'));
        $this->assertSame('updated', $primary->get('file.txt'));
        $this->assertSame('public', $primary->getVisibility('file.txt'));
    }

    public function testReadThroughDisksFailToSetVisibilityWhenAReadOnlyFallbackFileCannotBeCopied(): void
    {
        $filesystem = $this->readThroughFilesystemManager(['read_only_fallback' => true], ['read-only' => true]);
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('file.txt', 'original');

        $this->assertFalse($readThrough->setVisibility('missing.txt', 'private'));
        $this->assertFalse($readThrough->setVisibility('file.txt', 'private'));
        $this->assertSame('original', $fallback->get('file.txt'));
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testReadThroughDisksRetainFallbackVisibilityWhenPromotingFiles(): void
    {
        $filesystem = $this->readThroughFilesystemManager([], ['visibility' => 'public']);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('private.txt', 'private contents', 'private');
        $fallback->put('private-stream.txt', 'private contents', 'private');
        $fallback->put('public.txt', 'public contents', 'public');

        $this->assertSame('private contents', $readThrough->get('private.txt'));
        $this->assertSame('private', $primary->getVisibility('private.txt'));

        $stream = $readThrough->readStream('private-stream.txt');
        $this->assertSame('private contents', stream_get_contents($stream));
        fclose($stream);
        $this->assertSame('private', $primary->getVisibility('private-stream.txt'));

        $this->assertSame('public contents', $readThrough->get('public.txt'));
        $this->assertSame('public', $primary->getVisibility('public.txt'));
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testReadThroughDisksRetainFallbackVisibilityWhenCopyingOrMovingFiles(): void
    {
        $filesystem = $this->readThroughFilesystemManager([], ['visibility' => 'public']);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('copy.txt', 'contents', 'private');
        $fallback->put('move.txt', 'contents', 'private');

        $this->assertTrue($readThrough->copy('copy.txt', 'copied.txt'));
        $this->assertSame('private', $primary->getVisibility('copied.txt'));

        $this->assertTrue($readThrough->move('move.txt', 'moved.txt'));
        $this->assertSame('private', $primary->getVisibility('moved.txt'));
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testReadThroughDisksHonorVisibilityOptionsWhenCopyingFallbackFiles(): void
    {
        $filesystem = $this->readThroughFilesystemManager([], ['visibility' => 'public']);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $driver = $filesystem->disk('read-through')->getDriver();

        $fallback->put('source.txt', 'contents', 'private');

        $driver->copy('source.txt', 'explicit.txt', ['visibility' => 'public']);
        $this->assertSame('public', $primary->getVisibility('explicit.txt'));

        $driver->copy('source.txt', 'not-retained.txt', ['retain_visibility' => false]);
        $this->assertSame('public', $primary->getVisibility('not-retained.txt'));
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testReadThroughDisksDoNotRetainFallbackVisibilityWhenDisabled(): void
    {
        $filesystem = $this->readThroughFilesystemManager(['retain_visibility' => false], ['visibility' => 'public']);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('promoted.txt', 'contents', 'private');
        $fallback->put('copy.txt', 'contents', 'private');

        $this->assertSame('contents', $readThrough->get('promoted.txt'));
        $this->assertSame('public', $primary->getVisibility('promoted.txt'));

        $this->assertTrue($readThrough->copy('copy.txt', 'copied.txt'));
        $this->assertSame('public', $primary->getVisibility('copied.txt'));
    }

    #[TestWith([[], ['retain_visibility' => false], [], 'public'])]
    #[TestWith([[], [], ['retain_visibility' => false], 'public'])]
    #[TestWith([[], [], ['endpoint' => 'https://account.r2.cloudflarestorage.com'], 'public'])]
    #[TestWith([['retain_visibility' => true], [], ['retain_visibility' => false], 'private'])]
    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testReadThroughDisksInheritDisabledVisibilityRetentionFromTheirDisks(
        array $readThroughConfig,
        array $primaryConfig,
        array $fallbackConfig,
        string $expectedVisibility,
    ): void {
        $filesystem = $this->readThroughFilesystemManager(
            $readThroughConfig,
            ['visibility' => 'public', ...$primaryConfig],
            $fallbackConfig,
        );
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');

        $fallback->put('promoted.txt', 'contents', 'private');

        $this->assertSame('contents', $readThrough->get('promoted.txt'));
        $this->assertSame($expectedVisibility, $primary->getVisibility('promoted.txt'));
    }

    #[RequiresOperatingSystem('Linux|Darwin')]
    public function testReadThroughDisksFailToCopyOrMoveFallbackFilesWhenVisibilityCannotBeRetrieved(): void
    {
        $primary = new Flysystem(new LocalFilesystemAdapter($this->temporaryDirectory('primary')));
        $fallbackRoot = $this->temporaryDirectory('fallback');
        $fallback = new Flysystem(new class($fallbackRoot) extends LocalFilesystemAdapter
        {
            public function visibility(string $path): FileAttributes
            {
                throw UnableToRetrieveMetadata::visibility($path);
            }
        });
        $readThrough = new Flysystem(new ReadThroughFilesystemAdapter($primary, $fallback));

        $fallback->write('source.txt', 'contents');

        try {
            $readThrough->copy('source.txt', 'copied.txt');
            $this->fail('Expected the copy to fail.');
        } catch (UnableToCopyFile) {
            $this->assertFalse($primary->fileExists('copied.txt'));
        }

        try {
            $readThrough->move('source.txt', 'moved.txt');
            $this->fail('Expected the move to fail.');
        } catch (UnableToMoveFile) {
            $this->assertFalse($primary->fileExists('moved.txt'));
            $this->assertTrue($fallback->fileExists('source.txt'));
        }

        $this->assertSame('contents', $readThrough->read('source.txt'));
        $this->assertTrue($primary->fileExists('source.txt'));
    }

    public function testReadThroughDisksDelegateUrlsToTheDiskContainingTheFile(): void
    {
        $filesystem = $this->readThroughFilesystemManager([], [
            'url' => 'https://primary.test',
        ], [
            'url' => 'https://fallback.test',
        ]);
        $primary = $filesystem->disk('primary');
        $fallback = $filesystem->disk('fallback');
        $readThrough = $filesystem->disk('read-through');
        $expiration = Carbon::create(2026, 8, 11);

        $primary->put('primary.txt', 'primary contents');
        $fallback->put('fallback.txt', 'fallback contents');
        $primary->buildTemporaryUrlsUsing(fn ($path, $expiration, $options): string => 'primary/'.$path.'/'.$options['version']);
        $fallback->buildTemporaryUrlsUsing(fn ($path, $expiration, $options): string => 'fallback/'.$path.'/'.$options['version']);
        $primary->buildTemporaryUploadUrlsUsing(fn ($path, $expiration, $options): array => [
            'url' => 'upload/'.$path.'/'.$options['version'],
            'headers' => ['X-Test' => 'header'],
        ]);

        $this->assertSame('https://primary.test/primary.txt', $readThrough->url('primary.txt'));
        $this->assertSame('https://fallback.test/fallback.txt', $readThrough->url('fallback.txt'));
        $this->assertTrue($readThrough->providesTemporaryUrls());
        $this->assertSame('primary/primary.txt/1', $readThrough->temporaryUrl('primary.txt', $expiration, ['version' => 1]));
        $this->assertSame('fallback/fallback.txt/1', $readThrough->temporaryUrl('fallback.txt', $expiration, ['version' => 1]));
        $this->assertTrue($readThrough->providesTemporaryUploadUrls());
        $this->assertSame([
            'url' => 'upload/file.txt/1',
            'headers' => ['X-Test' => 'header'],
        ], $readThrough->temporaryUploadUrl('file.txt', $expiration, ['version' => 1]));
    }

    public function testCustomDriverClosureBoundObjectIsFilesystemManager(): void
    {
        $manager = new FilesystemManager(tap(new Application, function ($app): void {
            $app['config'] = [
                'filesystems.disks.'.__CLASS__ => [
                    'driver' => __CLASS__,
                ],
            ];
        }));
        $manager->extend(self::class, fn () => $this);
        $this->assertSame($manager, $manager->disk(self::class));
    }

    public function testCustomDriverStaticClosure(): void
    {
        $manager = new FilesystemManager(tap(new Application, static function ($app): void {
            $app['config'] = [
                'filesystems.disks.'.__CLASS__ => [
                    'driver' => __CLASS__,
                ],
            ];
        }));

        $driver = new stdClass;

        $manager->extend(self::class, static fn (): stdClass => $driver);
        $this->assertSame($driver, $manager->disk(self::class));
    }

    public function testInvokableObjectDriverClosure(): void
    {
        $manager = new FilesystemManager(tap(new Application, static function ($app): void {
            $app['config'] = [
                'filesystems.disks.'.__CLASS__ => [
                    'driver' => __CLASS__,
                ],
            ];
        }));

        $driver = new stdClass;
        $creator = new CustomFilesystemDriver($driver);

        $manager->extend(self::class, $creator(...));
        $this->assertSame($driver, $manager->disk(self::class));
    }

    // public function testKeepTrackOfAdapterDecoration()
    // {
    //     try {
    //         $filesystem = new FilesystemManager(tap(new Application, function ($app) {
    //             $app['config'] = [
    //                 'filesystems.disks.local' => [
    //                     'driver' => 'local',
    //                     'root' => 'to-be-scoped',
    //                 ],
    //             ];
    //         }));

    //         $scoped = $filesystem->build([
    //             'driver' => 'scoped',
    //             'disk' => 'local',
    //             'prefix' => 'path-prefix',
    //         ]);

    //         $this->assertInstanceOf(PathPrefixedAdapter::class, $scoped->getAdapter());
    //     } finally {
    //         rmdir(__DIR__.'/../../to-be-scoped');
    //     }
    // }

    protected function readThroughFilesystemManager(
        array $readThroughConfig = [],
        array $primaryConfig = [],
        array $fallbackConfig = [],
    ): FilesystemManager {
        $primary = $this->temporaryDirectory('primary');
        $fallback = $this->temporaryDirectory('fallback');

        return new FilesystemManager(tap(new Application, function ($app) use ($primary, $fallback, $readThroughConfig, $primaryConfig, $fallbackConfig): void {
            $app['config'] = [
                'filesystems.disks.primary' => array_replace([
                    'driver' => 'local',
                    'root' => $primary,
                ], $primaryConfig),
                'filesystems.disks.fallback' => array_replace([
                    'driver' => 'local',
                    'root' => $fallback,
                ], $fallbackConfig),
                'filesystems.disks.read-through' => array_replace([
                    'driver' => 'read-through',
                    'primary' => 'primary',
                    'fallback' => 'fallback',
                ], $readThroughConfig),
            ];
        }));
    }

    protected function filesystemManagerWithLocalDisks(): FilesystemManager
    {
        return new FilesystemManager(tap(new Application, function ($app): void {
            $app['config'] = [
                'filesystems.disks.local' => [
                    'driver' => 'local',
                    'root' => $this->temporaryDirectory('local'),
                ],
                'filesystems.disks.backup' => [
                    'driver' => 'local',
                    'root' => $this->temporaryDirectory('backup'),
                ],
            ];
        }));
    }

    protected function temporaryDirectory(string $name): string
    {
        return $this->temporaryDirectories[] = sys_get_temp_dir().'/laravel-disk-'.$name.'-'.uniqid();
    }
}

class CustomFilesystemDriver
{
    public function __construct(private object $driver)
    {
    }

    public function __invoke(): object
    {
        return $this->driver;
    }
}

enum FilesystemManagerTestDisk: string
{
    case Local = 'local';
    case Backup = 'backup';
}
