<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role === 'STUDENT';
    }

    protected function prepareForValidation(): void
    {
        if (empty($this->gmaps_link) && !empty($this->latitude) && !empty($this->longitude)) {
            $this->merge([
                'gmaps_link' => "https://www.google.com/maps?q={$this->latitude},{$this->longitude}",
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'tutor_id' => ['required', 'string', 'exists:tutor_profiles,id'],
            'district_id' => ['required', 'integer', 'exists:coverage_districts,id'],
            'subject_name' => ['required', 'string', 'max:100'],
            'learning_address' => ['required', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'gmaps_link' => [
                'required',
                'string',
                'regex:/^https?:\\/\\/(www\\.)?(google\\.com\\/maps|maps\\.google\\.com|maps\\.app\\.goo\\.gl|goo\\.gl\\/maps)(\\/|\\?).+$/',
            ],
            'address_notes' => ['nullable', 'string', 'max:500'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:4'],
        ];
    }

    public function messages(): array
    {
        return [
            'tutor_id.required' => 'Tentor wajib dipilih.',
            'tutor_id.exists' => 'Profil tentor tidak ditemukan.',
            'district_id.required' => 'Kecamatan wajib dipilih.',
            'district_id.exists' => 'Kecamatan tidak terdaftar dalam jangkauan.',
            'subject_name.required' => 'Mata pelajaran wajib dipilih.',
            'learning_address.required' => 'Alamat lengkap bimbingan belajar wajib diisi.',
            'gmaps_link.required' => 'Tautan Google Maps wajib disertakan.',
            'gmaps_link.regex' => 'Format tautan Google Maps tidak valid (contoh: https://maps.app.goo.gl/... atau https://maps.google.com/...).',
            'scheduled_date.required' => 'Tanggal bimbingan wajib dipilih.',
            'scheduled_date.after_or_equal' => 'Tanggal bimbingan minimal hari ini.',
            'start_time.required' => 'Jam mulai bimbingan wajib diisi.',
            'start_time.date_format' => 'Format jam mulai tidak valid (HH:MM).',
            'duration_hours.required' => 'Durasi bimbingan wajib ditentukan.',
            'duration_hours.min' => 'Durasi minimal adalah 1 jam.',
            'duration_hours.max' => 'Durasi maksimal adalah 4 jam per sesi.',
        ];
    }
}
