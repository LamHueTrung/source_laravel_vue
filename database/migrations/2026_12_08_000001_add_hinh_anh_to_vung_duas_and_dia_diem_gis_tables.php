<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vung_duas') && ! Schema::hasColumn('vung_duas', 'hinh_anh')) {
            Schema::table('vung_duas', function (Blueprint $table): void {
                $table->json('hinh_anh')->nullable()->after('ghi_chu');
            });
        }

        if (Schema::hasTable('dia_diem_gis') && ! Schema::hasColumn('dia_diem_gis', 'hinh_anh')) {
            Schema::table('dia_diem_gis', function (Blueprint $table): void {
                $table->json('hinh_anh')->nullable()->after('ghi_chu');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vung_duas') && Schema::hasColumn('vung_duas', 'hinh_anh')) {
            Schema::table('vung_duas', function (Blueprint $table): void {
                $table->dropColumn('hinh_anh');
            });
        }

        if (Schema::hasTable('dia_diem_gis') && Schema::hasColumn('dia_diem_gis', 'hinh_anh')) {
            Schema::table('dia_diem_gis', function (Blueprint $table): void {
                $table->dropColumn('hinh_anh');
            });
        }
    }
};
