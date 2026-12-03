<?php

namespace Illuminate\Foundation\Console;

use Exception;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Process\Process as SymfonyProcess;

use function Laravel\Prompts\password;

#[AsCommand(name: 'env:edit')]
class EnvironmentEditCommand extends EnvironmentEncryptCommand
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'env:edit
                    {--key= : The encryption key}
                    {--cipher= : The encryption cipher}
                    {--env= : The environment to be edited}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Edit an encrypted environment file in your editor';

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        $key = $this->option('key') ?: Env::get('LARAVEL_ENV_ENCRYPTION_KEY');

        if (! $key && $this->input->isInteractive()) {
            $key = password('What is the decryption key?');
        }

        if (! $key) {
            $this->fail('A decryption key is required.');
        }

        $encryptedFile = ($this->option('env')
            ? Str::finish($this->laravel->environmentPath(), DIRECTORY_SEPARATOR).'.env.'.$this->option('env')
            : $this->laravel->environmentFilePath()).'.encrypted';

        if (! $this->files->exists($encryptedFile)) {
            $this->fail('Encrypted environment file not found.');
        }

        try {
            $encrypter = new Encrypter($this->parseKey($key), $this->option('cipher') ?: 'AES-256-CBC');

            $encrypted = $this->files->get($encryptedFile);

            $readable = ! Encrypter::appearsEncrypted($encrypted);

            $contents = $readable
                ? implode('', array_map(fn ($entry) => $entry['name'].'='.$entry['value']."\n", $this->readEncryptedEntries($encrypted, $encrypter)))
                : $encrypter->decrypt($encrypted);
        } catch (Exception $e) {
            $this->fail($e->getMessage());
        }

        $edited = $this->editInTemporaryFile($contents);

        if ($edited === $contents) {
            $this->components->info('No changes were made to the environment file.');

            return;
        }

        $updated = $readable
            ? $this->encryptWhileMaintainingReadability($edited, $encrypter, $encrypted)
            : $encrypter->encrypt($edited);

        if ($this->files->put($encryptedFile, $updated) === false) {
            $this->fail('Unable to write the encrypted environment file.');
        }

        $this->components->info('Environment successfully updated.');

        $this->components->twoColumnDetail('Encrypted file', $encryptedFile);

        $this->newLine();
    }

    /**
     * Open the given contents in the user's editor and return the edited contents.
     *
     * @param  string  $contents
     * @return string
     */
    protected function editInTemporaryFile(string $contents): string
    {
        // tempnam() creates the file with 0600 permissions, so the decrypted values are only readable by the current user...
        $temporaryFile = tempnam(sys_get_temp_dir(), 'env');

        try {
            $this->files->put($temporaryFile, $contents);

            $result = Process::forever()
                ->tty(SymfonyProcess::isTtySupported())
                ->run($this->editor().' '.escapeshellarg($temporaryFile));

            if ($result->failed()) {
                $this->fail('The editor exited with an error. The environment file was not changed.');
            }

            return $this->files->get($temporaryFile);
        } finally {
            $this->files->delete($temporaryFile);
        }
    }

    /**
     * Get the editor command that should be used to edit the environment file.
     *
     * @return string
     */
    protected function editor(): string
    {
        return Env::get('VISUAL') ?: Env::get('EDITOR') ?: (windows_os() ? 'notepad' : 'vi');
    }
}
