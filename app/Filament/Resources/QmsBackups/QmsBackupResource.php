<?php

namespace App\Filament\Resources\QmsBackups;

use App\Filament\Resources\QmsBackups\Pages\ListQmsBackups;
use App\Models\QmsBackup;
use App\Services\QmsBackupService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use UnitEnum;
use Throwable;

class QmsBackupResource extends Resource
{
    protected static ?string $model = QmsBackup::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-circle-stack';

    protected static string|UnitEnum|null $navigationGroup = 'QMS';

    protected static ?string $navigationLabel = 'Backup & Recovery';

    protected static ?int $navigationSort = 160;

    /**
     * Determine whether the user can view backup records.
     */
    public static function canViewAny(): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        $isSuperAdmin = Role::query()
            ->where('name', 'Super Admin')
            ->whereHas('users', function ($query) use ($user) {
                $query->where('model_id', auth::id())
                    ->where('model_type', get_class($user));
            })
            ->exists();

        if ($isSuperAdmin) {
            return true;
        }

        return Gate::allows('backups.view');
    }

    /**
     * Backup resource form.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    /**
     * Backup records table.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->headerActions([
                Action::make('createBackup')
                    ->label('Create Full Backup')
                    ->icon('heroicon-o-cloud-arrow-down')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Create QMS Backup')
                    ->modalDescription(
                        'This will create a backup of the database and stored files.'
                    )
                    ->action(function (): void {
                        try {
                            $backup = app(QmsBackupService::class)->create();

                            Notification::make()
                                ->title('Backup completed successfully')
                                ->body($backup->backup_reference)
                                ->success()
                                ->send();

                        } catch (Throwable $exception) {
                            report($exception);

                            Notification::make()
                                ->title('Backup failed')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])

            ->columns([
                Tables\Columns\TextColumn::make('backup_reference')
                    ->label('Backup Reference')
                    ->searchable(),

                Tables\Columns\TextColumn::make('file_name')
                    ->label('File Name')
                    ->searchable(),

                Tables\Columns\TextColumn::make('backup_type')
                    ->badge(),

                Tables\Columns\TextColumn::make('file_size')
                    ->label('Size')
                    ->formatStateUsing(
                        fn ($state): string =>
                            number_format(((int) $state) / 1048576, 2) . ' MB'
                    ),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'processing' => 'warning',
                        'failed' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Created By')
                    ->default('System'),

                Tables\Columns\TextColumn::make('completed_at')
                    ->label('Completed At')
                    ->dateTime()
                    ->sortable(),
            ])

            ->defaultSort('created_at', 'desc')

            ->recordActions([
                Action::make('verify')
                    ->label('Verify Integrity')
                    ->icon('heroicon-o-shield-check')
                    ->color('info')
                    ->action(function (QmsBackup $record): void {

                        $path = storage_path(
                            'app/private/' . $record->file_path
                        );

                        if (!is_file($path) || !$record->checksum) {
                            Notification::make()
                                ->title('Backup file unavailable')
                                ->danger()
                                ->send();

                            return;
                        }

                        $actualChecksum = hash_file('sha256', $path);

                        $valid = $actualChecksum !== false
                            && hash_equals(
                                $record->checksum,
                                $actualChecksum
                            );

                        Notification::make()
                            ->title(
                                $valid
                                    ? 'Backup integrity verified'
                                    : 'Backup integrity check failed'
                            )
                            ->color($valid ? 'success' : 'danger')
                            ->send();
                    }),
            ]);
    }

    /**
     * Resource pages.
     */
    public static function getPages(): array
    {
        return [
            'index' => ListQmsBackups::route('/'),
        ];
    }
}
