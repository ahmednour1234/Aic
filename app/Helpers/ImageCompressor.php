<?php

namespace App\Helpers;

use Intervention\Image\ImageManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageCompressor
{
    /**
     * Compress and optionally resize an uploaded image file
     * 
     * @param UploadedFile $file The uploaded file
     * @param string $disk The storage disk to use
     * @param string $path The storage path
     * @param int $quality Compression quality (0-100, default: 85)
     * @param int|null $maxWidth Maximum width in pixels (null = no resize)
     * @param int|null $maxHeight Maximum height in pixels (null = no resize)
     * @return array Returns array with 'path', 'file_size', and 'mime_type'
     */
    public static function compressAndStore(
        UploadedFile $file,
        string $disk = 'public',
        string $path = 'comment-attachments',
        ?int $quality = null,
        ?int $maxWidth = null,
        ?int $maxHeight = null
    ): array {
        // Use config values if not provided
        $quality = $quality ?? config('image-compression.quality', 85);
        $maxWidth = $maxWidth ?? config('image-compression.max_width', 1920);
        $maxHeight = $maxHeight ?? config('image-compression.max_height', 1920);
        // Check if file is an image
        $mimeType = $file->getMimeType();
        if (!str_starts_with($mimeType, 'image/')) {
            // Not an image, store as-is
            $storedPath = $file->store($path, $disk);
            return [
                'path' => $storedPath,
                'file_size' => $file->getSize(),
                'mime_type' => $mimeType,
            ];
        }

        // Create image manager with GD driver
        $manager = new ImageManager(['driver' => 'gd']);

        // Create image from file
        $image = $manager->make($file->getRealPath());

        // Get original dimensions
        $originalWidth = $image->width();
        $originalHeight = $image->height();

        // Resize if needed (maintain aspect ratio)
        if (($maxWidth !== null && $originalWidth > $maxWidth) || 
            ($maxHeight !== null && $originalHeight > $maxHeight)) {
            $image->resize($maxWidth, $maxHeight, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            });
        }

        // Determine output format based on mime type
        $format = match ($mimeType) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'jpg', // Default to JPEG
        };

        // Generate unique filename
        $filename = uniqid() . '_' . time() . '.' . $format;
        $fullPath = $path . '/' . $filename;

        // Encode the image
        $image->encode($format, $quality);

        // Save to storage
        Storage::disk($disk)->put($fullPath, $image->encoded);

        // Get compressed file size
        $compressedSize = Storage::disk($disk)->size($fullPath);
        
        // Clean up memory
        $image->destroy();

        return [
            'path' => $fullPath,
            'file_size' => $compressedSize,
            'mime_type' => $mimeType,
        ];
    }

    /**
     * Check if a file is an image based on mime type
     * 
     * @param string $mimeType
     * @return bool
     */
    public static function isImage(string $mimeType): bool
    {
        return str_starts_with($mimeType, 'image/');
    }
}

