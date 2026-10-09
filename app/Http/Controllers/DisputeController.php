<?php

namespace App\Http\Controllers;

use App\Actions\Disputes\RaiseDisputeAction;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DisputeController extends Controller
{
    public function store(Request $request, $id, RaiseDisputeAction $action)
    {
        $request->validate([
            'reason' => 'required|string|min:10|max:1000',
        ], [
            'reason.required' => 'Alasan sengketa wajib diisi.',
            'reason.min' => 'Alasan sengketa minimal 10 karakter.',
            'reason.max' => 'Alasan sengketa maksimal 1000 karakter.',
        ]);

        $booking = Booking::with('tutor')->findOrFail($id);

        try {
            $action->execute($booking, $request->user(), $request->reason);

            return back()->with('success', 'Sengketa berhasil diajukan. Tim admin akan segera meninjau.');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }
}
