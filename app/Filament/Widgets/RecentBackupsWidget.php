<?php

namespace App\Filament\Widgets;

use App\Models\Backup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentBackupsWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent Backups')
            ->query(
                fn (): Builder => Backup::query()
                    ->with('product')
                    ->where('status', 'stored')
                    ->orderByDesc('created_at')
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('product.name')
                    ->label('Product')
                    ->weight('bold'),

                TextColumn::make('original_filename')
                    ->label('File')
                    ->limit(45),

                TextColumn::make('formatted_size')
                    ->label('Size'),

                TextColumn::make('status')
                    ->badge()
                    ->color('success'),

                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->since(),
            ])
            ->paginated(false);
    }
}
