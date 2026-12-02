<?php

namespace App\Filament\Resources\QmsBackups\Pages;

use App\Filament\Resources\QmsBackups\QmsBackupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditQmsBackup extends EditRecord
{
    protected static string $resource = QmsBackupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
