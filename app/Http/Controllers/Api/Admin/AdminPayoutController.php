<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Payouts\ProcessPayoutAction;
use App\Http\Controllers\Controller;
use App\Models\Payout;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminPayoutController extends Controller
{
    public function index(Request $request)
    {
        $query = Payout::with(['tutor.user']);

        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $payouts = $query->latest('requested_at')->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $payouts,
        ]);
    }

    public function action(Request $request, $id, ProcessPayoutAction $processPayoutAction)
    {
        $request->validate([
            'action' => 'required|in:APPROVE,REJECT',
            'rejection_note' => 'required_if:action,REJECT|nullable|string',
        ]);

        $payout = Payout::with('tutor.user')->findOrFail($id);

        try {
            $processedPayout = $processPayoutAction->execute(
                $payout,
                $request->action,
                $request->rejection_note
            );

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan penarikan dana berhasil diproses.',
                'data' => $processedPayout->fresh(['tutor.user']),
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        }
    }
}
