<?php

namespace App\Filament\Resources\Payouts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class PayoutForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('status')
                    ->label('Status Payout')
                    ->options([
                        'PENDING' => 'PENDING',
                        'PROCESSING' => 'PROCESSING',
                        'COMPLETED' => 'COMPLETED (Sudah Ditransfer)',
                        'REJECTED' => 'REJECTED (Ditolak)',
                    ])
                    ->required(),
                TextInput::make('amount')
                    ->label('Nominal Payout')
                    ->prefix('Rp')
                    ->numeric()
                    ->required(),
                TextInput::make('bank_name')
                    ->label('Nama Bank')
                    ->required(),
                TextInput::make('bank_account_number')
                    ->label('Nomor Rekening')
                    ->required(),
                TextInput::make('bank_account_name')
                    ->label('Nama Pemilik Rekening')
                    ->required(),
                DateTimePicker::make('requested_at')
                    ->label('Waktu Permintaan')
                    ->disabled(),
                DateTimePicker::make('processed_at')
                    ->label('Waktu Diproses'),
                Textarea::make('rejection_note')
                    ->label('Catatan Penolakan / Keterangan')
                    ->columnSpanFull(),
            ]);
    }
}
