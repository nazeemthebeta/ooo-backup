<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Product Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set) =>
                                $set('slug', \Illuminate\Support\Str::slug($state))
                            ),

                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Select::make('source_type')
                            ->required()
                            ->default('generic')
                            ->options([
                                'pos'     => 'Point of Sale (POS)',
                                'generic' => 'Generic',
                                'api'     => 'API / Custom',
                            ])
                            ->native(false),

                        Toggle::make('is_active')
                            ->default(true)
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('API Token')
                    ->description('This token is used by the product to authenticate backup uploads. Keep it secret.')
                    ->schema([
                        Placeholder::make('api_token')
                            ->label('Token (auto-generated on creation)')
                            ->content(fn ($record) => $record?->api_token ?? '— will be generated automatically —'),
                    ])
                    ->visibleOn('edit'),

                Section::make('Backup Configuration')
                    ->relationship('configuration')
                    ->columns(2)
                    ->schema([
                        TextInput::make('retention_count')
                            ->label('Backups to retain')
                            ->helperText('Older backups beyond this count will be deleted automatically.')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(1000)
                            ->default(10),

                        TextInput::make('max_upload_size_mb')
                            ->label('Max upload size (MB)')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->default(512),

                        Toggle::make('compress_uploads')
                            ->label('Auto-compress uncompressed uploads')
                            ->default(true),

                        Toggle::make('enabled')
                            ->label('Accept backups')
                            ->default(true),
                    ]),
            ]);
    }
}
