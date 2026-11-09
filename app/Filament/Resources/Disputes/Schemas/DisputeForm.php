<?php

namespace App\Filament\Resources\Disputes\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class DisputeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('status')
                    ->label('Status Sengketa')
                    ->options([
                        'OPEN' => 'OPEN (Perlu Ditindaklanjuti)',
                        'UNDER_REVIEW' => 'UNDER REVIEW (Dalam Investigasi)',
                        'RESOLVED_REFUND' => 'RESOLVED REFUND (Dana Dikembalikan ke Siswa)',
                        'RESOLVED_RELEASE' => 'RESOLVED RELEASE (Dana Dilepas ke Tentor)',
                        'REJECTED' => 'REJECTED (Komplain Ditolak)',
                    ])
                    ->required(),
                Textarea::make('reason')
                    ->label('Alasan Komplain Siswa')
                    ->columnSpanFull()
                    ->disabled(),
                Textarea::make('resolution_note')
                    ->label('Keputusan & Catatan Admin')
                    ->columnSpanFull(),
                DateTimePicker::make('resolved_at')
                    ->label('Waktu Selesai'),
            ]);
    }
}
