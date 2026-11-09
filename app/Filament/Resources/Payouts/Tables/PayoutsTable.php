<?php

namespace App\Filament\Resources\Payouts\Tables;

use App\Actions\Payouts\ProcessPayoutAction;
use App\Models\Payout;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PayoutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tutor.user.name')
                    ->label('Nama Tentor')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('amount')
                    ->label('Jumlah Payout (Rp)')
                    ->numeric(thousandsSeparator: '.')
                    ->sortable(),
                TextColumn::make('bank_name')
                    ->label('Bank')
                    ->badge()
                    ->color('info')
                    ->searchable(),
                TextColumn::make('bank_account_number')
                    ->label('No. Rekening')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('bank_account_name')
                    ->label('Atas Nama')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'warning' => 'PENDING',
                        'success' => 'COMPLETED',
                        'danger' => 'REJECTED',
                        'info' => 'PROCESSING',
                    ]),
                TextColumn::make('requested_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('processed_at')
                    ->label('Diproses')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui & Cairkan')
                    ->color('success')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (Payout $record) => $record->status === 'PENDING')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Pencairan Dana')
                    ->modalDescription('Pastikan dana telah ditransfer ke rekening tentor atau akan ditransfer via gateway.')
                    ->action(function (Payout $record, ProcessPayoutAction $action) {
                        try {
                            $action->execute($record, 'APPROVE');
                            Notification::make()
                                ->title('Payout Berhasil Disetujui')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Memproses Payout')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->color('danger')
                    ->icon('heroicon-o-x-circle')
                    ->visible(fn (Payout $record) => $record->status === 'PENDING')
                    ->form([
                        \Filament\Forms\Components\Textarea::make('rejection_note')
                            ->label('Alasan Penolakan')
                            ->required(),
                    ])
                    ->action(function (Payout $record, array $data, ProcessPayoutAction $action) {
                        try {
                            $action->execute($record, 'REJECT', $data['rejection_note'] ?? null);
                            Notification::make()
                                ->title('Payout Ditolak')
                                ->warning()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Memproses')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make()->label('Detail'),
            ]);
    }
}
