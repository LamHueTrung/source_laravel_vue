<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('province')) {
            Schema::create('province', function (Blueprint $table) {
                $table->id();
                $table->string('ProvinceCode', 50)->unique();
                $table->string('ProvinceName', 255);
                $table->string('ProvinceName_en', 255)->nullable();
                $table->string('ProvinceName_zh', 255)->nullable();
                $table->string('Description', 500)->nullable();
                $table->string('ProvinceParent', 50)->nullable()->index();
                $table->longText('polygon')->nullable();
                $table->string('toado', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('province');
    }
};
