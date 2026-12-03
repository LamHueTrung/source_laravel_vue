<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vung_duas')) {
            Schema::create('vung_duas', function (Blueprint $table) {
                $table->id();
                $table->string('source_fid', 120)->nullable()->unique();
                $table->string('ma_vung', 80)->unique();
                $table->string('ten_vung', 255)->index();
                $table->string('classification', 50)->default('unclassified')->index();
                $table->string('province_code', 50)->nullable()->index();
                $table->decimal('dien_tich_ha', 12, 4)->nullable();
                $table->string('trang_thai', 50)->default('active')->index();
                $table->string('geometry_type', 30)->nullable()->index();
                $table->longText('polygon')->nullable();
                $table->string('toado', 255)->nullable();
                $table->json('source_properties')->nullable();
                $table->text('ghi_chu')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vung_duas');
    }
};
