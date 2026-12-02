<?php

namespace App\Console\Commands;

use App\Models\QmsBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class RestoreQmsBackup extends Command
{
    protected $signature = 'qms:restore {backupId} {--force}';

    protected $description = 'Restore a QMS backup archive';

    public function handle(): int
    {
        if (!$this->option('force')) {
            $this->error('Restore requires the --force option.');
            return self::FAILURE;
        }

        if (!$this->confirm(
            'WARNING: This will replace the current database and stored files. Continue?'
        )) {
            $this->warn('Restore cancelled.');
            return self::FAILURE;
        }

        $backup = QmsBackup::find($this->argument('backupId'));

        if (!$backup || $backup->status !== 'completed') {
            $this->error('Completed backup record not found.');
            return self::FAILURE;
        }

        $archivePath = storage_path(
            'app/private/' . $backup->file_path
        );

        if (!File::exists($archivePath)) {
            $this->error('Backup archive does not exist.');
            return self::FAILURE;
        }

        $actualChecksum = hash_file('sha256', $archivePath);

        if (
            !$backup->checksum ||
            !hash_equals($backup->checksum, $actualChecksum)
        ) {
            $this->error('Backup integrity check failed. Restore stopped.');
            return self::FAILURE;
        }

        $temporaryDirectory = storage_path(
            'app/private/restore-' . uniqid()
        );

        File::ensureDirectoryExists($temporaryDirectory);

        try {
            $zip = new ZipArchive();

            if ($zip->open($archivePath) !== true) {
                throw new RuntimeException('Unable to open backup archive.');
            }

            if (!$zip->locateName('database/database.sql')) {
                $zip->close();
                throw new RuntimeException('Database dump is missing.');
            }

            if (!$zip->extractTo($temporaryDirectory)) {
                $zip->close();
                throw new RuntimeException('Unable to extract backup archive.');
            }

            $zip->close();

            $this->restoreDatabase(
                $temporaryDirectory . '/database/database.sql'
            );

            $this->restoreDirectory(
                $temporaryDirectory . '/storage/private',
                storage_path('app/private'),
                storage_path('app/private/backups')
            );

            $this->restoreDirectory(
                $temporaryDirectory . '/storage/public',
                storage_path('app/public')
            );

            $this->info('QMS backup restored successfully.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);

            $this->error('Restore failed: ' . $exception->getMessage());

            return self::FAILURE;
        } finally {
            File::deleteDirectory($temporaryDirectory);
        }
    }

    protected function restoreDatabase(string $dumpPath): void
    {
        if (!File::exists($dumpPath)) {
            throw new RuntimeException('Database dump file not found.');
        }

        $connection = config('database.default');
        $databaseConfig = config("database.connections.{$connection}");

        if (($databaseConfig['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('Only MySQL/MariaDB is supported.');
        }

        $command = new Process([
            'mysql',
            '--host=' . ($databaseConfig['host'] ?? '127.0.0.1'),
            '--port=' . ($databaseConfig['port'] ?? '3306'),
            '--user=' . ($databaseConfig['username'] ?? ''),
            $databaseConfig['database'],
        ]);

        $command->setEnv([
            'MYSQL_PWD' => $databaseConfig['password'] ?? '',
        ]);

        $command->setInput(File::get($dumpPath));
        $command->setTimeout(1200);
        $command->run();

        if (!$command->isSuccessful()) {
            throw new RuntimeException(
                'Database restore failed: ' . $command->getErrorOutput()
            );
        }
    }

    protected function restoreDirectory(
        string $source,
        string $destination,
        ?string $excludedDestination = null
    ): void {
        if (!File::isDirectory($source)) {
            return;
        }

        File::ensureDirectoryExists($destination);

        foreach (File::allFiles($source) as $file) {
            $target = $destination . DIRECTORY_SEPARATOR .
                substr($file->getPathname(), strlen($source) + 1);

            if (
                $excludedDestination &&
                str_starts_with(
                    $target,
                    $excludedDestination . DIRECTORY_SEPARATOR
                )
            ) {
                continue;
            }

            File::ensureDirectoryExists(dirname($target));
            File::copy($file->getPathname(), $target);
        }
    }
}
