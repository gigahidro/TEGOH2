<?php

namespace App\Filament\Resources\Disputes\Tables;

use App\Actions\Disputes\ResolveDisputeAction;
use App\Models\Dispute;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DisputesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking.booking_code')
                    ->label('Kode Sesi')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('booking.student.name')
                    ->label('Nama Murid')
                    ->searchable(),
                TextColumn::make('booking.tutor.user.name')
                    ->label('Nama Tentor')
                    ->searchable(),
                TextColumn::make('booking.total_amount')
                    ->label('Dana Tertahan (Rp)')
                    ->numeric(thousandsSeparator: '.')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status Sengketa')
                    ->badge()
                    ->colors([
                        'danger' => fn ($state) => in_array($state, ['OPEN', 'UNDER_REVIEW']),
                        'warning' => 'RESOLVED_REFUND',
                        'success' => 'RESOLVED_RELEASE',
                    ]),
                TextColumn::make('reason')
                    ->label('Alasan Komplain')
                    ->limit(45)
                    ->tooltip(fn (Dispute $record) => $record->reason),
                TextColumn::make('created_at')
                    ->label('Dilaporkan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('refund')
                    ->label('Kembalikan Dana (Refund)')
                    ->color('warning')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->visible(fn (Dispute $record) => in_array($record->status, ['OPEN', 'UNDER_REVIEW']))
                    ->requiresConfirmation()
                    ->modalHeading('Refund Dana ke Siswa')
                    ->modalDescription('Apakah Anda yakin ingin membatalkan pesanan dan mengembalikan dana escrow kepada siswa?')
                    ->form([
                        \Filament\Forms\Components\Textarea::make('resolution_note')
                            ->label('Catatan Penyelesaian')
                            ->placeholder('Contoh: Tentor berhalangan hadir, dana dikembalikan penuh ke saldo siswa.')
                            ->required(),
                    ])
                    ->action(function (Dispute $record, array $data, ResolveDisputeAction $action) {
                        try {
                            $admin = auth()->user();
                            $action->execute($record, 'REFUND', $admin, $data['resolution_note'] ?? null);
                            Notification::make()
                                ->title('Sengketa Diselesaikan: Dana Di-Refund ke Siswa')
                                ->warning()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Menyelesaikan Sengketa')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('release')
                    ->label('Lepas Dana ke Tentor')
                    ->color('success')
                    ->icon('heroicon-o-check-badge')
                    ->visible(fn (Dispute $record) => in_array($record->status, ['OPEN', 'UNDER_REVIEW']))
                    ->requiresConfirmation()
                    ->modalHeading('Rilis Dana ke Tentor')
                    ->modalDescription('Apakah Anda yakin komplain siswa tidak terbukti dan dana escrow layak dirilis ke dompet tentor?')
                    ->form([
                        \Filament\Forms\Components\Textarea::make('resolution_note')
                            ->label('Catatan Penyelesaian')
                            ->placeholder('Contoh: Bukti kehadiran tentor valid, dana dirilis ke tentor.')
                            ->required(),
                    ])
                    ->action(function (Dispute $record, array $data, ResolveDisputeAction $action) {
                        try {
                            $admin = auth()->user();
                            $action->execute($record, 'RELEASE', $admin, $data['resolution_note'] ?? null);
                            Notification::make()
                                ->title('Sengketa Diselesaikan: Dana Dirilis ke Tentor')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Menyelesaikan Sengketa')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make()->label('Detail'),
            ]);
    }
}
