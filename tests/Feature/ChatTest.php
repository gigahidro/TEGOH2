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
}
