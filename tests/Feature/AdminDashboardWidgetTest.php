<?php

namespace Tests\Feature;

use App\Filament\Widgets\EscrowOverviewWidget;
use App\Filament\Widgets\UserStatsWidget;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\Payout;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class AdminDashboardWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_stats_widget_returns_correct_metrics_and_styling(): void
    {
        // 1. Setup murid (Students)
        User::factory()->create([
            'role' => 'STUDENT',
            'status' => 'ACTIVE',
        ]);
        User::factory()->create([
            'role' => 'STUDENT',
            'status' => 'ACTIVE',
        ]);

        // 2. Setup tentor (Tutors)
        $tutorApproved = User::factory()->create([
            'role' => 'TUTOR',
            'status' => 'ACTIVE',
        ]);
        TutorProfile::create([
            'user_id' => $tutorApproved->id,
            'university' => 'Universitas Gadjah Mada',
            'major' => 'Ilmu Komputer',
            'semester' => 6,
            'student_card_url' => 'cards/tutor1.png',
            'hourly_rate' => 50000,
            'verification_status' => 'APPROVED',
        ]);

        $tutorPending = User::factory()->create([
            'role' => 'TUTOR',
            'status' => 'ACTIVE',
        ]);
        TutorProfile::create([
            'user_id' => $tutorPending->id,
            'university' => 'Institut Teknologi Bandung',
            'major' => 'Fisika',
            'semester' => 4,
            'student_card_url' => 'cards/tutor2.png',
            'hourly_rate' => 60000,
            'verification_status' => 'PENDING',
        ]);

        $widget = new UserStatsWidget();
        $reflection = new ReflectionMethod($widget, 'getStats');
        $reflection->setAccessible(true);
        $stats = $reflection->invoke($widget);

        $this->assertCount(2, $stats);

        // Validasi Stat Murid
        $studentStat = $stats[0];
        $this->assertEquals('Total Murid Terdaftar', $studentStat->getLabel());
        $this->assertEquals('2 Murid', $studentStat->getValue());
        $this->assertStringContainsString('Semua 2 akun berstatus aktif', $studentStat->getDescription());
        $this->assertEquals('info', $studentStat->getColor());
        $this->assertEquals('heroicon-m-academic-cap', $studentStat->getDescriptionIcon());

        // Validasi Stat Tentor
        $tutorStat = $stats[1];
        $this->assertEquals('Total Tentor Terdaftar', $tutorStat->getLabel());
        $this->assertEquals('2 Tentor', $tutorStat->getValue());
        $this->assertStringContainsString('1 Terverifikasi', $tutorStat->getDescription());
        $this->assertStringContainsString('1 Menunggu', $tutorStat->getDescription());
        $this->assertEquals('success', $tutorStat->getColor());
        $this->assertEquals('heroicon-m-user-group', $tutorStat->getDescriptionIcon());
    }

    public function test_user_stats_widget_handles_empty_records_gracefully(): void
    {
        $widget = new UserStatsWidget();
        $reflection = new ReflectionMethod($widget, 'getStats');
        $reflection->setAccessible(true);
        $stats = $reflection->invoke($widget);

        $this->assertCount(2, $stats);

        $studentStat = $stats[0];
        $this->assertEquals('0 Murid', $studentStat->getValue());
        $this->assertEquals('0 akun aktif di platform', $studentStat->getDescription());

        $tutorStat = $stats[1];
        $this->assertEquals('0 Tentor', $tutorStat->getValue());
        $this->assertEquals('0 Terverifikasi • 0 Menunggu', $tutorStat->getDescription());
    }

    public function test_escrow_overview_widget_remains_functional(): void
    {
        $widget = new EscrowOverviewWidget();
        $reflection = new ReflectionMethod($widget, 'getStats');
        $reflection->setAccessible(true);
        $stats = $reflection->invoke($widget);

        $this->assertCount(4, $stats);
        $this->assertEquals('Dana Tertahan di Escrow', $stats[0]->getLabel());
        $this->assertEquals('Komisi Platform Bersih', $stats[1]->getLabel());
        $this->assertEquals('Pengajuan Payout Tentor', $stats[2]->getLabel());
        $this->assertEquals('Sengketa Aktif (Dispute)', $stats[3]->getLabel());
    }
}
