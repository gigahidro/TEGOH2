<?php

namespace App\Filament\Resources\Users\Tables;

use App\Actions\Users\DeleteUserAction;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Pengguna')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('phone')
                    ->label('No. Telepon')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('role')
                    ->label('Peran')
                    ->badge()
                    ->colors([
                        'info' => 'STUDENT',
                        'success' => 'TUTOR',
                        'warning' => 'ADMIN',
                    ])
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'STUDENT' => 'Murid',
                        'TUTOR' => 'Tentor',
                        'ADMIN' => 'Admin',
                        default => $state ?? '-',
                    })
                    ->sortable()
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->colors([
                        'success' => 'ACTIVE',
                        'danger' => 'INACTIVE',
                        'warning' => 'SUSPENDED',
                    ])
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'ACTIVE' => 'Aktif',
                        'INACTIVE' => 'Nonaktif',
                        'SUSPENDED' => 'Ditangguhkan',
                        default => $state ?? '-',
                    })
                    ->sortable()
                    ->searchable(),
                TextColumn::make('wallet_balance')
                    ->label('Saldo Dompet')
                    ->money('IDR', locale: 'id')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('district.district_name')
                    ->label('Kecamatan')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Peran')
                    ->options([
                        'STUDENT' => 'Murid (Student)',
                        'TUTOR' => 'Tentor (Tutor)',
                        'ADMIN' => 'Admin',
                    ]),
                SelectFilter::make('status')
                    ->label('Status Akun')
                    ->options([
                        'ACTIVE' => 'Aktif',
                        'INACTIVE' => 'Nonaktif',
                        'SUSPENDED' => 'Ditangguhkan',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah'),
                DeleteAction::make()
                    ->label('Hapus')
                    ->color('danger')
                    ->visible(fn (User $record) => $record->id !== auth()->id())
                    ->requiresConfirmation()
                    ->modalHeading('Hapus Pengguna')
                    ->modalDescription('Apakah Anda yakin ingin menghapus pengguna ini beserta seluruh data terkait? Pengguna dengan transaksi bimbingan aktif tidak dapat dihapus.')
                    ->modalSubmitActionLabel('Ya, Hapus Pengguna')
                    ->action(function (User $record, DeleteUserAction $deleteUserAction) {
                        $currentAdmin = auth()->user();

                        if ($record->id === $currentAdmin?->id) {
                            Notification::make()
                                ->title('Tindakan Ditolak')
                                ->body('Anda tidak dapat menghapus akun Anda sendiri.')
                                ->danger()
                                ->send();
                            return;
                        }

                        if ($record->hasActiveBookings()) {
                            Notification::make()
                                ->title('User Tidak Dapat Dihapus')
                                ->body('User tidak dapat dihapus karena memiliki transaksi bimbingan aktif.')
                                ->danger()
                                ->send();
                            return;
                        }

                        try {
                            $deleteUserAction->execute($record, $currentAdmin);
                            Notification::make()
                                ->title('Pengguna Berhasil Dihapus')
                                ->body("Akun {$record->name} telah berhasil dihapus.")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Menghapus User')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Hapus Terpilih')
                        ->modalHeading('Hapus Pengguna Terpilih')
                        ->modalDescription('Apakah Anda yakin ingin menghapus seluruh pengguna yang dipilih? Pengguna dengan transaksi bimbingan aktif dan akun Anda sendiri akan otomatis dilewati.')
                        ->modalSubmitActionLabel('Ya, Hapus Terpilih')
                        ->action(function (Collection $records, DeleteUserAction $deleteUserAction) {
                            $currentAdmin = auth()->user();
                            $deletedCount = 0;
                            $skippedSelf = false;
                            $skippedActiveCount = 0;

                            foreach ($records as $record) {
                                if ($record->id === $currentAdmin?->id) {
                                    $skippedSelf = true;
                                    continue;
                                }

                                if ($record->hasActiveBookings()) {
                                    $skippedActiveCount++;
                                    continue;
                                }

                                try {
                                    $deleteUserAction->execute($record, $currentAdmin);
                                    $deletedCount++;
                                } catch (\Throwable $e) {
                                    report($e);
                                }
                            }

                            if ($deletedCount > 0) {
                                Notification::make()
                                    ->title("{$deletedCount} pengguna berhasil dihapus.")
                                    ->success()
                                    ->send();
                            }

                            if ($skippedSelf) {
                                Notification::make()
                                    ->title('Akun admin Anda sendiri tidak dihapus untuk keamanan.')
                                    ->warning()
                                    ->send();
                            }

                            if ($skippedActiveCount > 0) {
                                Notification::make()
                                    ->title("{$skippedActiveCount} user tidak dapat dihapus karena memiliki transaksi bimbingan aktif.")
                                    ->danger()
                                    ->send();
                            }
                        }),
                ]),
            ]);
    }
}
