<?php

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('chat.{bookingId}', function ($user, $bookingId) {
    $booking = DB::table('bookings')->where('id', $bookingId)->first();
    if (!$booking) return false;

    $tutor = DB::table('tutor_profiles')->where('id', $booking->tutor_id)->first();
    if (!$tutor) return false;

    return $user->id === $booking->student_id || $user->id === $tutor->user_id;
});
