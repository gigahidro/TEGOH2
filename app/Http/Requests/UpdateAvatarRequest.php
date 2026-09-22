<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'avatar' => [
                'required',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:5120', // Max 5MB
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'avatar.required' => 'File foto profil wajib diunggah.',
            'avatar.image'    => 'File harus berupa gambar.',
            'avatar.mimes'    => 'Format gambar harus jpeg, png, jpg, atau webp.',
            'avatar.max'      => 'Ukuran gambar maksimal 5MB.',
        ];
    }
}
