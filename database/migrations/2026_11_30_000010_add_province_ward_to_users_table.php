<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'province_code')) {
                $table->string('province_code', 50)->nullable()->index()->after('phone');
            }
            if (! Schema::hasColumn('users', 'ward_code')) {
                $table->string('ward_code', 50)->nullable()->index()->after('province_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'ward_code')) {
                $table->dropColumn('ward_code');
            }
            if (Schema::hasColumn('users', 'province_code')) {
                $table->dropColumn('province_code');
            }
        });
    }
};
