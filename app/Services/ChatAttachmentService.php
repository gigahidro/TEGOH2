<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ChatAttachmentService
{
    public function storeAndCompress(UploadedFile $file, string $bookingId): string
    {
        $mime = $file->getMimeType();
        $sourcePath = $file->getRealPath();

        $image = null;
        if ($mime === 'image/jpeg' || $mime === 'image/jpg') {
            $image = @imagecreatefromjpeg($sourcePath);
            if (function_exists('exif_read_data') && @exif_read_data($sourcePath)) {
                $exif = @exif_read_data($sourcePath);
                if (isset($exif['Orientation'])) {
                    $orientation = $exif['Orientation'];
                    if ($orientation == 3) {
                        $image = imagerotate($image, 180, 0);
                    } elseif ($orientation == 6) {
                        $image = imagerotate($image, -90, 0);
                    } elseif ($orientation == 8) {
                        $image = imagerotate($image, 90, 0);
                    }
                }
            }
        } elseif ($mime === 'image/png') {
            $image = @imagecreatefrompng($sourcePath);
        } elseif ($mime === 'image/webp') {
            $image = @imagecreatefromwebp($sourcePath);
        } elseif ($mime === 'image/gif') {
            $image = @imagecreatefromgif($sourcePath);
        } else {
            $image = @imagecreatefromstring(file_get_contents($sourcePath));
        }

        if (!$image) {
            $image = @imagecreatefromstring(file_get_contents($sourcePath));
        }

        if (!$image) {
            throw new \Exception('Failed to process image attachment.');
        }

        // Resize if width > 1280px keeping aspect ratio
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width > 1280) {
            $newWidth = 1280;
            $newHeight = (int) round($height * (1280 / $width));
            if (function_exists('imagescale')) {
                $resized = imagescale($image, $newWidth, $newHeight);
                if ($resized) {
                    imagedestroy($image);
                    $image = $resized;
                }
            } else {
                $resized = imagecreatetruecolor($newWidth, $newHeight);
                imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($image);
                $image = $resized;
            }
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'chat_att_');
        imagewebp($image, $tempPath, 80);
        imagedestroy($image);

        $diskName = config('filesystems.chat_attachments_disk', 'public');
        $storagePath = 'chat_attachments/' . $bookingId . '/' . Str::uuid() . '.webp';

        Storage::disk($diskName)->put($storagePath, file_get_contents($tempPath));

        @unlink($tempPath);

        return $storagePath;
    }

    public function deleteAttachment(string $path): bool
    {
        if (!$path) {
            return false;
        }
        $diskName = config('filesystems.chat_attachments_disk', 'public');
        if (Storage::disk($diskName)->exists($path)) {
            return Storage::disk($diskName)->delete($path);
        }
        return false;
    }
}
