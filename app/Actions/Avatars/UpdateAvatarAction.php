<?php

namespace App\Actions\Avatars;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class UpdateAvatarAction
{
    public function execute(User $user, UploadedFile $file): string
    {
        // 1. Hapus avatar lama jika ada di storage public & cloud
        if ($user->avatar_url) {
            if (Storage::disk('public')->exists($user->avatar_url)) {
                Storage::disk('public')->delete($user->avatar_url);
            }
            if (config('filesystems.default') === 'r2') {
                try {
                    if (Storage::disk('r2')->exists($user->avatar_url)) {
                        Storage::disk('r2')->delete($user->avatar_url);
                    }
                } catch (\Throwable $e) {}
            }
        }

        // 2. Decode dan resize 400x400 cover, compress ke WebP (quality 80)
        $manager = ImageManager::usingDriver(Driver::class);
        $encoded = $manager
            ->decodePath($file->getRealPath())
            ->cover(400, 400)
            ->encodeUsingFileExtension('webp', quality: 80);

        // 3. Generate filename unik di direktori avatars
        $filename = 'avatars/' . Str::uuid() . '.webp';

        // 4. Simpan ke local public storage agar dapat di-serve instan via https://tegoh.id/storage/...
        Storage::disk('public')->put($filename, (string) $encoded);

        // Backup ke R2 jika konfigurasi R2 aktif
        if (config('filesystems.default') === 'r2') {
            try {
                Storage::disk('r2')->put($filename, (string) $encoded);
            } catch (\Throwable $e) {}
        }

        // 5. Update kolom avatar_url di user
        $user->update(['avatar_url' => $filename]);

        return $filename;
    }
}
