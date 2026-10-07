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

            foreach ($slotsArray as $slotData) {
                $isActive = (bool) ($slotData['is_active'] ?? false);
                if (!$isActive) {
                    continue;
                }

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
        });
    }
}
