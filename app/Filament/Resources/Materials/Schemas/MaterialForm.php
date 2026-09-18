<?php

namespace App\Filament\Resources\Materials\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class MaterialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('uploaded_by')
                    ->required(),
                TextInput::make('subject_name')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                TextInput::make('category')
                    ->required(),
                TextInput::make('education_level')
                    ->required()
                    ->default('SMA'),
                Textarea::make('description')
                    ->columnSpanFull(),
                Textarea::make('storage_key')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('file_type')
                    ->required(),
                TextInput::make('file_size_kb')
                    ->numeric(),
                TextInput::make('download_count')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
