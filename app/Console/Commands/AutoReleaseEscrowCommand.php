<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AutoReleaseEscrowCommand extends Command
{
    protected $signature = 'bookings:auto-release-escrow';

    protected $description = 'Automatically releases escrow to tutors 24 hours after session end if no active dispute.';

    public function handle(): int
    {
        $threshold = now()->subHours(24);

        $bookings = Booking::whereIn('status', ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS'])
            ->where('status', '!=', 'DISPUTED')
            ->whereDoesntHave('dispute', function ($query) {
                $query->whereIn('status', ['OPEN', 'UNDER_REVIEW']);
            })
            ->with(['transaction', 'tutor'])
            ->get();

        $count = 0;

        foreach ($bookings as $booking) {
            if (!$booking->scheduled_date || !$booking->end_time) {
                continue;
            }

            $scheduledDateStr = $booking->scheduled_date instanceof Carbon
                ? $booking->scheduled_date->toDateString()
                : Carbon::parse($booking->scheduled_date)->toDateString();

            $endDateTime = Carbon::parse($scheduledDateStr . ' ' . $booking->end_time);

            if ($endDateTime->lte($threshold)) {
                DB::transaction(function () use ($booking) {
                    $now = now();

                    $booking->status = 'COMPLETED';
                    $booking->student_confirmed_at = $booking->student_confirmed_at ?? $now;
                    $booking->tutor_confirmed_at = $booking->tutor_confirmed_at ?? $now;
                    $booking->save();

                    if ($booking->transaction) {
                        $booking->transaction->update([
                            'escrow_status' => 'DISBURSED',
                            'disbursed_at' => $now,
                        ]);
                    }

                    if ($booking->tutor) {
                        $booking->tutor->increment('wallet_balance', $booking->tutor_earnings);
                    }
                });

                $count++;
                $this->info("Escrow released for booking: {$booking->booking_code}");
            }
        }

        $this->info("Auto-release escrow completed. Released {$count} bookings.");
        return self::SUCCESS;
    }
}
