<?php

namespace App\Filament\Resources\Bookings\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('booking_code')
                    ->label('Kode Booking')
                    ->disabled(),
                Select::make('status')
                    ->label('Status Sesi')
                    ->options([
                        'PENDING_PAYMENT' => 'PENDING PAYMENT',
                        'PAID' => 'PAID (Dana di Escrow)',
                        'CONFIRMED_BY_TUTOR' => 'CONFIRMED BY TUTOR',
                        'IN_PROGRESS' => 'IN PROGRESS (Sedang Berjalan)',
                        'COMPLETED' => 'COMPLETED (Selesai)',
                        'CANCELLED' => 'CANCELLED (Dibatalkan)',
                        'DISPUTED' => 'DISPUTED (Dalam Sengketa)',
                    ])
                    ->required(),
                TextInput::make('subject_name')
                    ->label('Mata Pelajaran')
                    ->required(),
                DatePicker::make('scheduled_date')
                    ->label('Tanggal Sesi')
                    ->required(),
                TextInput::make('start_time')
                    ->label('Waktu Mulai')
                    ->required(),
                TextInput::make('end_time')
                    ->label('Waktu Selesai')
                    ->required(),
                TextInput::make('total_amount')
                    ->label('Total Biaya')
                    ->numeric()
                    ->prefix('Rp')
                    ->required(),
                TextInput::make('platform_fee')
                    ->label('Komisi Platform')
                    ->numeric()
                    ->prefix('Rp')
                    ->required(),
                TextInput::make('tutor_earnings')
                    ->label('Honor Tentor')
                    ->numeric()
                    ->prefix('Rp')
                    ->required(),
                TextInput::make('checkin_pin')
                    ->label('PIN Check-in Siswa')
                    ->disabled(),
                Textarea::make('learning_address')
                    ->label('Alamat Belajar')
                    ->columnSpanFull(),
                Textarea::make('address_notes')
                    ->label('Patokan Lokasi')
                    ->columnSpanFull(),
            ]);
    }
}
