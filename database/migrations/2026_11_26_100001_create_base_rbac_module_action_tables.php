<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('modules')) {
            Schema::create('modules', function (Blueprint $table) {
                $table->id();
                $table->string('code', 80)->unique();
                $table->string('name_vi', 150);
                $table->string('name_en', 150)->nullable();
                $table->string('icon', 80)->nullable();
                $table->string('route_path', 150)->nullable();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_menu')->default(true);
                $table->boolean('is_active')->default(true);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('actions')) {
            Schema::create('actions', function (Blueprint $table) {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('name_vi', 120);
                $table->string('name_en', 120)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('permissions')) {
            Schema::table('permissions', function (Blueprint $table) {
                if (! Schema::hasColumn('permissions', 'module_id')) {
                    $table->foreignId('module_id')->nullable()->after('id')->constrained('modules')->nullOnDelete();
                }
                if (! Schema::hasColumn('permissions', 'action_id')) {
                    $table->foreignId('action_id')->nullable()->after('module_id')->constrained('actions')->nullOnDelete();
                }
                if (! Schema::hasColumn('permissions', 'name_en')) {
                    $table->string('name_en', 180)->nullable()->after('name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            Schema::table('permissions', function (Blueprint $table) {
                if (Schema::hasColumn('permissions', 'module_id')) {
                    $table->dropConstrainedForeignId('module_id');
                }
                if (Schema::hasColumn('permissions', 'action_id')) {
                    $table->dropConstrainedForeignId('action_id');
                }
                if (Schema::hasColumn('permissions', 'name_en')) {
                    $table->dropColumn('name_en');
                }
            });
        }

        Schema::dropIfExists('actions');
        Schema::dropIfExists('modules');
    }
};
