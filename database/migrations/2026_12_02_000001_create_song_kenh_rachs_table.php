<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('song_kenh_rachs')) {
            Schema::create('song_kenh_rachs', function (Blueprint $table) {
                $table->id();
                $table->string('osm_uid', 64)->nullable()->unique();
                $table->string('ma_tuyen', 60)->unique();
                $table->string('ten_tuyen', 255)->index();
                $table->string('loai_thuy_he', 50)->default('kenh')->index();
                $table->string('cap_quan_ly', 50)->nullable()->index();
                $table->string('province_code', 50)->nullable()->index();
                $table->decimal('chieu_dai_m', 12, 2)->nullable();
                $table->decimal('be_rong_m', 10, 2)->nullable();
                $table->decimal('dien_tich_m2', 14, 2)->nullable();
                $table->string('trang_thai', 50)->default('binh_thuong')->index();
                $table->string('geometry_type', 30)->nullable()->index();
                $table->longText('polygon')->nullable();
                $table->string('toado', 255)->nullable();
                $table->json('osm_tags')->nullable();
                $table->text('ghi_chu')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('song_kenh_rachs');
    }
};
