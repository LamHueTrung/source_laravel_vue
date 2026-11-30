<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('roles', 'default_route')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->string('default_route', 150)->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('roles', 'default_route')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->dropColumn('default_route');
            });
        }
    }
};
