<?php

namespace App\Filament\Widgets;

use App\Models\Booking;
use App\Models\Dispute;
use App\Models\Payout;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EscrowOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    /**
     * Tata letak grid responsif: 1 kolom di mobile, 2 kolom di tablet, 4 kolom di desktop.
     *
     * @var int | array<string, ?int> | null
     */
    protected int | array | null $columns = [
        'default' => 1,
        'sm' => 2,
        'md' => 2,
        'lg' => 4,
        'xl' => 4,
    ];

    protected function getStats(): array
    {
        $escrowHeld = (float) Booking::whereIn('status', ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS'])->sum('total_amount');
        $platformRevenue = (float) Booking::where('status', 'COMPLETED')->sum('platform_fee');
        $pendingPayouts = Payout::where('status', 'PENDING')->count();
        $openDisputes = Dispute::whereIn('status', ['OPEN', 'UNDER_REVIEW'])->count();

        return [
            Stat::make('Dana Tertahan di Escrow', 'Rp ' . number_format($escrowHeld, 0, ',', '.'))
                ->description('Diamankan sebelum sesi selesai')
                ->descriptionIcon('heroicon-m-shield-check')
                ->color('warning'),

            Stat::make('Komisi Platform Bersih', 'Rp ' . number_format($platformRevenue, 0, ',', '.'))
                ->description('Dari sesi bimbingan selesai')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Pengajuan Payout Tentor', $pendingPayouts . ' Menunggu')
                ->description($pendingPayouts > 0 ? 'Perlu tindakan transfer/persetujuan' : 'Semua payout beres')
                ->descriptionIcon('heroicon-m-arrow-up-right')
                ->color($pendingPayouts > 0 ? 'danger' : 'gray'),

            Stat::make('Sengketa Aktif (Dispute)', $openDisputes . ' Kasus')
                ->description($openDisputes > 0 ? 'Perlu investigasi & keputusan admin' : 'Tidak ada sengketa aktif')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($openDisputes > 0 ? 'danger' : 'success'),
        ];
    }
}
