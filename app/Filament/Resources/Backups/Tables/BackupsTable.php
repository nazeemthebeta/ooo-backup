<?php

namespace App\Filament\Resources\Backups\Tables;

use App\Models\Backup;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class BackupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')
                    ->label('Product')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('original_filename')
                    ->label('File')
                    ->searchable()
                    ->limit(40),

                TextColumn::make('formatted_size')
                    ->label('Size')
                    ->sortable(query: fn ($query, $direction) =>
                        $query->orderBy('size_bytes', $direction)
                    ),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'stored'    => 'success',
                        'uploading' => 'warning',
                        'failed'    => 'danger',
                        'deleted'   => 'gray',
                        default     => 'gray',
                    }),

                TextColumn::make('checksum')
                    ->label('SHA-256')
                    ->limit(16)
                    ->tooltip(fn ($state) => $state)
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('product')
                    ->relationship('product', 'name'),

                SelectFilter::make('status')
                    ->options([
                        'stored'    => 'Stored',
                        'uploading' => 'Uploading',
                        'failed'    => 'Failed',
                        'deleted'   => 'Deleted',
                    ]),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Download')
                    ->icon(Heroicon::OutlinedArrowDownTray ?? 'heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn (Backup $record) => route('admin.backups.download', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Backup $record) => $record->status === 'stored'),

                Action::make('delete_file')
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Backup $record) {
                        $record->deleteFromStorage();
                        Notification::make()
                            ->title('Backup deleted from storage.')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Backup $record) => $record->status === 'stored'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_delete_files')
                        ->label('Delete from storage')
                        ->requiresConfirmation()
                        ->action(function (Collection $records) {
                            $records->each->deleteFromStorage();
                            Notification::make()
                                ->title('Selected backups deleted from storage.')
                                ->success()
                                ->send();
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
