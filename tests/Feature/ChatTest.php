<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected function createTestData(): array
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district_name' => 'Tebet',
            'is_active' => true,
        ]);

        $student = User::factory()->create([
            'role' => 'STUDENT',
            'district_id' => $district->id,
            'name' => 'Aditya Siswa',
        ]);

        $tutorUser = User::factory()->create([
            'role' => 'TUTOR',
            'name' => 'Sarah Wijaya',
        ]);

        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'Universitas Indonesia',
            'major' => 'Matematika',
            'semester' => 6,
            'subjects' => ['Matematika SMA'],
            'hourly_rate' => 75000,
            'student_card_url' => 'card.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGO-CHAT1',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Tebet Raya No. 45',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->toDateString(),
            'start_time' => '15:00',
            'end_time' => '17:00',
            'total_hours' => 2,
            'total_amount' => 150000,
            'platform_fee' => 15000,
            'tutor_earnings' => 135000,
            'status' => 'CONFIRMED',
        ]);

        return compact('district', 'student', 'tutorUser', 'tutorProfile', 'booking');
    }

    public function test_unauthenticated_user_cannot_access_chats(): void
    {
        $response = $this->get('/chats');
        $response->assertRedirect('/login');
    }

    public function test_student_can_view_chat_index_with_last_message_and_unread_count(): void
    {
        $data = $this->createTestData();
        $student = $data['student'];
        $tutorUser = $data['tutorUser'];
        $booking = $data['booking'];

        // Tutor sends message to student (unread)
        ChatMessage::create([
            'booking_id' => $booking->id,
            'sender_id' => $tutorUser->id,
            'message' => 'Halo Aditya, besok kita mulai jam 3 sore ya!',
            'is_read' => false,
        ]);

        $response = $this->actingAs($student)->get('/chats');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Chat/Index')
            ->has('chats', 1)
            ->where('chats.0.partner_name', 'Sarah Wijaya')
            ->where('chats.0.last_message', 'Halo Aditya, besok kita mulai jam 3 sore ya!')
            ->where('chats.0.unread_count', 1)
            ->where('chats.0.last_message_mine', false)
            ->where('isTutor', false)
        );
    }

    public function test_opening_chat_room_marks_messages_as_read(): void
    {
        $data = $this->createTestData();
        $student = $data['student'];
        $tutorUser = $data['tutorUser'];
        $booking = $data['booking'];

        // Tutor mengirim pesan ke siswa
        $msg = ChatMessage::create([
            'booking_id' => $booking->id,
            'sender_id' => $tutorUser->id,
            'message' => 'Saya sudah di depan pagar ya kak.',
            'is_read' => false,
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'id' => $msg->id,
            'is_read' => 0,
        ]);

        // Siswa membuka ruang obrolan
        $response = $this->actingAs($student)->get("/chat/{$booking->id}");

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Chat/Show')
            ->where('bookingId', $booking->id)
            ->where('partnerName', 'Sarah Wijaya')
            ->has('messages', 1)
        );

        // Pesan sekarang otomatis berstatus read (is_read = 1)
        $this->assertDatabaseHas('chat_messages', [
            'id' => $msg->id,
            'is_read' => 1,
        ]);
    }

    public function test_user_can_send_message_via_chat_store(): void
    {
        $data = $this->createTestData();
        $student = $data['student'];
        $booking = $data['booking'];

        $response = $this->actingAs($student)->postJson("/chat/{$booking->id}", [
            'message' => 'Baik kak, saya segera keluar rumah!',
        ]);

        $response->assertOk();
        $response->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('chat_messages', [
            'booking_id' => $booking->id,
            'sender_id' => $student->id,
            'message' => 'Baik kak, saya segera keluar rumah!',
            'is_read' => 0,
        ]);
    }

    public function test_unrelated_user_cannot_access_private_chat(): void
    {
        $data = $this->createTestData();
        $booking = $data['booking'];

        $otherUser = User::factory()->create(['role' => 'STUDENT']);

        $response = $this->actingAs($otherUser)->get("/chat/{$booking->id}");
        $response->assertForbidden();

        $postResponse = $this->actingAs($otherUser)->postJson("/chat/{$booking->id}", [
            'message' => 'Spam attempt',
        ]);
        $postResponse->assertForbidden();
    }

    public function test_student_with_multiple_bookings_for_same_tutor_only_sees_one_chat_entry_grouped_by_tutor(): void
    {
        $data = $this->createTestData();
        $student = $data['student'];
        $tutorProfile = $data['tutorProfile'];
        $district = $data['district'];
        $booking1 = $data['booking'];

        // Sesi kedua dengan tentor yang sama
        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGO-CHAT2',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Fisika SMA',
            'learning_address' => 'Jl. Tebet Raya No. 45',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'total_hours' => 2,
            'total_amount' => 150000,
            'platform_fee' => 15000,
            'tutor_earnings' => 135000,
            'status' => 'CONFIRMED',
        ]);

        $response = $this->actingAs($student)->get('/chats');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Chat/Index')
            // Hanya ada 1 entri chat untuk tentor tersebut meskipun ada 2 booking
            ->has('chats', 1)
            ->where('chats.0.partner_name', 'Sarah Wijaya')
            ->where('chats.0.total_sessions', 2)
        );
    }

    public function test_tutor_with_multiple_bookings_for_same_student_only_sees_one_chat_entry_grouped_by_student(): void
    {
        $data = $this->createTestData();
        $student = $data['student'];
        $tutorUser = $data['tutorUser'];
        $tutorProfile = $data['tutorProfile'];
        $district = $data['district'];

        // Sesi kedua dengan siswa yang sama
        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGO-CHAT-S2',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Kimia SMA',
            'learning_address' => 'Jl. Tebet Raya No. 45',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->addDays(3)->toDateString(),
            'start_time' => '13:00',
            'end_time' => '15:00',
            'total_hours' => 2,
            'total_amount' => 150000,
            'platform_fee' => 15000,
            'tutor_earnings' => 135000,
            'status' => 'CONFIRMED',
        ]);

        $response = $this->actingAs($tutorUser)->get('/chats');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Chat/Index')
            // Hanya ada 1 entri chat untuk murid tersebut
            ->has('chats', 1)
            ->where('chats.0.partner_name', 'Aditya Siswa')
            ->where('chats.0.total_sessions', 2)
            ->where('isTutor', true)
        );
    }

    public function test_chat_room_shows_continuous_messages_from_all_related_bookings_between_counterparties(): void
    {
        $data = $this->createTestData();
        $student = $data['student'];
        $tutorUser = $data['tutorUser'];
        $tutorProfile = $data['tutorProfile'];
        $district = $data['district'];
        $booking1 = $data['booking'];

        // Booking 2
        $booking2 = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGO-CHAT-S3',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Biologi SMA',
            'learning_address' => 'Jl. Tebet Raya No. 45',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->addDays(4)->toDateString(),
            'start_time' => '13:00',
            'end_time' => '15:00',
            'total_hours' => 2,
            'total_amount' => 150000,
            'platform_fee' => 15000,
            'tutor_earnings' => 135000,
            'status' => 'CONFIRMED',
        ]);

        // Pesan pada booking 1
        ChatMessage::create([
            'booking_id' => $booking1->id,
            'sender_id' => $student->id,
            'message' => 'Pesan dari sesi 1',
            'is_read' => true,
        ]);

        // Pesan pada booking 2
        ChatMessage::create([
            'booking_id' => $booking2->id,
            'sender_id' => $tutorUser->id,
            'message' => 'Pesan dari sesi 2',
            'is_read' => false,
        ]);

        // Siswa membuka ruang obrolan sesi 2
        $response = $this->actingAs($student)->get("/chat/{$booking2->id}");

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Chat/Show')
            // Menampilkan kedua pesan dari kedua sesi secara berkesinambungan
            ->has('messages', 2)
            ->where('messages.0.message', 'Pesan dari sesi 1')
            ->where('messages.1.message', 'Pesan dari sesi 2')
            ->where('totalSessions', 2)
        );
    }

    public function test_chat_index_omits_status_and_past_sessions_count_when_bookings_are_completed_or_cancelled(): void
    {
        $data = $this->createTestData();
        $student = $data['student'];
        $booking = $data['booking'];

        // Update booking ke COMPLETED
        $booking->update(['status' => 'COMPLETED']);

        $response = $this->actingAs($student)->get('/chats');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Chat/Index')
            ->has('chats', 1)
            ->where('chats.0.status', null)
            ->where('chats.0.total_sessions', 0)
        );
    }

    public function test_chat_room_filters_out_completed_and_cancelled_sessions_from_sessions_prop(): void
    {
        $data = $this->createTestData();
        $student = $data['student'];
        $tutorProfile = $data['tutorProfile'];
        $district = $data['district'];
        $booking1 = $data['booking']; // CONFIRMED

        // Buat booking kedua yang COMPLETED
        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGO-COMPLETED',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Biologi SMA',
            'learning_address' => 'Jl. Tebet Raya No. 45',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->subDays(5)->toDateString(),
            'start_time' => '13:00',
            'end_time' => '15:00',
            'total_hours' => 2,
            'total_amount' => 150000,
            'platform_fee' => 15000,
            'tutor_earnings' => 135000,
            'status' => 'COMPLETED',
        ]);

        // Buat booking ketiga yang CANCELLED
        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGO-CANCELLED',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Kimia SMA',
            'learning_address' => 'Jl. Tebet Raya No. 45',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->subDays(2)->toDateString(),
            'start_time' => '13:00',
            'end_time' => '15:00',
            'total_hours' => 2,
            'total_amount' => 150000,
            'platform_fee' => 15000,
            'tutor_earnings' => 135000,
            'status' => 'CANCELLED',
        ]);

        // Buka chat room booking1 (CONFIRMED)
        $response = $this->actingAs($student)->get("/chat/{$booking1->id}");

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Chat/Show')
            // Prop sessions hanya berisi 1 sesi aktif (booking1), sesi COMPLETED dan CANCELLED tidak disertakan
            ->has('sessions', 1)
            ->where('sessions.0.id', $booking1->id)
            ->where('sessions.0.status', 'CONFIRMED')
        );
    }
}
