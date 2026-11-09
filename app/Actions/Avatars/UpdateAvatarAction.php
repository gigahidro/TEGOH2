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
        $disk = config('filesystems.default', 'public');

        // 1. Hapus avatar lama jika ada di disk
        if ($user->avatar_url && Storage::disk($disk)->exists($user->avatar_url)) {
            Storage::disk($disk)->delete($user->avatar_url);
        }

        // 2. Decode dan resize 400x400 cover, compress ke WebP (quality 80)
        $manager = ImageManager::usingDriver(Driver::class);
        $encoded = $manager
            ->decodePath($file->getRealPath())
            ->cover(400, 400)
            ->encodeUsingFileExtension('webp', quality: 80);

        // 3. Generate filename unik di direktori avatars
        $filename = 'avatars/' . Str::uuid() . '.webp';

        // 4. Simpan ke storage disk
        Storage::disk($disk)->put($filename, (string) $encoded);

        // 5. Update kolom avatar_url di user
        $user->update(['avatar_url' => $filename]);

        return $filename;
    }
}
