<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use App\Services\ChatAttachmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatAttachmentTest extends TestCase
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
            'booking_code' => 'TGO-CHAT-ATT',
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

    public function test_user_can_upload_image_attachment_with_message(): void
    {
        Storage::fake('public');
        Event::fake([MessageSent::class]);

        $data = $this->createTestData();
        $student = $data['student'];
        $booking = $data['booking'];

        $file = UploadedFile::fake()->image('soal.jpg', 1400, 1000);

        $response = $this->actingAs($student)->postJson("/chat/{$booking->id}", [
            'message' => 'Tolong bantu soal ini kak',
            'attachment' => $file,
        ]);

        $response->assertOk();
        $response->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('chat_messages', [
            'booking_id' => $booking->id,
            'sender_id' => $student->id,
            'message' => 'Tolong bantu soal ini kak',
        ]);

        $message = ChatMessage::where('booking_id', $booking->id)->first();
        $this->assertNotNull($message->attachment_url);
        $this->assertStringEndsWith('.webp', $message->getRawOriginal('attachment_url'));

        $rawPath = $message->getRawOriginal('attachment_url');
        Storage::disk('public')->assertExists($rawPath);

        Event::assertDispatched(MessageSent::class, function ($event) use ($message) {
            return $event->chatMessage->id === $message->id && !empty($event->chatMessage->attachment_url);
        });
    }

    public function test_user_can_upload_image_attachment_without_message(): void
    {
        Storage::fake('public');
        Event::fake([MessageSent::class]);

        $data = $this->createTestData();
        $tutorUser = $data['tutorUser'];
        $booking = $data['booking'];

        $file = UploadedFile::fake()->image('jawaban.png', 800, 600);

        $response = $this->actingAs($tutorUser)->postJson("/chat/{$booking->id}", [
            'attachment' => $file,
        ]);

        $response->assertOk();
        $response->assertJson(['status' => 'success']);

        $message = ChatMessage::where('booking_id', $booking->id)->first();
        $this->assertNotNull($message->attachment_url);

        $indexResponse = $this->actingAs($tutorUser)->get('/chats');
        $indexResponse->assertOk();
        $indexResponse->assertInertia(fn ($page) => $page
            ->component('Chat/Index')
            ->where('chats.0.last_message', '📷 [Foto Soal]')
        );
    }

    public function test_webp_conversion_and_storage_service(): void
    {
        Storage::fake('public');

        $data = $this->createTestData();
        $booking = $data['booking'];

        $file = UploadedFile::fake()->image('test.jpg', 1500, 1000);
        $service = new ChatAttachmentService();

        $path = $service->storeAndCompress($file, $booking->id);

        $this->assertNotNull($path);
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);

        $deleted = $service->deleteAttachment($path);
        $this->assertTrue($deleted);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_purge_command_removes_old_attachments_from_completed_bookings(): void
    {
        Storage::fake('public');

        $data = $this->createTestData();
        $booking = $data['booking'];

        \Illuminate\Support\Facades\DB::table('bookings')->where('id', $booking->id)->update([
            'status' => 'COMPLETED',
            'updated_at' => now()->subDays(35),
        ]);

        $file = UploadedFile::fake()->image('old.jpg', 600, 600);
        $service = new ChatAttachmentService();
        $path = $service->storeAndCompress($file, $booking->id);

        $message = ChatMessage::create([
            'booking_id' => $booking->id,
            'sender_id' => $data['student']->id,
            'message' => 'Pertanyaan lama',
            'attachment_url' => $path,
            'is_read' => true,
        ]);

        Storage::disk('public')->assertExists($path);

        $this->artisan('chat:purge-old-attachments --days=30')
            ->assertExitCode(0);

        $this->assertDatabaseHas('chat_messages', [
            'id' => $message->id,
            'attachment_url' => null,
            'message' => 'Pertanyaan lama (Lampiran kedaluwarsa)',
        ]);
        Storage::disk('public')->assertMissing($path);
    }
}
