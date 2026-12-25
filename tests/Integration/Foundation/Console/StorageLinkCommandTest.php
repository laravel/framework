<?php

namespace Illuminate\Tests\Integration\Foundation\Console;

use Illuminate\Filesystem\Filesystem;
use Orchestra\Testbench\TestCase;

use function Illuminate\Filesystem\join_paths;

final class StorageLinkCommandTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = join_paths(realpath(sys_get_temp_dir()), 'laravel-storage-link-'.getmypid());

        foreach (['first', 'second'] as $target) {
            mkdir(join_paths($this->directory, $target), 0777, true);
            file_put_contents(join_paths($this->directory, $target, 'file.txt'), $target);
        }

        $this->linkTo('first');
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function testItCreatesTheLink(): void
    {
        $this->artisan('storage:link')->assertSuccessful()->expectsOutputToContain('has been connected to');

        $this->assertLinkedTo('first');
    }

    public function testItKeepsAnExistingLinkUnlessForced(): void
    {
        $this->artisan('storage:link')->run();
        $this->linkTo('second');

        $this->artisan('storage:link')->expectsOutputToContain('link already exists')->run();
        $this->assertLinkedTo('first');

        $this->artisan('storage:link', ['--force' => true])->expectsOutputToContain('has been connected to')->run();
        $this->assertLinkedTo('second');

        $this->assertStringEqualsFile(join_paths($this->directory, 'first', 'file.txt'), 'first');
    }

    public function testItReplacesALinkWhoseTargetNoLongerExists(): void
    {
        $this->artisan('storage:link')->run();
        rename(join_paths($this->directory, 'first'), join_paths($this->directory, 'moved'));
        $this->linkTo('second');

        $this->artisan('storage:link')->expectsOutputToContain('has been connected to')->run();

        $this->assertLinkedTo('second');
    }

    public function testItDoesNotReplaceADirectory(): void
    {
        mkdir(join_paths($this->directory, 'link'));

        $this->artisan('storage:link', ['--force' => true])->expectsOutputToContain('link already exists')->run();

        $this->assertFileDoesNotExist(join_paths($this->directory, 'link', 'file.txt'));
    }

    public function testItDeletesTheLinkAndKeepsItsTarget(): void
    {
        $this->artisan('storage:link')->run();

        $this->artisan('storage:unlink')->assertSuccessful()->expectsOutputToContain('has been deleted');

        clearstatcache();
        $this->assertFileDoesNotExist(join_paths($this->directory, 'link'));
        $this->assertStringEqualsFile(join_paths($this->directory, 'first', 'file.txt'), 'first');
    }

    private function linkTo(string $target): void
    {
        $this->app['config']->set('filesystems.links', [
            join_paths($this->directory, 'link') => join_paths($this->directory, $target),
        ]);
    }

    private function assertLinkedTo(string $target): void
    {
        clearstatcache();

        $this->assertStringEqualsFile(join_paths($this->directory, 'link', 'file.txt'), $target);
    }
}
