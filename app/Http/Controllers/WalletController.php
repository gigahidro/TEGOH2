<?php

namespace App\Http\Controllers;

use App\Actions\Wallet\RequestTopUpAction;
use App\Actions\Wallet\RequestWithdrawAction;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WalletController extends Controller
{
    /**
     * Tampilkan halaman dompet, mutasi transaksi, dan info top up / withdraw.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        // Ambil riwayat mutasi transaksi
        $transactions = WalletTransaction::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $activeBalance = (float) ($user->wallet_balance ?? 0);
        if ($user->role === 'TUTOR' && $user->tutorProfile) {
            $activeBalance = (float) ($user->tutorProfile->wallet_balance ?? $activeBalance);
        }

        $platformAccounts = [
            [
                'bank' => 'BCA',
                'account_number' => '8720192831',
                'account_name' => 'PT TEGOH EDUKASI NUSANTARA',
                'logo_badge' => 'BCA',
                'color' => '#00529C',
            ],
            [
                'bank' => 'Bank Mandiri',
                'account_number' => '1370018293012',
                'account_name' => 'PT TEGOH EDUKASI NUSANTARA',
                'logo_badge' => 'MANDIRI',
                'color' => '#003366',
            ],
            [
                'bank' => 'BRI',
                'account_number' => '034101002345501',
                'account_name' => 'PT TEGOH EDUKASI NUSANTARA',
                'logo_badge' => 'BRI',
                'color' => '#00529C',
            ],
        ];

        return Inertia::render('Student/Wallet', [
            'balance' => $activeBalance,
            'transactions' => $transactions,
            'platformAccounts' => $platformAccounts,
            'userRole' => $user->role,
            'initialTopUpAmount' => $request->query('amount'),
            'openTopUpModal' => $request->boolean('topup'),
        ]);
    }

    /**
     * Ajukan deposit / top-up saldo dengan upload bukti transfer manual / QRIS.
     */
    public function storeTopUp(Request $request, RequestTopUpAction $action)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:10000', 'max:50000000'],
            'payment_method' => ['required', 'string', 'in:BANK_BCA,BANK_MANDIRI,BANK_BRI,QRIS'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
            'proof_file' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ], [
            'amount.required' => 'Nominal top up wajib diisi.',
            'amount.min' => 'Nominal top up minimal Rp 10.000.',
            'amount.max' => 'Nominal top up maksimal Rp 50.000.000.',
            'payment_method.required' => 'Pilih metode pembayaran transfer.',
            'proof_file.required' => 'Unggah foto struk / bukti transfer Anda.',
            'proof_file.image' => 'File bukti transfer harus berupa gambar (JPG, PNG, atau WEBP).',
            'proof_file.max' => 'Ukuran file bukti transfer maksimal 5 MB.',
        ]);

        $action->execute(auth()->user(), $validated, $request->file('proof_file'));

        return back()->with('success', 'Permohonan top-up saldo sebesar Rp ' . number_format($validated['amount'], 0, ',', '.') . ' berhasil dikirim! Admin TEGOH akan memverifikasi bukti transfer Anda secepatnya.');
    }

    /**
     * Ajukan penarikan saldo (withdraw) ke rekening bank pengguna.
     */
    public function storeWithdraw(Request $request, RequestWithdrawAction $action)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:50000'],
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_name' => ['required', 'string', 'max:150'],
        ], [
            'amount.required' => 'Nominal penarikan saldo wajib diisi.',
            'amount.min' => 'Penarikan saldo minimal Rp 50.000.',
            'bank_name.required' => 'Pilih bank tujuan penarikan dana.',
            'bank_account_number.required' => 'Nomor rekening bank tujuan wajib diisi.',
            'bank_account_name.required' => 'Nama pemilik rekening sesuai buku tabungan wajib diisi.',
        ]);

        $action->execute($user, $validated);

        return back()->with('success', 'Pengajuan penarikan dana sebesar Rp ' . number_format($validated['amount'], 0, ',', '.') . ' berhasil dikirim! Dana sedang diproses oleh admin.');
    }
}
