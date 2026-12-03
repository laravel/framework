<?php

namespace Illuminate\Tests\Integration\Console;

use Closure;
use Illuminate\Encryption\Encrypter;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Orchestra\Testbench\TestCase;

class EnvironmentEditCommandTest extends TestCase
{
    protected string $key = 'ANvVbPbE0tWMHpUySh6liY4WaCmAYKXP';

    protected Encrypter $encrypter;

    protected string $path;

    protected ?string $editedFile = null;

    protected array $originalEditors = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->encrypter = new Encrypter($this->key, 'AES-256-CBC');

        $this->path = sys_get_temp_dir().'/env-edit-'.Str::random();

        mkdir($this->path);

        $this->app->useEnvironmentPath($this->path);

        foreach (['VISUAL', 'EDITOR'] as $name) {
            $this->originalEditors[$name] = [$_SERVER[$name] ?? null, $_ENV[$name] ?? null, getenv($name)];

            unset($_SERVER[$name], $_ENV[$name]);
            putenv($name);
        }

        $_SERVER['VISUAL'] = 'visual-editor';
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->path);

        foreach ($this->originalEditors as $name => [$server, $env, $putenv]) {
            unset($_SERVER[$name], $_ENV[$name]);

            $server === null ?: $_SERVER[$name] = $server;
            $env === null ?: $_ENV[$name] = $env;
            putenv($putenv === false ? $name : "{$name}={$putenv}");
        }

        parent::tearDown();
    }

    public function testItReEncryptsTheEditedEnvironmentFile(): void
    {
        file_put_contents($this->path.'/.env.encrypted', $this->encrypter->encrypt("APP_NAME=Laravel\n"));

        $this->fakeEditor(function ($contents) {
            $this->assertSame("APP_NAME=Laravel\n", $contents);

            if (! windows_os()) {
                $this->assertSame(0600, fileperms($this->editedFile) & 0777);
            }

            return "APP_NAME=Edited\n";
        });

        $this->artisan('env:edit', ['--key' => $this->key])
            ->expectsOutputToContain('Environment successfully updated.')
            ->assertExitCode(0);

        $this->assertSame("APP_NAME=Edited\n", $this->encrypter->decrypt(file_get_contents($this->path.'/.env.encrypted')));
        $this->assertFileDoesNotExist($this->editedFile);
        Process::assertRan(fn (PendingProcess $process) => $process->command === 'visual-editor '.escapeshellarg($this->editedFile));
    }

    public function testItOnlyChangesEditedValuesInReadableFormat(): void
    {
        $name = $this->encrypter->encryptString('Laravel');
        $password = $this->encrypter->encryptString('secret');

        file_put_contents($this->path.'/.env.encrypted', "APP_NAME={$name}\nDB_PASSWORD={$password}\n");

        $this->fakeEditor(function ($contents) {
            $this->assertSame("APP_NAME=Laravel\nDB_PASSWORD=secret\n", $contents);

            return "APP_NAME=Laravel\nDB_PASSWORD=changed\nNEW=value\n";
        });

        $this->artisan('env:edit', ['--key' => $this->key])->assertExitCode(0);

        $lines = explode("\n", file_get_contents($this->path.'/.env.encrypted'));

        $this->assertSame("APP_NAME={$name}", $lines[0]);
        $this->assertSame('changed', $this->encrypter->decryptString(Str::after($lines[1], 'DB_PASSWORD=')));
        $this->assertSame('value', $this->encrypter->decryptString(Str::after($lines[2], 'NEW=')));
    }

    public function testItDoesNotWriteWhenNothingChanged(): void
    {
        file_put_contents($this->path.'/.env.encrypted', $encrypted = $this->encrypter->encrypt("APP_NAME=Laravel\n"));

        $this->fakeEditor(fn ($contents) => $contents);

        $this->artisan('env:edit', ['--key' => $this->key])
            ->expectsOutputToContain('No changes were made to the environment file.')
            ->assertExitCode(0);

        $this->assertSame($encrypted, file_get_contents($this->path.'/.env.encrypted'));
        $this->assertFileDoesNotExist($this->editedFile);
    }

    public function testItDoesNotWriteWhenTheEditorFails(): void
    {
        file_put_contents($this->path.'/.env.encrypted', $encrypted = $this->encrypter->encrypt("APP_NAME=Laravel\n"));

        $this->fakeEditor(fn () => "APP_NAME=Edited\n", exitCode: 1);

        $this->artisan('env:edit', ['--key' => $this->key])
            ->expectsOutputToContain('The editor exited with an error.')
            ->assertExitCode(1);

        $this->assertSame($encrypted, file_get_contents($this->path.'/.env.encrypted'));
        $this->assertFileDoesNotExist($this->editedFile);
    }

    public function testItEditsTheGivenEnvironment(): void
    {
        file_put_contents($this->path.'/.env.production.encrypted', $this->encrypter->encrypt("APP_ENV=production\n"));

        $this->fakeEditor(fn () => "APP_ENV=edited\n");

        $this->artisan('env:edit', ['--env' => 'production', '--key' => 'base64:'.base64_encode($this->key)])
            ->assertExitCode(0);

        $this->assertSame("APP_ENV=edited\n", $this->encrypter->decrypt(file_get_contents($this->path.'/.env.production.encrypted')));
    }

    public function testItFallsBackToTheEditorEnvironmentVariable(): void
    {
        unset($_SERVER['VISUAL']);
        $_SERVER['EDITOR'] = 'code --wait';

        file_put_contents($this->path.'/.env.encrypted', $this->encrypter->encrypt("APP_NAME=Laravel\n"));

        $this->fakeEditor(fn ($contents) => $contents);

        $this->artisan('env:edit', ['--key' => $this->key])->assertExitCode(0);

        Process::assertRan(fn (PendingProcess $process) => str_starts_with($process->command, 'code --wait '));
    }

    public function testItFailsWhenTheEncryptedFileCannotBeFound(): void
    {
        Process::fake();

        $this->artisan('env:edit', ['--key' => $this->key])
            ->expectsOutputToContain('Encrypted environment file not found.')
            ->assertExitCode(1);

        Process::assertNothingRan();
    }

    public function testItFailsWithoutAKey(): void
    {
        Process::fake();

        file_put_contents($this->path.'/.env.encrypted', $this->encrypter->encrypt("APP_NAME=Laravel\n"));

        $this->artisan('env:edit', ['--no-interaction' => true])
            ->expectsOutputToContain('A decryption key is required.')
            ->assertExitCode(1);

        Process::assertNothingRan();
    }

    public function testItFailsWithAnInvalidKey(): void
    {
        Process::fake();

        file_put_contents($this->path.'/.env.encrypted', $encrypted = $this->encrypter->encrypt("APP_NAME=Laravel\n"));

        $this->artisan('env:edit', ['--key' => Str::random(32)])
            ->expectsOutputToContain('The MAC is invalid.')
            ->assertExitCode(1);

        $this->assertSame($encrypted, file_get_contents($this->path.'/.env.encrypted'));
        Process::assertNothingRan();
    }

    /**
     * Fake the editor process, replacing the temporary file contents using the given callback.
     */
    protected function fakeEditor(Closure $edit, int $exitCode = 0): void
    {
        Process::fake(function (PendingProcess $process) use ($edit, $exitCode) {
            // The last argument is the temporary file, quoted by escapeshellarg() with single (Unix) or double (Windows) quotes...
            preg_match('/([\'"])([^\'"]+)\1$/', $process->command, $matches);

            $this->editedFile = $matches[2];

            file_put_contents($this->editedFile, $edit(file_get_contents($this->editedFile)));

            return $exitCode;
        });
    }
}
