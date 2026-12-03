<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dia_diem_gis')) {
            Schema::create('dia_diem_gis', function (Blueprint $table) {
                $table->id();
                $table->string('ma_dia_diem', 60)->unique();
                $table->string('ten_dia_diem', 255)->index();
                $table->string('loai_dia_diem', 50)->default('dia_diem')->index();
                $table->string('mau_sac', 20)->default('#2563EB');
                $table->string('dia_chi', 500)->nullable();
                $table->string('province_code', 50)->nullable()->index();
                $table->decimal('dien_tich_m2', 14, 2)->nullable();
                $table->decimal('chu_vi_m', 12, 2)->nullable();
                $table->boolean('hien_thi_ban_do')->default(true)->index();
                $table->string('trang_thai', 50)->default('active')->index();
                $table->string('geometry_type', 30)->nullable();
                $table->longText('polygon')->nullable();
                $table->string('toado', 255)->nullable();
                $table->text('ghi_chu')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dia_diem_gis');
    }
};
