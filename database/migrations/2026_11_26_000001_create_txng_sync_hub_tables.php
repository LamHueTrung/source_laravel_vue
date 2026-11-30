<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('txng_connections', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('province_code', 20)->default('87')->comment('87 = Đồng Tháp, 66 = Đắk Lắk');
            $table->string('province_name', 120)->default('Đồng Tháp');
            $table->string('environment', 20)->default('uat')->comment('uat | prod');
            $table->string('base_url', 255)->default('https://uat-txngmvan.netacom.vn');
            $table->string('key_id', 150)->nullable();
            $table->string('sender_tax_code', 50)->nullable();
            $table->string('sender_name', 255)->nullable();
            $table->string('private_key_path', 255)->default('storage/app/private/keys/mvan_private.pem');
            $table->string('public_key_path', 255)->default('storage/app/private/keys/mvan_public.pem');
            $table->string('callback_username', 100)->nullable();
            $table->text('callback_password_encrypted')->nullable();
            $table->decimal('vn2000_meridian', 6, 2)->default(105.00)->comment('Kinh tuyến trục VN-2000 múi 3 độ');
            $table->json('province_bounds')->nullable()->comment('Khung WGS84 {lat:[min,max], lng:[min,max]}');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_ping_at')->nullable();
            $table->string('last_ping_status', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('txng_data_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('driver', 30)->comment('database | api | excel');
            $table->text('config_encrypted')->nullable()->comment('JSON thông số kết nối đã mã hóa');
            $table->text('query_or_endpoint')->nullable()->comment('Bảng/SQL SELECT hoặc URL endpoint hoặc đường dẫn file');
            $table->json('sample_schema')->nullable()->comment('Danh sách cột tự dò từ nguồn');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('txng_message_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('type_code', 20)->index();
            $table->string('name', 180);
            $table->string('domain_group', 50)->default('trong_trot')->comment('trong_trot | thuy_san | chan_nuoi | doanh_nghiep | chung');
            $table->string('depends_on_type_code', 20)->nullable()->comment('VD: 401 phụ thuộc 101 đã DUYET');
            $table->longText('xml_template');
            $table->longText('xsd_content')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('txng_mapping_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 180);
            $table->foreignId('connection_id')->constrained('txng_connections')->cascadeOnDelete();
            $table->foreignId('data_source_id')->constrained('txng_data_sources')->cascadeOnDelete();
            $table->foreignId('message_template_id')->constrained('txng_message_templates')->cascadeOnDelete();
            $table->string('key_field', 100)->comment('Tên cột khóa chính duy nhất của bản ghi nguồn');
            $table->json('filter_rules')->nullable()->comment('Bộ lọc sản phẩm/trạng thái');
            $table->json('field_mappings')->nullable()->comment('[{source, target, transform, transform_arg, required, default}]');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('txng_dictionaries', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 60)->index()->comment('LOAI_CAY | GIONG | CONG_VIEC | CHUNG_NHAN | QUOC_GIA | LOAI_DAT');
            $table->string('source_value', 255);
            $table->string('target_code', 100)->nullable();
            $table->string('target_name', 255);
            $table->string('status', 20)->default('approved')->comment('auto | approved | ignored');
            $table->timestamps();
            $table->unique(['category', 'source_value'], 'txng_dict_cat_source_uq');
        });

        Schema::create('txng_sync_entities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mapping_profile_id')->constrained('txng_mapping_profiles')->cascadeOnDelete();
            $table->string('entity_key', 120);
            $table->string('payload_hash', 64)->nullable();
            $table->string('sync_status', 30)->default('PENDING')->index();
            $table->string('core_code', 120)->nullable();
            $table->unsignedBigInteger('last_message_id')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->unique(['mapping_profile_id', 'entity_key'], 'txng_sync_profile_key_uq');
        });

        Schema::create('txng_sync_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mapping_profile_id')->nullable()->constrained('txng_mapping_profiles')->nullOnDelete();
            $table->string('entity_key', 120)->nullable()->index();
            $table->string('direction', 10)->default('OUT')->comment('OUT | IN');
            $table->string('type_code', 20)->index();
            $table->string('hinh_thuc', 20)->default('MOI')->comment('MOI | THAY_THE');
            $table->longText('request_xml')->nullable();
            $table->timestamp('request_at')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('status', 30)->nullable()->index();
            $table->string('response_code', 50)->nullable();
            $table->text('response_message')->nullable();
            $table->string('message_code_ref', 120)->nullable()->index();
            $table->string('result', 30)->nullable()->index();
            $table->longText('response_xml_from_core')->nullable();
            $table->unsignedInteger('poll_count')->default(0);
            $table->timestamp('next_poll_at')->nullable()->index();
            $table->string('created_by', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('txng_sync_messages');
        Schema::dropIfExists('txng_sync_entities');
        Schema::dropIfExists('txng_dictionaries');
        Schema::dropIfExists('txng_mapping_profiles');
        Schema::dropIfExists('txng_message_templates');
        Schema::dropIfExists('txng_data_sources');
        Schema::dropIfExists('txng_connections');
    }
};
