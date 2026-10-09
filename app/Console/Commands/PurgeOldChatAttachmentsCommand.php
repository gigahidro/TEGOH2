<?php

namespace App\Console\Commands;

use App\Models\ChatMessage;
use App\Services\ChatAttachmentService;
use Illuminate\Console\Command;

class PurgeOldChatAttachmentsCommand extends Command
{
    protected $signature = 'chat:purge-old-attachments {--days=30 : Days after booking completion to purge}';

    protected $description = 'Purge chat attachments from bookings completed more than specified days ago';

    public function handle(ChatAttachmentService $attachmentService): int
    {
        $days = (int) $this->option('days');
        $threshold = now()->subDays($days);

        $messages = ChatMessage::whereNotNull('attachment_url')
            ->whereHas('booking', function ($query) use ($threshold) {
                $query->where('status', 'COMPLETED')
                    ->where('updated_at', '<=', $threshold);
            })
            ->get();

        $count = 0;

        foreach ($messages as $message) {
            $rawPath = $message->getRawOriginal('attachment_url') ?? $message->attributes['attachment_url'] ?? null;

            if ($rawPath) {
                $attachmentService->deleteAttachment($rawPath);
            }

            $currentMessage = $message->message;
            if (!empty($currentMessage)) {
                $newMessage = $currentMessage . ' (Lampiran kedaluwarsa)';
            } else {
                $newMessage = '[Foto kedaluwarsa]';
            }

            $message->update([
                'attachment_url' => null,
                'message' => $newMessage,
            ]);

            $count++;
        }

        $this->info("Purged {$count} old chat attachments.");
        return self::SUCCESS;
    }
}
