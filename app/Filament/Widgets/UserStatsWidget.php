<?php

namespace App\Filament\Widgets;

use App\Models\TutorProfile;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UserStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    /**
     * Tata letak grid responsif: 1 kolom di mobile, 2 kolom di tablet & desktop.
     *
     * @var int | array<string, ?int> | null
     */
    protected int | array | null $columns = [
        'default' => 1,
        'sm' => 1,
        'md' => 2,
        'lg' => 2,
        'xl' => 2,
    ];

    protected function getStats(): array
    {
        $totalStudents = User::where('role', 'STUDENT')->count();
        $activeStudents = User::where('role', 'STUDENT')->where('status', 'ACTIVE')->count();

        $totalTutors = User::where('role', 'TUTOR')->count();
        $approvedTutors = TutorProfile::where('verification_status', 'APPROVED')->count();
        $pendingTutors = TutorProfile::where('verification_status', 'PENDING')->count();

        $studentDescription = ($totalStudents > 0 && $activeStudents === $totalStudents)
            ? 'Semua ' . $totalStudents . ' akun berstatus aktif'
            : $activeStudents . ' akun aktif di platform';

        return [
            Stat::make('Total Murid Terdaftar', number_format($totalStudents, 0, ',', '.') . ' Murid')
                ->description($studentDescription)
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('info'),

            Stat::make('Total Tentor Terdaftar', number_format($totalTutors, 0, ',', '.') . ' Tentor')
                ->description("{$approvedTutors} Terverifikasi • {$pendingTutors} Menunggu")
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success'),
        ];
    }
}
