<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'cong_trinh',
        'ao_ho',
        'thua_ruong',
        'vuon_cay',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (Schema::hasTable($tableName)) {
                continue;
            }

            Schema::create($tableName, function (Blueprint $table): void {
                $table->id();
                $table->string('external_id', 100)->unique();
                $table->string('ten', 255)->nullable();
                $table->string('province_code', 20)->default('86')->index();
                $table->string('ward_code', 20)->index();
                $table->string('ward_name', 150)->nullable();
                $table->string('toado', 64)->nullable();
                $table->double('min_lng')->nullable();
                $table->double('min_lat')->nullable();
                $table->double('max_lng')->nullable();
                $table->double('max_lat')->nullable();
                $table->longText('polygon');
                $table->double('area_m2')->nullable();
                $table->float('confidence')->nullable();
                $table->float('ndvi_mean')->nullable();
                $table->float('ndwi_mean')->nullable();
                $table->float('ndbi_mean')->nullable();
                $table->string('source', 80)->default('mt1_sentinel2_sam');
                $table->date('captured_date')->nullable();
                $table->json('properties')->nullable();
                $table->timestamp('synced_release_at')->nullable()->index();
                $table->timestamps();

                $table->index(['min_lng', 'max_lng', 'min_lat', 'max_lat'], 'idx_bbox');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::dropIfExists($tableName);
        }
    }
};
