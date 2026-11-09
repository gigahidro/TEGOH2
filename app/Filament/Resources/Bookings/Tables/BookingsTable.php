<?php

namespace App\Filament\Resources\Bookings\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_code')
                    ->label('Kode Sesi')
                    ->searchable()
                    ->copyable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('student.name')
                    ->label('Murid')
                    ->searchable(),
                TextColumn::make('tutor.user.name')
                    ->label('Tentor')
                    ->searchable(),
                TextColumn::make('subject_name')
                    ->label('Mata Pelajaran')
                    ->searchable(),
                TextColumn::make('scheduled_date')
                    ->label('Jadwal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('total_amount')
                    ->label('Total (Rp)')
                    ->numeric(thousandsSeparator: '.')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status Sesi')
                    ->badge()
                    ->colors([
                        'warning' => 'PAID',
                        'success' => 'COMPLETED',
                        'danger' => 'DISPUTED',
                        'gray' => fn ($state) => in_array($state, ['CANCELLED', 'PENDING_PAYMENT']),
                        'info' => fn ($state) => in_array($state, ['CONFIRMED_BY_TUTOR', 'IN_PROGRESS']),
                    ]),
                TextColumn::make('transaction.escrow_status')
                    ->label('Status Escrow')
                    ->badge()
                    ->colors([
                        'warning' => 'HELD',
                        'success' => 'DISBURSED',
                        'danger' => 'REFUNDED',
                    ]),
                TextColumn::make('created_at')
                    ->label('Dipesan')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make()->label('Detail'),
            ]);
    }
}
