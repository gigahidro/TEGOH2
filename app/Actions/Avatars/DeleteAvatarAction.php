<?php

namespace App\Actions\Avatars;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

class DeleteAvatarAction
{
    public function execute(User $user): void
    {
        if ($user->avatar_url) {
            $disk = config('filesystems.default', 'public');
            if (Storage::disk($disk)->exists($user->avatar_url)) {
                Storage::disk($disk)->delete($user->avatar_url);
            }
            $user->update(['avatar_url' => null]);
        }
    }
}
