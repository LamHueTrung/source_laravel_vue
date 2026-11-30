<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('system_error_logs')) {
            Schema::create('system_error_logs', function (Blueprint $table) {
                $table->id();
                $table->string('trace_id', 40)->unique();
                $table->string('error_code', 60)->index();
                $table->unsignedSmallInteger('http_status')->default(500)->index();
                $table->string('exception_class', 255)->nullable();
                $table->text('message');
                $table->string('file', 500)->nullable();
                $table->unsignedInteger('line')->nullable();
                $table->longText('stack_trace')->nullable();
                $table->string('http_method', 10)->nullable();
                $table->string('url', 500)->nullable();
                $table->json('request_payload')->nullable();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->string('status', 20)->default('new')->index(); // new, investigating, resolved
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('system_error_logs');
    }
};
