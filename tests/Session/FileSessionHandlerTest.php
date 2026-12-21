<?php

namespace Illuminate\Tests\Session;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Session\FileSessionHandler;
use Illuminate\Support\Carbon;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;

use function Illuminate\Filesystem\join_paths;

final class FileSessionHandlerTest extends TestCase
{
    use VerifiesDoubles;

    private $files;

    private ?FileSessionHandler $sessionHandler = null;

    protected function setUp(): void
    {
        // Create a mock for the Filesystem class
        $this->files = Double::for(Filesystem::class);

        // Initialize the FileSessionHandler with the mocked Filesystem
        $this->sessionHandler = new FileSessionHandler($this->files, '/path/to/sessions', 30);
    }

    public function test_open()
    {
        $this->assertTrue($this->sessionHandler->open('/path/to/sessions', 'session_name'));
    }

    public function test_close()
    {
        $this->assertTrue($this->sessionHandler->close());
    }

    public function test_it_creates_session_ids()
    {
        $sessionId = $this->sessionHandler->create_sid();

        $this->assertIsString($sessionId);
        $this->assertNotEmpty($sessionId);
    }

    public function test_validate_id_checks_file_exists()
    {
        $sessionId = 'session_id';
        $path = '/path/to/sessions/'.$sessionId;

        $this->files->expects('isFile')->with($path)->returns(true);

        $this->assertTrue($this->sessionHandler->validateId($sessionId));
    }

    public function test_read_returns_data_when_file_exists_and_is_valid()
    {
        $sessionId = 'session_id';
        $path = '/path/to/sessions/'.$sessionId;
        Carbon::setTestNow(Carbon::parse('2025-02-02 01:30:00'));
        // Set up expectations
        $this->files->expects('isFile')->with($path)->returns(true);

        $minutesAgo30 = Carbon::parse('2025-02-02 01:00:00')->getTimestamp();
        $this->files->expects('lastModified')->with($path)->returns($minutesAgo30);
        $this->files->expects('sharedGet')->with($path)->returns('session_data');

        $result = $this->sessionHandler->read($sessionId);

        $this->assertSame('session_data', $result);
    }

    public function test_read_returns_data_when_file_exists_but_expired()
    {
        $sessionId = 'session_id';
        $path = '/path/to/sessions/'.$sessionId;
        Carbon::setTestNow(Carbon::parse('2025-02-02 01:30:01'));
        // Set up expectations
        $this->files->expects('isFile')->with($path)->returns(true);

        $minutesAgo30 = Carbon::parse('2025-02-02 01:00:00')->getTimestamp();
        $this->files->expects('lastModified')->with($path)->returns($minutesAgo30);
        $this->files->expects('sharedGet')->never();

        $result = $this->sessionHandler->read($sessionId);

        $this->assertSame('', $result);
    }

    public function test_read_returns_empty_string_when_file_does_not_exist()
    {
        $sessionId = 'non_existing_session_id';
        $path = '/path/to/sessions/'.$sessionId;

        // Set up expectations
        $this->files->expects('isFile')->with($path)->returns(false);

        $result = $this->sessionHandler->read($sessionId);

        $this->assertSame('', $result);
    }

    public function test_write_stores_data()
    {
        $sessionId = 'session_id';
        $data = 'session_data';

        // Set up expectations
        $this->files->expects('put')->with('/path/to/sessions/'.$sessionId, $data, true)->returns(null);

        $result = $this->sessionHandler->write($sessionId, $data);

        $this->assertTrue($result);
    }

    public function test_destroy_deletes_session_file()
    {
        $sessionId = 'session_id';

        // Set up expectations
        $this->files->expects('delete')->with('/path/to/sessions/'.$sessionId)->returns(null);

        $result = $this->sessionHandler->destroy($sessionId);

        $this->assertTrue($result);
    }

    public function test_gc_deletes_old_session_files()
    {
        $session = new FileSessionHandler($this->files, join_paths(__DIR__, 'tmp'), 30);
        // Set up expectations for Filesystem
        $this->files->expects('delete')->with(join_paths(__DIR__, 'tmp', 'a2'))->returns(false);
        $this->files->expects('delete')->with(join_paths(__DIR__, 'tmp', 'a3'))->returns(true);

        mkdir(__DIR__.'/tmp');
        touch(__DIR__.'/tmp/a1', time() - 3); // last modified: 3 sec ago
        touch(__DIR__.'/tmp/a2', time() - 5); // last modified: 5 sec ago
        touch(__DIR__.'/tmp/a3', time() - 7); // last modified: 7 sec ago

        // act:
        $count = $session->gc(5);

        $this->assertSame(2, $count);

        unlink(__DIR__.'/tmp/a1');
        unlink(__DIR__.'/tmp/a2');
        unlink(__DIR__.'/tmp/a3');

        rmdir(__DIR__.'/tmp');
    }

    public function test_gc_skips_dot_files_and_directories()
    {
        $session = new FileSessionHandler($this->files, join_paths(__DIR__, 'tmp'), 30);
        $this->files->expects('delete')->with(join_paths(__DIR__, 'tmp', 'a1'))->returns(true);

        mkdir(__DIR__.'/tmp');
        mkdir(__DIR__.'/tmp/dir');
        touch(__DIR__.'/tmp/a1', time() - 10);
        touch(__DIR__.'/tmp/.gitignore', time() - 10);
        touch(__DIR__.'/tmp/dir', time() - 10);

        $count = $session->gc(5);

        $this->assertSame(1, $count);

        unlink(__DIR__.'/tmp/a1');
        unlink(__DIR__.'/tmp/.gitignore');
        rmdir(__DIR__.'/tmp/dir');
        rmdir(__DIR__.'/tmp');
    }

    public function test_gc_skips_files_deleted_by_another_process()
    {
        $session = new FileSessionHandler($this->files, join_paths(__DIR__, 'tmp'), 30);
        $this->files->expects('delete')->resolves(function () {
            array_map(unlink(...), glob(__DIR__.'/tmp/*'));

            return true;
        });

        mkdir(__DIR__.'/tmp');
        touch(__DIR__.'/tmp/a1', time() - 10);
        touch(__DIR__.'/tmp/a2', time() - 10);

        $count = $session->gc(5);

        $this->assertSame(1, $count);

        rmdir(__DIR__.'/tmp');
    }
}
