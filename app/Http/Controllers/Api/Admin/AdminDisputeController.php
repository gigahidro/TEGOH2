<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Disputes\ResolveDisputeAction;
use App\Http\Controllers\Controller;
use App\Models\Dispute;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminDisputeController extends Controller
{
    public function index(Request $request)
    {
        $query = Dispute::with([
            'booking.student',
            'booking.tutor.user',
            'booking.district',
            'booking.transaction',
            'raiser',
            'admin',
        ]);

        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $disputes = $query->latest()->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $disputes,
        ]);
    }

    public function resolve(Request $request, $id, ResolveDisputeAction $action)
    {
        $request->validate([
            'decision' => 'required|in:REFUND,RELEASE',
            'resolution_note' => 'nullable|string|max:2000',
        ]);

        $dispute = Dispute::with(['booking.student', 'booking.tutor.user', 'raiser', 'admin'])->findOrFail($id);

        try {
            $resolvedDispute = $action->execute(
                $dispute,
                $request->decision,
                $request->user(),
                $request->resolution_note
            );

            return response()->json([
                'success' => true,
                'message' => 'Sengketa berhasil diselesaikan.',
                'data' => $resolvedDispute,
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
