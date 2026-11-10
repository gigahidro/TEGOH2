<?php

namespace App\Actions\Avatars;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

class DeleteAvatarAction
{
    public function execute(User $user): void
    {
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
            $user->update(['avatar_url' => null]);
        }
    }
}
