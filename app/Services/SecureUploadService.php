<?php

namespace App\Services;

use App\Models\MediaFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SecureUploadService
{
    public function uploadFile(
        UploadedFile $file,
        ?int $userId = null,
        string $moduleCode = 'general',
        string $visibility = 'private'
    ): MediaFile {
        $ext = strtolower($file->getClientOriginalExtension());
        $allowedExt = (array) config('security.upload.allowed_file_extensions', []);
        $allowedMimes = (array) config('security.upload.allowed_file_mimes', []);
        $maxKb = (int) config('security.upload.max_file_size_kb', 10240);

        if (! in_array($ext, $allowedExt, true)) {
            throw ValidationException::withMessages([
                'file' => ['Định dạng tập tin không được phép tải lên.'],
            ]);
        }

        if (($file->getSize() / 1024) > $maxKb) {
            throw ValidationException::withMessages([
                'file' => ["Dung lượng tập tin vượt quá giới hạn {$maxKb} KB."],
            ]);
        }

        $realMime = $this->detectRealMime($file->getRealPath());
        if (! in_array($realMime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'file' => ["Loại MIME thực tế ({$realMime}) không hợp lệ hoặc bị giả mạo."],
            ]);
        }

        $uuid = (string) Str::uuid();
        $folder = 'secure_uploads/files/'.date('Y/m');
        $storedName = "{$uuid}.{$ext}";
        $path = $file->storeAs($folder, $storedName, 'local');

        return MediaFile::query()->create([
            'uuid' => $uuid,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $this->sanitizeFilename($file->getClientOriginalName()),
            'mime_type' => $realMime,
            'extension' => $ext,
            'size_bytes' => (int) $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()) ?: null,
            'category' => 'file',
            'visibility' => in_array($visibility, ['private', 'public'], true) ? $visibility : 'private',
            'module_code' => $moduleCode,
            'uploaded_by' => $userId,
        ]);
    }

    public function uploadImage(
        UploadedFile $file,
        ?int $userId = null,
        string $moduleCode = 'general',
        string $visibility = 'private'
    ): MediaFile {
        $ext = strtolower($file->getClientOriginalExtension());
        $allowedExt = (array) config('security.upload.allowed_image_extensions', ['jpg', 'jpeg', 'png', 'webp']);
        $allowedMimes = (array) config('security.upload.allowed_image_mimes', ['image/jpeg', 'image/png', 'image/webp']);
        $maxKb = (int) config('security.upload.max_image_size_kb', 5120);

        if (! in_array($ext, $allowedExt, true)) {
            throw ValidationException::withMessages([
                'image' => ['Định dạng ảnh không được phép tải lên.'],
            ]);
        }

        if (($file->getSize() / 1024) > $maxKb) {
            throw ValidationException::withMessages([
                'image' => ["Dung lượng ảnh vượt quá giới hạn {$maxKb} KB."],
            ]);
        }

        $realMime = $this->detectRealMime($file->getRealPath());
        $imageInfo = @getimagesize($file->getRealPath());
        if (! in_array($realMime, $allowedMimes, true) || $imageInfo === false) {
            throw ValidationException::withMessages([
                'image' => ['Tập tin không phải là hình ảnh hợp lệ.'],
            ]);
        }

        $uuid = (string) Str::uuid();
        $folder = 'secure_uploads/images/'.date('Y/m');
        $targetExt = $ext === 'jpeg' ? 'jpg' : $ext;
        $relativePath = "{$folder}/{$uuid}.{$targetExt}";

        // Re-encode ảnh qua GD để loại bỏ EXIF và chống polyglot/webshell nhúng trong ảnh
        $sanitizedBytes = $this->reencodeImage($file->getRealPath(), $realMime);
        Storage::disk('local')->put($relativePath, $sanitizedBytes);

        return MediaFile::query()->create([
            'uuid' => $uuid,
            'disk' => 'local',
            'path' => $relativePath,
            'original_name' => $this->sanitizeFilename($file->getClientOriginalName()),
            'mime_type' => $realMime,
            'extension' => $targetExt,
            'size_bytes' => strlen($sanitizedBytes),
            'sha256' => hash('sha256', $sanitizedBytes),
            'category' => 'image',
            'visibility' => in_array($visibility, ['private', 'public'], true) ? $visibility : 'private',
            'module_code' => $moduleCode,
            'uploaded_by' => $userId,
        ]);
    }

    private function detectRealMime(string $realPath): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        return (string) ($finfo->file($realPath) ?: 'application/octet-stream');
    }

    private function reencodeImage(string $realPath, string $mime): string
    {
        if (! function_exists('imagecreatefromjpeg')) {
            return (string) file_get_contents($realPath);
        }

        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
            default => false,
        };

        if ($img === false) {
            throw ValidationException::withMessages([
                'image' => ['Không thể xử lý dữ liệu hình ảnh, tập tin có thể bị hỏng hoặc chứa mã độc.'],
            ]);
        }

        // Giữ nguyên kênh trong suốt (alpha channel) cho PNG & WebP, tránh bị tô nền đen
        if (in_array($mime, ['image/png', 'image/webp'], true)) {
            if (function_exists('imagepalettetotruecolor') && ! imageistruecolor($img)) {
                imagepalettetotruecolor($img);
            }
            imagealphablending($img, false);
            imagesavealpha($img, true);
        }

        ob_start();
        match ($mime) {
            'image/jpeg' => imagejpeg($img, null, 90),
            'image/png' => imagepng($img, null, 6),
            'image/webp' => function_exists('imagewebp') ? imagewebp($img, null, 90) : imagepng($img, null, 6),
            default => imagepng($img, null, 6),
        };
        imagedestroy($img);

        return (string) ob_get_clean();
    }

    private function sanitizeFilename(string $name): string
    {
        $base = basename($name);

        return Str::limit(preg_replace('/[^a-zA-Z0-9._\-\s\p{L}]/u', '_', $base) ?: 'file', 255, '');
    }
}
