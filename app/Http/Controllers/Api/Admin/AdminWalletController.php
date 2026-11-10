<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Wallet\ProcessTopUpAction;
use App\Actions\Wallet\ProcessWithdrawAction;
use App\Http\Controllers\Controller;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminWalletController extends Controller
{
    /**
     * Daftar transaksi dompet (Deposit & Withdraw) untuk Admin
     */
    public function index(Request $request)
    {
        $query = WalletTransaction::with(['user', 'approver']);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $transactions = $query->latest('created_at')->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $transactions,
        ]);
    }

    /**
     * Aksi Persetujuan / Penolakan Deposit atau Withdraw dari Aplikasi Mobile Admin (Dart/Flutter)
     */
    public function action(
        Request $request,
        $id,
        ProcessTopUpAction $processTopUpAction,
        ProcessWithdrawAction $processWithdrawAction
    ) {
        $request->validate([
            'action' => 'required|in:APPROVE,REJECT',
            'rejection_note' => 'nullable|string|max:500',
        ]);

        $transaction = WalletTransaction::with('user')->findOrFail($id);
        $admin = $request->user();

        try {
            if ($transaction->type === 'TOP_UP') {
                $processed = $processTopUpAction->execute(
                    $transaction,
                    $request->action,
                    $admin,
                    $request->rejection_note
                );
                $message = $request->action === 'APPROVE'
                    ? 'Deposit saldo berhasil disetujui. Saldo akun murid telah ditambahkan.'
                    : 'Permohonan deposit saldo telah ditolak.';
            } elseif ($transaction->type === 'WITHDRAWAL') {
                $processed = $processWithdrawAction->execute(
                    $transaction,
                    $request->action,
                    $admin,
                    $request->rejection_note
                );
                $message = $request->action === 'APPROVE'
                    ? 'Penarikan dana berhasil diselesaikan.'
                    : 'Penarikan dana ditolak dan saldo telah dikembalikan ke pengguna.';
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya transaksi TOP_UP atau WITHDRAWAL yang dapat diproses.',
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $processed->fresh(['user', 'approver']),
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
