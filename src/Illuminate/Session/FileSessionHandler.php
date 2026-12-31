<?php

namespace Illuminate\Session;

use FilesystemIterator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\InteractsWithTime;
use RuntimeException;
use SessionHandlerInterface;

class FileSessionHandler implements SessionHandlerInterface
{
    use InteractsWithTime;

    /**
     * The filesystem instance.
     *
     * @var \Illuminate\Filesystem\Filesystem
     */
    protected $files;

    /**
     * Create a new file driven handler instance.
     *
     * @param  string  $path  The path where sessions should be stored.
     * @param  int  $minutes  The number of minutes the session should be valid.
     */
    public function __construct(
        Filesystem $files,
        protected $path,
        protected $minutes,
    ) {
        $this->files = $files;
    }

    /**
     * {@inheritdoc}
     */
    public function open($savePath, $sessionName): bool
    {
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function close(): bool
    {
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function create_sid(): string
    {
        return session_create_id() ?: throw new RuntimeException('Unable to create a session ID.');
    }

    /**
     * {@inheritdoc}
     */
    public function validateId($id): bool
    {
        return $this->files->isFile($this->path.'/'.$id);
    }

    /**
     * {@inheritdoc}
     */
    public function read($sessionId): string|false
    {
        if ($this->files->isFile($path = $this->path.'/'.$sessionId) &&
            $this->files->lastModified($path) >= $this->currentTime() - ($this->minutes * 60)) {
            return $this->files->sharedGet($path);
        }

        return '';
    }

    /**
     * {@inheritdoc}
     */
    public function write($sessionId, $data): bool
    {
        $this->files->put($this->path.'/'.$sessionId, $data, true);

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function destroy($sessionId): bool
    {
        $this->files->delete($this->path.'/'.$sessionId);

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function gc($lifetime): int
    {
        $expiration = $this->currentTime() - $lifetime;

        $deletedSessions = 0;

        foreach (new FilesystemIterator($this->path) as $file) {
            if (! str_starts_with($file->getFilename(), '.') && $file->isFile() && $file->getMTime() <= $expiration) {
                $this->files->delete($file->getPathname());
                $deletedSessions++;
            }
        }

        return $deletedSessions;
    }
}
