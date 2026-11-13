<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Pengguna')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Alamat Email')
                    ->email()
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Nomor Telepon')
                    ->tel()
                    ->maxLength(50),
                Select::make('role')
                    ->label('Peran')
                    ->options([
                        'STUDENT' => 'Murid (Student)',
                        'TUTOR' => 'Tentor (Tutor)',
                        'ADMIN' => 'Admin',
                    ])
                    ->required()
                    ->default('STUDENT'),
                Select::make('status')
                    ->label('Status Akun')
                    ->options([
                        'ACTIVE' => 'Aktif',
                        'INACTIVE' => 'Nonaktif',
                        'SUSPENDED' => 'Ditangguhkan',
                    ])
                    ->required()
                    ->default('ACTIVE'),
                Textarea::make('avatar_url')
                    ->label('Avatar URL / Path')
                    ->columnSpanFull(),
                TextInput::make('google_id')
                    ->label('Google ID'),
                DateTimePicker::make('email_verified_at')
                    ->label('Waktu Verifikasi Email'),
                TextInput::make('password')
                    ->label('Kata Sandi')
                    ->password()
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->required(fn (string $operation): bool => $operation === 'create'),
            ]);
    }
}
