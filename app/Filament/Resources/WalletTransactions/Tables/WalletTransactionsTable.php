<?php

namespace App\Filament\Resources\WalletTransactions\Tables;

use App\Actions\Wallet\ProcessTopUpAction;
use App\Actions\Wallet\ProcessWithdrawAction;
use App\Models\WalletTransaction;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WalletTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (WalletTransaction $record) => $record->user?->role === 'TUTOR' ? 'Tentor' : 'Siswa'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'TOP_UP' => 'Deposit (Top Up)',
                        'WITHDRAWAL' => 'Tarik Saldo',
                        'BOOKING_PAYMENT' => 'Bayar Sesi',
                        'BOOKING_REFUND' => 'Refund Sesi',
                        'TUTOR_EARNING' => 'Honor Mengajar',
                        'TUTOR_COMPENSATION' => 'Kompensasi',
                        default => $state,
                    })
                    ->colors([
                        'info' => 'TOP_UP',
                        'warning' => 'WITHDRAWAL',
                        'danger' => 'BOOKING_PAYMENT',
                        'success' => fn ($state) => in_array($state, ['BOOKING_REFUND', 'TUTOR_EARNING', 'TUTOR_COMPENSATION']),
                    ]),
                TextColumn::make('amount')
                    ->label('Nominal (Rp)')
                    ->numeric(thousandsSeparator: '.')
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('payment_method')
                    ->label('Metode')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                ImageColumn::make('proof_url')
                    ->label('Bukti Transfer')
                    ->disk(config('filesystems.default', 'public'))
                    ->visibility('public')
                    ->square()
                    ->defaultImageUrl(null),
                TextColumn::make('bank_account_number')
                    ->label('Rekening / Pengirim')
                    ->formatStateUsing(function (WalletTransaction $record) {
                        if (!$record->bank_name && !$record->bank_account_number) {
                            return '-';
                        }
                        return ($record->bank_name ?? '') . ' ' . ($record->bank_account_number ?? '') . ($record->bank_account_name ? ' (' . $record->bank_account_name . ')' : '');
                    })
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'warning' => 'PENDING',
                        'success' => 'COMPLETED',
                        'danger' => 'REJECTED',
                        'gray' => 'CANCELLED',
                    ]),
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis Transaksi')
                    ->options([
                        'TOP_UP' => 'Deposit (Top Up)',
                        'WITHDRAWAL' => 'Tarik Saldo',
                        'BOOKING_PAYMENT' => 'Bayar Sesi',
                        'BOOKING_REFUND' => 'Refund Sesi',
                        'TUTOR_EARNING' => 'Honor Mengajar',
                    ]),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'PENDING' => 'Menunggu Verifikasi (Pending)',
                        'COMPLETED' => 'Selesai / Berhasil',
                        'REJECTED' => 'Ditolak',
                    ]),
            ])
            ->recordActions([
                // ACTION: Setujui Deposit Top Up
                Action::make('approve_topup')
                    ->label('Setujui Deposit')
                    ->color('success')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (WalletTransaction $record) => $record->type === 'TOP_UP' && $record->status === 'PENDING')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Persetujuan Deposit')
                    ->modalDescription(fn (WalletTransaction $record) => 'Pastikan dana transfer sebesar Rp ' . number_format($record->amount, 0, ',', '.') . ' telah masuk ke rekening TEGOH. Saldo murid akan otomatis bertambah.')
                    ->action(function (WalletTransaction $record, ProcessTopUpAction $action) {
                        try {
                            $action->execute($record, 'APPROVE', auth()->user());
                            Notification::make()
                                ->title('Top Up Berhasil Disetujui')
                                ->body('Saldo murid telah ditambahkan sebesar Rp ' . number_format($record->amount, 0, ',', '.'))
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Memproses Top Up')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                // ACTION: Tolak Deposit Top Up
                Action::make('reject_topup')
                    ->label('Tolak Deposit')
                    ->color('danger')
                    ->icon('heroicon-o-x-circle')
                    ->visible(fn (WalletTransaction $record) => $record->type === 'TOP_UP' && $record->status === 'PENDING')
                    ->form([
                        Textarea::make('rejection_note')
                            ->label('Alasan Penolakan')
                            ->placeholder('Contoh: Bukti transfer buram atau dana belum terverifikasi di mutasi bank.')
                            ->required(),
                    ])
                    ->action(function (WalletTransaction $record, array $data, ProcessTopUpAction $action) {
                        try {
                            $action->execute($record, 'REJECT', auth()->user(), $data['rejection_note'] ?? null);
                            Notification::make()
                                ->title('Top Up Ditolak')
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

                // ACTION: Selesaikan Penarikan Dana (Withdraw)
                Action::make('approve_withdraw')
                    ->label('Setujui & Selesaikan Tarik')
                    ->color('success')
                    ->icon('heroicon-o-check')
                    ->visible(fn (WalletTransaction $record) => $record->type === 'WITHDRAWAL' && $record->status === 'PENDING')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Pencairan Dana Murid/Tentor')
                    ->modalDescription(fn (WalletTransaction $record) => 'Pastikan dana sebesar Rp ' . number_format($record->amount, 0, ',', '.') . ' telah berhasil ditransfer ke rekening ' . $record->bank_name . ' ' . $record->bank_account_number . ' a.n ' . $record->bank_account_name . '.')
                    ->action(function (WalletTransaction $record, ProcessWithdrawAction $action) {
                        try {
                            $action->execute($record, 'APPROVE', auth()->user());
                            Notification::make()
                                ->title('Penarikan Dana Selesai')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Memproses')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                // ACTION: Tolak Penarikan Dana (Withdraw) & Kembalikan Saldo
                Action::make('reject_withdraw')
                    ->label('Tolak Tarik (Refund Saldo)')
                    ->color('danger')
                    ->icon('heroicon-o-x-mark')
                    ->visible(fn (WalletTransaction $record) => $record->type === 'WITHDRAWAL' && $record->status === 'PENDING')
                    ->form([
                        Textarea::make('rejection_note')
                            ->label('Alasan Penolakan Penarikan')
                            ->placeholder('Contoh: Nomor rekening tidak cocok dengan nama pemilik rekening.')
                            ->required(),
                    ])
                    ->action(function (WalletTransaction $record, array $data, ProcessWithdrawAction $action) {
                        try {
                            $action->execute($record, 'REJECT', auth()->user(), $data['rejection_note'] ?? null);
                            Notification::make()
                                ->title('Penarikan Ditolak & Saldo Dikembalikan')
                                ->body('Saldo sebesar Rp ' . number_format($record->amount, 0, ',', '.') . ' telah dikembalikan ke dompet pengguna.')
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
            ]);
    }
}
