<?php

namespace App\Services;

use App\Models\QmsBackup;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;
use Throwable;

class QmsBackupService
{
    public function create(): QmsBackup
    {
        $reference = 'QMS-BKP-' . now()->format('Ymd-His')
            . '-' . Str::upper(Str::random(5));

        $fileName = $reference . '.zip';

        $backupDirectory = storage_path('app/private/backups');

        File::ensureDirectoryExists($backupDirectory);

        $relativePath = 'backups/' . $fileName;
        $absolutePath = $backupDirectory . DIRECTORY_SEPARATOR . $fileName;

        $backup = QmsBackup::create([
            'backup_reference' => $reference,
            'file_name' => $fileName,
            'file_path' => $relativePath,
            'backup_type' => 'full',
            'status' => 'processing',
            'created_by' => Auth::id(),
        ]);

        try {
            $databaseDump = $this->createDatabaseDump();

            $zip = new ZipArchive();

            if ($zip->open($absolutePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to create backup ZIP archive.');
            }

            $zip->addFromString('database/database.sql', $databaseDump);

            $this->addDirectoryToZip(
                $zip,
                storage_path('app/private'),
                'storage/private',
                [
                    storage_path('app/private/backups'),
                ]
            );

            $this->addDirectoryToZip(
                $zip,
                storage_path('app/public'),
                'storage/public'
            );

            $zip->close();

            if (!File::exists($absolutePath)) {
                throw new RuntimeException('Backup archive was not created.');
            }

            $backup->update([
                'file_size' => File::size($absolutePath),
                'checksum' => hash_file('sha256', $absolutePath),
                'status' => 'completed',
                'completed_at' => now(),
                'remarks' => 'Database and storage files backed up successfully.',
            ]);

            return $backup;
        } catch (Throwable $exception) {
            if (File::exists($absolutePath)) {
                File::delete($absolutePath);
            }

            $backup->update([
                'status' => 'failed',
                'remarks' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    protected function createDatabaseDump(): string
    {
        $connection = config('database.default');
        $databaseConfig = config("database.connections.{$connection}");

        if (($databaseConfig['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException(
                'This backup service currently supports MySQL/MariaDB only.'
            );
        }

        $host = $databaseConfig['host'] ?? '127.0.0.1';
        $port = (string) ($databaseConfig['port'] ?? '3306');
        $database = $databaseConfig['database'] ?? '';
        $username = $databaseConfig['username'] ?? '';
        $password = $databaseConfig['password'] ?? '';

        if ($database === '') {
            throw new RuntimeException('Database name is not configured.');
        }

        $command = new Process([
            'mysqldump',
            '--host=' . $host,
            '--port=' . $port,
            '--user=' . $username,
            '--single-transaction',
            '--routines',
            '--triggers',
            '--default-character-set=utf8mb4',
            $database,
        ]);

        $command->setEnv([
            'MYSQL_PWD' => $password,
        ]);

        $command->setTimeout(600);
        $command->run();

        if (!$command->isSuccessful()) {
            throw new RuntimeException(
                'Database backup failed: ' . $command->getErrorOutput()
            );
        }

        return $command->getOutput();
    }

    protected function addDirectoryToZip(
        ZipArchive $zip,
        string $directory,
        string $archivePrefix,
        array $excludedDirectories = []
    ): void {
        if (!File::isDirectory($directory)) {
            return;
        }

        $files = File::allFiles($directory);

        foreach ($files as $file) {
            $absolutePath = $file->getPathname();

            foreach ($excludedDirectories as $excluded) {
                if (
                    $absolutePath === $excluded ||
                    str_starts_with(
                        $absolutePath,
                        $excluded . DIRECTORY_SEPARATOR
                    )
                ) {
                    continue 2;
                }
            }

            $relativePath = str_replace(
                '\\',
                '/',
                Str::after($absolutePath, $directory . DIRECTORY_SEPARATOR)
            );

            $zip->addFile(
                $absolutePath,
                $archivePrefix . '/' . $relativePath
            );
        }
    }
}
