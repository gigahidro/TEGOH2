<?php

namespace App\Actions\Tutors;

use App\Models\AvailabilitySlot;
use App\Models\TutorProfile;
use Illuminate\Support\Facades\DB;

class UpdateAvailabilitySlotsAction
{
    /**
     * Update or create availability slots for a tutor.
     *
     * @param TutorProfile $tutorProfile
     * @param array $slotsArray
     * @return void
     */
    public function execute(TutorProfile $tutorProfile, array $slotsArray): void
    {
        DB::transaction(function () use ($tutorProfile, $slotsArray) {
            AvailabilitySlot::where('tutor_id', $tutorProfile->id)->delete();

            $activeSlots = array_filter($slotsArray, function ($slotData) {
                return (bool) ($slotData['is_active'] ?? false);
            });

            if (count($activeSlots) > 0) {
                foreach ($activeSlots as $slotData) {
                    $dayOfWeek = (int) $slotData['day_of_week'];
                    $startTime = $slotData['start_time'] ?? '08:00';
                    $endTime = $slotData['end_time'] ?? '20:00';

                    // Format time string to H:i:s
                    if (strlen($startTime) === 5) {
                        $startTime .= ':00';
                    }
                    if (strlen($endTime) === 5) {
                        $endTime .= ':00';
                    }

                    AvailabilitySlot::create([
                        'tutor_id' => $tutorProfile->id,
                        'day_of_week' => $dayOfWeek,
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'is_active' => true,
                    ]);
                }
            } else {
                // Tentor secara eksplisit mengosongkan seluruh slot (0 jam aktif / libur).
                // Simpan penanda hari 0..6 dengan is_active = false agar sistem mengetahui
                // bahwa tentor telah mengatur jadwalnya menjadi 0 jam, bukan akun baru yang belum diatur.
                for ($day = 0; $day <= 6; $day++) {
                    AvailabilitySlot::create([
                        'tutor_id' => $tutorProfile->id,
                        'day_of_week' => $day,
                        'start_time' => '00:00:00',
                        'end_time' => '00:00:00',
                        'is_active' => false,
                    ]);
                }
            }
        });
    }
}
