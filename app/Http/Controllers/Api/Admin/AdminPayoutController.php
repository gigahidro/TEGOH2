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
            'reference_number' => 'nullable|string|max:100',
            'proof_file' => 'nullable|image|max:5120',
        ]);

        $payout = Payout::with('tutor.user')->findOrFail($id);

        $proofPath = null;
        if ($request->hasFile('proof_file')) {
            $proofFile = $request->file('proof_file');
            try {
                $manager = \Intervention\Image\ImageManager::usingDriver(\Intervention\Image\Drivers\Gd\Driver::class);
                $encoded = $manager
                    ->decodePath($proofFile->getRealPath())
                    ->scaleDown(1200, 1200)
                    ->encodeUsingFileExtension('webp', quality: 80);

                $filename = 'payout_proofs/' . \Illuminate\Support\Str::uuid() . '.webp';
                \Illuminate\Support\Facades\Storage::disk('public')->put($filename, (string) $encoded);

                if (config('filesystems.default') === 'r2') {
                    try {
                        \Illuminate\Support\Facades\Storage::disk('r2')->put($filename, (string) $encoded);
                    } catch (\Throwable $e) {}
                }

                $proofPath = $filename;
            } catch (\Throwable $e) {
                $proofPath = $proofFile->store('payout_proofs', 'public');
            }
        }

        try {
            $processedPayout = $processPayoutAction->execute(
                $payout,
                $request->action,
                $request->rejection_note,
                $proofPath,
                $request->reference_number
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
