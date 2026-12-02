<?php

namespace App\Console\Commands;

use App\Services\QmsBackupService;
use Illuminate\Console\Command;
use Throwable;

class CreateQmsBackup extends Command
{
    protected $signature = 'qms:backup';

    protected $description = 'Create a full LVBWB QMS database and files backup';

    public function handle(QmsBackupService $service): int
    {
        try {
            $backup = $service->create();

            $this->info('QMS backup completed successfully.');

            $this->line('Reference: ' . $backup->backup_reference);
            $this->line('File: ' . $backup->file_name);
            $this->line('Size: ' . number_format($backup->file_size) . ' bytes');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);

            $this->error('Backup failed: ' . $exception->getMessage());

            return self::FAILURE;
        }
    }
}
