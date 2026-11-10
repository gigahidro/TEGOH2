<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class WalletTransaction extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'status',
        'payment_method',
        'proof_url',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'reference_id',
        'description',
        'admin_notes',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    protected $appends = [
        'proof_full_url',
        'type_label',
        'status_label',
        'direction',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    protected function proofFullUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->proof_url) {
                    return null;
                }
                if (str_starts_with($this->proof_url, 'http://') || str_starts_with($this->proof_url, 'https://')) {
                    return $this->proof_url;
                }
                $disk = config('filesystems.default', 'public');
                if (in_array($disk, ['r2', 's3'])) {
                    return Storage::disk($disk)->url($this->proof_url);
                }
                return asset('storage/' . $this->proof_url);
            }
        );
    }

    protected function typeLabel(): Attribute
    {
        return Attribute::make(
            get: function () {
                return match ($this->type) {
                    'TOP_UP' => 'Top Up Saldo (Deposit)',
                    'WITHDRAWAL' => 'Tarik Saldo (Withdraw)',
                    'BOOKING_PAYMENT' => 'Pembayaran Sesi Bimbingan',
                    'BOOKING_REFUND' => 'Pengembalian Dana (Refund)',
                    'TUTOR_EARNING' => 'Honor Mengajar',
                    'TUTOR_COMPENSATION' => 'Kompensasi Pembatalan',
                    default => $this->type,
                };
            }
        );
    }

    protected function direction(): Attribute
    {
        return Attribute::make(
            get: function () {
                return match ($this->type) {
                    'TOP_UP', 'BOOKING_REFUND', 'TUTOR_EARNING', 'TUTOR_COMPENSATION' => 'IN',
                    'WITHDRAWAL', 'BOOKING_PAYMENT' => 'OUT',
                    default => 'IN',
                };
            }
        );
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::make(
            get: function () {
                return match ($this->status) {
                    'PENDING' => 'Menunggu Verifikasi',
                    'COMPLETED' => 'Berhasil',
                    'REJECTED' => 'Ditolak',
                    'CANCELLED' => 'Dibatalkan',
                    default => $this->status,
                };
            }
        );
    }
}
