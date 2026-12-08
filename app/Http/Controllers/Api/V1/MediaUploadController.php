<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Services\SecureUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaUploadController extends Controller
{
    public function __construct(
        private readonly SecureUploadService $uploadService
    ) {}

    public function presign(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'original_name' => ['required', 'string', 'max:255'],
            'mime_type' => ['required', 'string', 'max:120'],
            'size_bytes' => ['required', 'integer', 'min:1'],
            'category' => ['nullable', 'string', 'in:image,video,file'],
            'visibility' => ['nullable', 'string', 'in:public,private'],
        ]);

        $presigned = $this->uploadService->createPresignedUpload(
            originalName: $validated['original_name'],
            mimeType: $validated['mime_type'],
            sizeBytes: (int) $validated['size_bytes'],
            category: $validated['category'] ?? 'file',
            visibility: $validated['visibility'] ?? 'private',
        );

        return response()->json([
            'data' => $presigned,
        ]);
    }

    public function localUpload(Request $request): JsonResponse
    {
        if ($this->uploadService->usesCloudStorage()) {
            abort(404);
        }

        $disk = (string) $request->query('disk', 'local');
        $tempKey = (string) $request->query('temp_key', '');

        if (! in_array($disk, ['local', 'public'], true)) {
            abort(422, 'Disk không hợp lệ.');
        }

        if (! str_starts_with($tempKey, 'temp/') || str_contains($tempKey, '..')) {
            abort(422, 'Đường dẫn tạm không hợp lệ.');
        }

        $content = $request->getContent();
        if ($content === '') {
            abort(422, 'Nội dung tập tin rỗng.');
        }

        Storage::disk($disk)->put($tempKey, $content);

        return response()->json([
            'message' => 'Uploaded to local temporary storage.',
            'temp_key' => $tempKey,
        ]);
    }

    public function confirm(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'temp_key' => ['required', 'string', 'max:500'],
            'original_name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'in:image,video,file'],
            'visibility' => ['nullable', 'string', 'in:public,private'],
            'module_code' => ['nullable', 'string', 'max:100'],
        ]);

        $media = $this->uploadService->confirmPresignedUpload(
            tempKey: $validated['temp_key'],
            originalName: $validated['original_name'],
            category: $validated['category'] ?? 'file',
            visibility: $validated['visibility'] ?? 'private',
            moduleCode: $validated['module_code'] ?? 'general',
            userId: $request->user()?->id,
        );

        return response()->json([
            'data' => [
                'uuid' => $media->uuid,
                'disk' => $media->disk,
                'path' => $media->path,
                'original_name' => $media->original_name,
                'mime_type' => $media->mime_type,
                'size_bytes' => $media->size_bytes,
                'category' => $media->category,
                'visibility' => $media->visibility,
                'url' => $media->getUrl(),
            ],
        ], 201);
    }

    public function url(string $uuid): JsonResponse
    {
        $media = MediaFile::query()
            ->select(['id', 'uuid', 'disk', 'path', 'original_name', 'mime_type', 'visibility'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'uuid' => $media->uuid,
                'visibility' => $media->visibility,
                'url' => $media->getUrl(),
            ],
        ]);
    }

    public function quota(): JsonResponse
    {
        return response()->json([
            'data' => $this->uploadService->getStorageQuotaSummary(),
        ]);
    }

    public function destroy(string $uuid): JsonResponse
    {
        $media = MediaFile::query()
            ->select(['id', 'uuid', 'disk', 'path'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $this->uploadService->deleteMedia($media);

        return response()->json([
            'message' => 'Đã xóa tập tin và giải phóng dung lượng.',
            'data' => $this->uploadService->getStorageQuotaSummary(),
        ]);
    }
}
