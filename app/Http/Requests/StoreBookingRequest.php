<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class StoreBookingRequest extends FormRequest
{
    /**
     * Titik koordinat pusat kecamatan di Soloraya beserta radius toleransi wajar (km).
     */
    private const DISTRICT_CENTERS = [
        'Colomadu' => ['lat' => -7.5333, 'lng' => 110.7633, 'radius_km' => 14],
        'Jaten (Palur)' => ['lat' => -7.5760, 'lng' => 110.8860, 'radius_km' => 14],
        'Karanganyar Kota' => ['lat' => -7.5970, 'lng' => 110.9520, 'radius_km' => 15],
        'Kartasura' => ['lat' => -7.5510, 'lng' => 110.7420, 'radius_km' => 14],
        'Grogol (Solo Baru)' => ['lat' => -7.6010, 'lng' => 110.8180, 'radius_km' => 14],
        'Sukoharjo Kota' => ['lat' => -7.6840, 'lng' => 110.8430, 'radius_km' => 15],
        'Banjarsari' => ['lat' => -7.5450, 'lng' => 110.8210, 'radius_km' => 12],
        'Jebres' => ['lat' => -7.5620, 'lng' => 110.8520, 'radius_km' => 12],
        'Laweyan' => ['lat' => -7.5650, 'lng' => 110.7960, 'radius_km' => 12],
        'Pasar Kliwon' => ['lat' => -7.5780, 'lng' => 110.8350, 'radius_km' => 12],
        'Serengan' => ['lat' => -7.5850, 'lng' => 110.8160, 'radius_km' => 12],
    ];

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
            'district_id' => [
                'required',
                'integer',
                'exists:coverage_districts,id',
                function ($attribute, $value, $fail) {
                    $tutorId = $this->input('tutor_id');
                    if ($tutorId) {
                        $hasAnyCoverage = DB::table('tutor_coverage_areas')
                            ->where('tutor_id', $tutorId)
                            ->exists();

                        if ($hasAnyCoverage) {
                            $isCovered = DB::table('tutor_coverage_areas')
                                ->where('tutor_id', $tutorId)
                                ->where('district_id', $value)
                                ->exists();

                            if (!$isCovered) {
                                $fail('Tentor ini tidak melayani bimbingan belajar di kecamatan yang Anda pilih.');
                            }
                        }
                    }
                },
            ],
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

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $date = $this->input('scheduled_date');
            $time = $this->input('start_time');

            if ($date && $time) {
                try {
                    $scheduledDateTime = Carbon::parse("{$date} {$time}");
                    if ($scheduledDateTime->lte(now()->addMinutes(60))) {
                        $validator->errors()->add(
                            'start_time',
                            'Jadwal bimbingan minimal 1 jam dari waktu pemesanan saat ini agar tentor dapat mempersiapkan perjalanan.'
                        );
                    }
                } catch (\Throwable $e) {
                    // Handled by date and date_format rules
                }
            }

            $districtId = $this->input('district_id');
            $lat = $this->input('latitude');
            $lng = $this->input('longitude');

            if ($districtId && !empty($lat) && !empty($lng)) {
                $district = DB::table('coverage_districts')
                    ->where('id', $districtId)
                    ->first();

                if ($district && isset(self::DISTRICT_CENTERS[$district->district_name])) {
                    $center = self::DISTRICT_CENTERS[$district->district_name];
                    $distKm = $this->calculateHaversineKm((float) $lat, (float) $lng, $center['lat'], $center['lng']);

                    if ($distKm > $center['radius_km']) {
                        $validator->errors()->add(
                            'latitude',
                            "Titik koordinat peta yang Anda tandai berjarak " . round($distKm, 1) . " km dari pusat Kec. {$district->district_name}. Mohon pastikan titik lokasi bimbingan berada dalam wilayah zonasi tentor."
                        );
                    }
                }
            }
        });
    }

    private function calculateHaversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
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
