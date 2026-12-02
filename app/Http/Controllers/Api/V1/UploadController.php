<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Models\SystemConfig;
use App\Services\SecureUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UploadController extends Controller
{
    public function __construct(private readonly SecureUploadService $uploadService) {}

    public function uploadFile(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file'],
            'module_code' => ['nullable', 'string', 'max:80'],
            'visibility' => ['nullable', 'in:private,public'],
        ]);

        $media = $this->uploadService->uploadFile(
            $request->file('file'),
            $request->user()?->id,
            (string) $request->input('module_code', 'general'),
            (string) $request->input('visibility', 'private')
        );

        return response()->json([
            'message' => 'Tải tập tin lên thành công.',
            'data' => $media,
            'url' => url("/api/v1/media/{$media->uuid}"),
        ], 201);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file'],
            'module_code' => ['nullable', 'string', 'max:80'],
            'visibility' => ['nullable', 'in:private,public'],
        ]);

        $media = $this->uploadService->uploadImage(
            $request->file('image'),
            $request->user()?->id,
            (string) $request->input('module_code', 'general'),
            (string) $request->input('visibility', 'private')
        );

        return response()->json([
            'message' => 'Tải hình ảnh lên thành công.',
            'data' => $media,
            'url' => url("/api/v1/media/{$media->uuid}"),
        ], 201);
    }

    public function show(Request $request, string $uuid): StreamedResponse|JsonResponse
    {
        $media = MediaFile::query()->where('uuid', $uuid)->firstOrFail();

        if ($media->visibility === 'private' && ! $request->user()) {
            $isPublicSystemConfig = SystemConfig::query()
                ->where('is_public', true)
                ->where('value', 'like', "%/api/v1/media/{$uuid}%")
                ->exists();

            if (! $isPublicSystemConfig) {
                return response()->json(['message' => 'Không có quyền truy cập tập tin này.'], 403);
            }
        }

        if (! Storage::disk($media->disk)->exists($media->path)) {
            return response()->json(['message' => 'Tập tin không tồn tại.'], 404);
        }

        return Storage::disk($media->disk)->response($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
