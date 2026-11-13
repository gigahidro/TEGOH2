<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\Users\DeleteUserAction;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->label('Hapus Pengguna')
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

                        $this->redirect(UserResource::getUrl('index'));
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal Menghapus User')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
