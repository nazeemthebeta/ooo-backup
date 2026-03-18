<?php

namespace App\Filament\Resources\Backups\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class BackupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->relationship('product', 'name')
                    ->required(),
                TextInput::make('filename')
                    ->required(),
                TextInput::make('original_filename')
                    ->required(),
                TextInput::make('disk')
                    ->required()
                    ->default('r2'),
                TextInput::make('path')
                    ->required(),
                TextInput::make('size_bytes')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('checksum'),
                TextInput::make('status')
                    ->required()
                    ->default('stored'),
                Textarea::make('metadata')
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
