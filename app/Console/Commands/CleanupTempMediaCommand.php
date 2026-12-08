<?php

namespace App\Console\Commands;

use App\Services\SecureUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupTempMediaCommand extends Command
{
    protected $signature = 'media:cleanup-temp {--hours= : Số giờ giữ lại file tạm (mặc định lấy từ config)}';

    protected $description = 'Xóa các file upload tạm trong thư mục temp/ cũ hơn số giờ quy định để tránh tốn dung lượng.';

    public function handle(SecureUploadService $uploadService): int
    {
        $hours = (int) ($this->option('hours') ?: config('security.upload.temp_retention_hours', 24));
        $cutoff = now()->subHours(max(1, $hours))->getTimestamp();

        $disks = array_unique([
            $uploadService->resolveDisk('public'),
            $uploadService->resolveDisk('private'),
        ]);

        $deletedCount = 0;

        foreach ($disks as $disk) {
            $storage = Storage::disk($disk);

            foreach ($storage->allFiles('temp') as $file) {
                if ($storage->lastModified($file) <= $cutoff) {
                    $storage->delete($file);
                    $deletedCount++;
                }
            }
        }

        $this->info("Đã dọn {$deletedCount} file tạm cũ hơn {$hours} giờ.");

        return self::SUCCESS;
    }
}
