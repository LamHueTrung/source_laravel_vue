<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('two_factor_recovery_codes')) {
            Schema::create('two_factor_recovery_codes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('code_hash', 255);
                $table->timestamp('used_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ip_blocks')) {
            Schema::create('ip_blocks', function (Blueprint $table) {
                $table->id();
                $table->string('ip_address', 45)->index();
                $table->string('reason', 255)->nullable();
                $table->unsignedInteger('attempts')->default(1);
                $table->timestamp('blocked_until')->nullable()->index();
                $table->boolean('is_permanent')->default(false);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('media_files')) {
            Schema::create('media_files', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('disk', 40)->default('local');
                $table->string('path', 500);
                $table->string('original_name', 255);
                $table->string('mime_type', 120);
                $table->string('extension', 20);
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->string('sha256', 64)->nullable()->index();
                $table->string('category', 30)->default('file')->index(); // file, image
                $table->string('visibility', 20)->default('private')->index(); // private, public
                $table->string('module_code', 80)->nullable()->index();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                if (! Schema::hasColumn('audit_logs', 'request_id')) {
                    $table->string('request_id', 64)->nullable()->after('id')->index();
                }
                if (! Schema::hasColumn('audit_logs', 'http_method')) {
                    $table->string('http_method', 10)->nullable()->after('module');
                }
                if (! Schema::hasColumn('audit_logs', 'url')) {
                    $table->string('url', 500)->nullable()->after('http_method');
                }
                if (! Schema::hasColumn('audit_logs', 'status_code')) {
                    $table->unsignedSmallInteger('status_code')->nullable()->after('url');
                }
                if (! Schema::hasColumn('audit_logs', 'duration_ms')) {
                    $table->unsignedInteger('duration_ms')->nullable()->after('status_code');
                }
                if (! Schema::hasColumn('audit_logs', 'metadata')) {
                    $table->json('metadata')->nullable()->after('new_values');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                $cols = ['request_id', 'http_method', 'url', 'status_code', 'duration_ms', 'metadata'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('audit_logs', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('media_files');
        Schema::dropIfExists('ip_blocks');
        Schema::dropIfExists('two_factor_recovery_codes');
    }
};
