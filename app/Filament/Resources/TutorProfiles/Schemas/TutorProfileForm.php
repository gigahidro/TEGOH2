<?php

namespace App\Filament\Resources\TutorProfiles\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class TutorProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('university')
                    ->required(),
                TextInput::make('major')
                    ->required(),
                TextInput::make('semester')
                    ->required()
                    ->numeric(),
                TextInput::make('cv_url')
                    ->label('Path Dokumen CV')
                    ->columnSpanFull(),
                Textarea::make('bio')
                    ->columnSpanFull(),
                TextInput::make('hourly_rate')
                    ->required()
                    ->numeric(),
                Select::make('verification_status')
                    ->options([
                        'PENDING' => 'PENDING (Menunggu Verifikasi)',
                        'APPROVED' => 'APPROVED (Disetujui)',
                        'REJECTED' => 'REJECTED (Ditolak)',
                    ])
                    ->required()
                    ->default('PENDING'),
                Textarea::make('verification_note')
                    ->columnSpanFull(),
                DateTimePicker::make('verified_at'),
                TextInput::make('rating_avg')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total_reviews')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('wallet_balance')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
