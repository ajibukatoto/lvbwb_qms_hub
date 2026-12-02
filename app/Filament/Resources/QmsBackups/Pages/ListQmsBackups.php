<?php

namespace App\Filament\Resources\QmsBackups\Pages;

use App\Filament\Resources\QmsBackups\QmsBackupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListQmsBackups extends ListRecords
{
    protected static string $resource = QmsBackupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
