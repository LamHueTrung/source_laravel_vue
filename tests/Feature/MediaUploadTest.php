<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use App\Models\User;
use App\Services\SecureUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MediaUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolve_disk_switches_by_app_env(): void
    {
        $service = app(SecureUploadService::class);

        // Mặc định trong test (APP_ENV=testing != production) -> dùng local/public
        $this->assertFalse($service->usesCloudStorage());
        $this->assertSame('public', $service->resolveDisk('public'));
        $this->assertSame('local', $service->resolveDisk('private'));

        // Khi APP_ENV=production -> dùng cloud_public / cloud_private
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->assertTrue($service->usesCloudStorage());
            $this->assertSame('cloud_public', $service->resolveDisk('public'));
            $this->assertSame('cloud_private', $service->resolveDisk('private'));
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_local_presign_upload_confirm_url_and_delete_flow(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(), 'sanctum');

        // 1. Xin presigned upload URL
        $presignResponse = $this->postJson('/api/v1/media/presign', [
            'original_name' => 'demo-video.mp4',
            'mime_type' => 'video/mp4',
            'size_bytes' => 1024,
            'category' => 'video',
            'visibility' => 'public',
        ]);

        $presignResponse->assertOk()
            ->assertJsonPath('data.mode', 'local')
            ->assertJsonPath('data.disk', 'public');

        $uploadUrl = $presignResponse->json('data.upload_url');
        $tempKey = $presignResponse->json('data.temp_key');

        $this->assertStringStartsWith('temp/video/', $tempKey);

        // 2. PUT binary lên signed local-upload URL
        $this->call('PUT', $uploadUrl, [], [], [], [
            'CONTENT_TYPE' => 'video/mp4',
        ], 'fake-mp4-binary-content')->assertOk();

        Storage::disk('public')->assertExists($tempKey);

        // 3. Confirm để move từ temp/ sang uploads/ và lưu MediaFile
        $confirmResponse = $this->postJson('/api/v1/media/confirm', [
            'temp_key' => $tempKey,
            'original_name' => 'demo-video.mp4',
            'category' => 'video',
            'visibility' => 'public',
            'module_code' => 'txng',
        ]);

        $confirmResponse->assertCreated()
            ->assertJsonPath('data.disk', 'public')
            ->assertJsonPath('data.visibility', 'public')
            ->assertJsonPath('data.category', 'video');

        $finalPath = $confirmResponse->json('data.path');
        $uuid = $confirmResponse->json('data.uuid');

        $this->assertStringStartsWith('uploads/video/', $finalPath);
        Storage::disk('public')->assertMissing($tempKey);
        Storage::disk('public')->assertExists($finalPath);

        // 4. Lấy URL hiển thị & kiểm tra quota
        $this->getJson("/api/v1/media/{$uuid}/url")
            ->assertOk()
            ->assertJsonPath('data.uuid', $uuid);

        $this->getJson('/api/v1/media/quota')
            ->assertOk()
            ->assertJsonPath('data.used_bytes', strlen('fake-mp4-binary-content'));

        // 5. Xóa file giải phóng dung lượng
        $this->deleteJson("/api/v1/media/{$uuid}")
            ->assertOk()
            ->assertJsonPath('data.used_bytes', 0);

        Storage::disk('public')->assertMissing($finalPath);
        $this->assertDatabaseMissing('media_files', ['uuid' => $uuid]);
    }

    public function test_presign_blocks_upload_when_storage_quota_exceeded(): void
    {
        config(['security.upload.storage_quota_mb' => 1]); // 1MB = 1048576 bytes
        $this->actingAs(User::factory()->create(), 'sanctum');

        MediaFile::query()->create([
            'uuid' => (string) Str::uuid(),
            'disk' => 'public',
            'path' => 'uploads/video/2026/12/existing.mp4',
            'original_name' => 'existing.mp4',
            'mime_type' => 'video/mp4',
            'extension' => 'mp4',
            'size_bytes' => 1000000, // ~0.95MB
            'category' => 'video',
            'visibility' => 'public',
            'module_code' => 'general',
        ]);

        // Quota summary phải báo is_warning = true (>= 80%)
        $this->getJson('/api/v1/media/quota')
            ->assertOk()
            ->assertJsonPath('data.is_warning', true)
            ->assertJsonPath('data.is_full', false);

        // Upload thêm 100KB -> vượt 1MB -> bị chặn 422
        $this->postJson('/api/v1/media/presign', [
            'original_name' => 'over-quota.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 100000,
            'category' => 'image',
            'visibility' => 'public',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['file']);
    }

    public function test_presign_rejects_disallowed_extension_and_oversized_file(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');

        $this->postJson('/api/v1/media/presign', [
            'original_name' => 'shell.php',
            'mime_type' => 'application/x-httpd-php',
            'size_bytes' => 500,
            'category' => 'file',
            'visibility' => 'private',
        ])->assertStatus(422);

        $this->postJson('/api/v1/media/presign', [
            'original_name' => 'huge.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 50 * 1024 * 1024,
            'category' => 'image',
            'visibility' => 'public',
        ])->assertStatus(422);
    }

    public function test_cleanup_temp_media_command_runs_successfully(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->artisan('media:cleanup-temp')
            ->assertExitCode(0);
    }
}
