<?php

namespace App\Services;

use App\Models\MediaFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SecureUploadService
{
    public function usesCloudStorage(): bool
    {
        return app()->environment('production');
    }

    public function resolveDisk(string $visibility = 'private'): string
    {
        $isPublic = $visibility === 'public';

        if ($this->usesCloudStorage()) {
            return $isPublic ? 'cloud_public' : 'cloud_private';
        }

        return $isPublic ? 'public' : 'local';
    }

    /**
     * Thống kê tổng dung lượng đã sử dụng so với hạn mức cấu hình (MEDIA_STORAGE_QUOTA_MB).
     *
     * @return array<string, mixed>
     */
    public function getStorageQuotaSummary(): array
    {
        $quotaMb = max(1, (int) config('security.upload.storage_quota_mb', 900));
        $warnPercent = (int) config('security.upload.storage_warn_percent', 80);
        $quotaBytes = $quotaMb * 1024 * 1024;
        $usedBytes = (int) MediaFile::query()->sum('size_bytes');
        $remainingBytes = max(0, $quotaBytes - $usedBytes);
        $percent = round(($usedBytes / $quotaBytes) * 100, 2);

        return [
            'mode' => $this->usesCloudStorage() ? 'cloud' : 'local',
            'used_bytes' => $usedBytes,
            'used_mb' => round($usedBytes / (1024 * 1024), 2),
            'quota_bytes' => $quotaBytes,
            'quota_mb' => $quotaMb,
            'remaining_bytes' => $remainingBytes,
            'remaining_mb' => round($remainingBytes / (1024 * 1024), 2),
            'percent' => $percent,
            'warn_percent' => $warnPercent,
            'is_warning' => $percent >= $warnPercent,
            'is_full' => $usedBytes >= $quotaBytes,
        ];
    }

    /**
     * Chặn upload mới nếu tổng dung lượng sau khi thêm vượt hạn mức cho phép.
     */
    public function assertWithinQuota(int $incomingBytes): void
    {
        $summary = $this->getStorageQuotaSummary();

        if (($summary['used_bytes'] + $incomingBytes) > $summary['quota_bytes']) {
            throw ValidationException::withMessages([
                'file' => [
                    "Dung lượng lưu trữ đã đạt giới hạn ({$summary['used_mb']}MB / {$summary['quota_mb']}MB). Vui lòng xóa bớt tập tin cũ trước khi tải lên.",
                ],
            ]);
        }
    }

    /**
     * Xóa file vật lý trên storage và xóa bản ghi DB để giải phóng dung lượng.
     */
    public function deleteMedia(MediaFile $media): void
    {
        $storage = Storage::disk($media->disk);

        if ($storage->exists($media->path)) {
            $storage->delete($media->path);
        }

        $media->delete();
    }

    /**
     * Cấp Presigned PUT URL để trình duyệt upload thẳng lên R2 (production)
     * hoặc vào route signed local-upload (dev/local).
     *
     * @return array<string, mixed>
     */
    public function createPresignedUpload(
        string $originalName,
        string $mimeType,
        int $sizeBytes,
        string $category = 'file',
        string $visibility = 'private'
    ): array {
        $category = in_array($category, ['image', 'video', 'file'], true) ? $category : 'file';
        $visibility = in_array($visibility, ['private', 'public'], true) ? $visibility : 'private';

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $rules = $this->rulesForCategory($category);

        if (! in_array($ext, $rules['extensions'], true)) {
            throw ValidationException::withMessages([
                'file' => ['Định dạng tập tin không được phép tải lên.'],
            ]);
        }

        if (! in_array($mimeType, $rules['mimes'], true)) {
            throw ValidationException::withMessages([
                'file' => ["Loại MIME ({$mimeType}) không được phép tải lên."],
            ]);
        }

        if ($sizeBytes <= 0 || ($sizeBytes / 1024) > $rules['max_kb']) {
            throw ValidationException::withMessages([
                'file' => ["Dung lượng tập tin phải lớn hơn 0 và không vượt quá {$rules['max_kb']} KB."],
            ]);
        }

        $this->assertWithinQuota($sizeBytes);

        $uuid = (string) Str::uuid();
        $targetExt = $ext === 'jpeg' ? 'jpg' : $ext;
        $tempKey = "temp/{$category}/".date('Y/m')."/{$uuid}.{$targetExt}";
        $disk = $this->resolveDisk($visibility);
        $expiresAt = now()->addMinutes((int) config('security.upload.presign_expire_minutes', 15));

        if ($this->usesCloudStorage()) {
            $presigned = Storage::disk($disk)->temporaryUploadUrl(
                $tempKey,
                $expiresAt,
                ['ContentType' => $mimeType]
            );

            return [
                'mode' => 'cloud',
                'disk' => $disk,
                'temp_key' => $tempKey,
                'upload_url' => $presigned['url'],
                'headers' => $presigned['headers'] ?: ['Content-Type' => $mimeType],
                'expires_at' => $expiresAt->toIso8601String(),
            ];
        }

        $signedUrl = URL::temporarySignedRoute(
            'api.v1.media.local-upload',
            $expiresAt,
            [
                'disk' => $disk,
                'temp_key' => $tempKey,
            ]
        );

        return [
            'mode' => 'local',
            'disk' => $disk,
            'temp_key' => $tempKey,
            'upload_url' => $signedUrl,
            'headers' => ['Content-Type' => $mimeType],
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * Chốt lưu file sau khi client upload xong: move từ temp/ sang uploads/
     * và ghi nhận metadata vào bảng media_files.
     */
    public function confirmPresignedUpload(
        string $tempKey,
        string $originalName,
        string $category = 'file',
        string $visibility = 'private',
        string $moduleCode = 'general',
        ?int $userId = null
    ): MediaFile {
        $category = in_array($category, ['image', 'video', 'file'], true) ? $category : 'file';
        $visibility = in_array($visibility, ['private', 'public'], true) ? $visibility : 'private';

        if (! str_starts_with($tempKey, 'temp/') || str_contains($tempKey, '..')) {
            throw ValidationException::withMessages([
                'temp_key' => ['Đường dẫn tạm không hợp lệ.'],
            ]);
        }

        $disk = $this->resolveDisk($visibility);
        $storage = Storage::disk($disk);

        if (! $storage->exists($tempKey)) {
            throw ValidationException::withMessages([
                'temp_key' => ['Tập tin tạm không tồn tại hoặc đã hết hạn.'],
            ]);
        }

        $finalPath = (string) preg_replace('/^temp\//', 'uploads/', $tempKey, 1);

        try {
            $storage->move($tempKey, $finalPath);
        } catch (\Throwable) {
            // Fallback cho S3-compatible provider (như Supabase Storage) từ chối CopyObject kèm ACL
            $stream = $storage->readStream($tempKey);
            if ($stream === false || $stream === null) {
                throw ValidationException::withMessages([
                    'temp_key' => ['Không thể đọc tập tin tạm để hoàn tất lưu trữ.'],
                ]);
            }
            try {
                $storage->writeStream($finalPath, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
            $storage->delete($tempKey);
        }

        $ext = strtolower(pathinfo($finalPath, PATHINFO_EXTENSION));
        $uuid = pathinfo($finalPath, PATHINFO_FILENAME);
        $sizeBytes = (int) $storage->size($finalPath);
        $mimeType = (string) ($storage->mimeType($finalPath) ?: 'application/octet-stream');

        return MediaFile::query()->create([
            'uuid' => Str::isUuid($uuid) ? $uuid : (string) Str::uuid(),
            'disk' => $disk,
            'path' => $finalPath,
            'original_name' => $this->sanitizeFilename($originalName),
            'mime_type' => $mimeType,
            'extension' => $ext,
            'size_bytes' => $sizeBytes,
            'sha256' => null,
            'category' => $category,
            'visibility' => $visibility,
            'module_code' => $moduleCode,
            'uploaded_by' => $userId,
        ]);
    }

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

        $this->assertWithinQuota((int) $file->getSize());

        $realMime = $this->detectRealMime($file->getRealPath());
        if (! in_array($realMime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'file' => ["Loại MIME thực tế ({$realMime}) không hợp lệ hoặc bị giả mạo."],
            ]);
        }

        $visibility = in_array($visibility, ['private', 'public'], true) ? $visibility : 'private';
        $disk = $this->resolveDisk($visibility);

        $uuid = (string) Str::uuid();
        $folder = 'secure_uploads/files/'.date('Y/m');
        $storedName = "{$uuid}.{$ext}";
        $path = $file->storeAs($folder, $storedName, $disk);

        return MediaFile::query()->create([
            'uuid' => $uuid,
            'disk' => $disk,
            'path' => $path,
            'original_name' => $this->sanitizeFilename($file->getClientOriginalName()),
            'mime_type' => $realMime,
            'extension' => $ext,
            'size_bytes' => (int) $file->getSize(),
            'sha256' => hash_file('sha256', $file->getRealPath()) ?: null,
            'category' => 'file',
            'visibility' => $visibility,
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

        $this->assertWithinQuota((int) $file->getSize());

        $realMime = $this->detectRealMime($file->getRealPath());
        $imageInfo = @getimagesize($file->getRealPath());
        if (! in_array($realMime, $allowedMimes, true) || $imageInfo === false) {
            throw ValidationException::withMessages([
                'image' => ['Tập tin không phải là hình ảnh hợp lệ.'],
            ]);
        }

        $visibility = in_array($visibility, ['private', 'public'], true) ? $visibility : 'private';
        $disk = $this->resolveDisk($visibility);

        $uuid = (string) Str::uuid();
        $folder = 'secure_uploads/images/'.date('Y/m');
        $targetExt = $ext === 'jpeg' ? 'jpg' : $ext;
        $relativePath = "{$folder}/{$uuid}.{$targetExt}";

        // Re-encode ảnh qua GD để loại bỏ EXIF và chống polyglot/webshell nhúng trong ảnh
        $sanitizedBytes = $this->reencodeImage($file->getRealPath(), $realMime);
        Storage::disk($disk)->put($relativePath, $sanitizedBytes);

        return MediaFile::query()->create([
            'uuid' => $uuid,
            'disk' => $disk,
            'path' => $relativePath,
            'original_name' => $this->sanitizeFilename($file->getClientOriginalName()),
            'mime_type' => $realMime,
            'extension' => $targetExt,
            'size_bytes' => strlen($sanitizedBytes),
            'sha256' => hash('sha256', $sanitizedBytes),
            'category' => 'image',
            'visibility' => $visibility,
            'module_code' => $moduleCode,
            'uploaded_by' => $userId,
        ]);
    }

    /**
     * @return array{extensions: array<int, string>, mimes: array<int, string>, max_kb: int}
     */
    private function rulesForCategory(string $category): array
    {
        return match ($category) {
            'image' => [
                'extensions' => (array) config('security.upload.allowed_image_extensions', ['jpg', 'jpeg', 'png', 'webp']),
                'mimes' => (array) config('security.upload.allowed_image_mimes', ['image/jpeg', 'image/png', 'image/webp']),
                'max_kb' => (int) config('security.upload.max_image_size_kb', 5120),
            ],
            'video' => [
                'extensions' => (array) config('security.upload.allowed_video_extensions', ['mp4', 'webm', 'mov']),
                'mimes' => (array) config('security.upload.allowed_video_mimes', ['video/mp4', 'video/webm', 'video/quicktime']),
                'max_kb' => (int) config('security.upload.max_video_size_kb', 102400),
            ],
            default => [
                'extensions' => (array) config('security.upload.allowed_file_extensions', []),
                'mimes' => (array) config('security.upload.allowed_file_mimes', []),
                'max_kb' => (int) config('security.upload.max_file_size_kb', 10240),
            ],
        };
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
