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
                'bank' => 'QRIS GoPay Merchant',
                'account_number' => 'NMID: ID1025436839464',
                'account_name' => 'FILDZA AZIFATUL ZATALINI',
                'logo_badge' => 'QRIS GPN',
                'qris_image_url' => '/images/qris-tegoh-v2.jpg',
                'color' => '#00AED6',
                'description' => 'Mendukung GoPay, BCA Mobile, Livin Mandiri, BRImo, BNI, OVO, DANA, ShopeePay & seluruh m-Banking berlogo QRIS.',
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
     * Ajukan deposit / top-up saldo dengan upload bukti bayar QRIS.
     */
    public function storeTopUp(Request $request, RequestTopUpAction $action)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:10000', 'max:50000000'],
            'payment_method' => ['required', 'string', 'in:QRIS'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
            'proof_file' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
        ], [
            'amount.required' => 'Nominal top up wajib diisi.',
            'amount.min' => 'Nominal top up minimal Rp 10.000.',
            'amount.max' => 'Nominal top up maksimal Rp 50.000.000.',
            'payment_method.required' => 'Metode pembayaran QRIS wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran yang didukung saat ini adalah QRIS.',
            'proof_file.required' => 'Unggah tangkapan layar / bukti transfer QRIS Anda.',
            'proof_file.image' => 'File bukti pembayaran harus berupa gambar (JPG, PNG, atau WEBP).',
            'proof_file.max' => 'Ukuran file bukti pembayaran maksimal 5 MB.',
        ]);

        $action->execute(auth()->user(), $validated, $request->file('proof_file'));

        return back()->with('success', 'Permohonan top-up saldo via QRIS sebesar Rp ' . number_format($validated['amount'], 0, ',', '.') . ' berhasil dikirim! Admin TEGOH akan memverifikasi bukti pembayaran Anda secepatnya.');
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
