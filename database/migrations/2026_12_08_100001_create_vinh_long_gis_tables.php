<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isPgsql = DB::connection()->getDriverName() === 'pgsql';

        if ($isPgsql) {
            DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');
        }

        // 0. Nhật ký đồng bộ ETL
        if (! Schema::hasTable('gis_sync_logs')) {
            Schema::create('gis_sync_logs', function (Blueprint $table) {
                $table->id();
                $table->string('layer_name', 64)->index();
                $table->string('source', 100)->index();
                $table->string('status', 32)->default('running')->index(); // running|success|failed|skipped
                $table->unsignedInteger('fetched_count')->default(0);
                $table->unsignedInteger('upserted_count')->default(0);
                $table->unsignedInteger('duration_ms')->nullable();
                $table->text('error_message')->nullable();
                $table->jsonb('meta')->nullable();
                $table->timestamp('started_at')->useCurrent();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
            });
        }

        // 1. Lớp Quy hoạch & Chỉ giới (Polygon, Polyline -> EPSG:4326)
        if (! Schema::hasTable('gis_planning_zones')) {
            Schema::create('gis_planning_zones', function (Blueprint $table) {
                $table->id();
                $table->string('source', 100);
                $table->string('external_id', 160);
                $table->string('geom_hash', 64)->nullable()->index();
                $table->string('ma_quy_hoach', 100)->nullable()->index();
                $table->string('ten_khu_vuc', 255)->nullable()->index();
                $table->string('loai_quy_hoach', 120)->nullable()->index();
                $table->string('chi_gioi_xay_dung', 255)->nullable();
                $table->string('don_vi_hanh_chinh', 150)->nullable()->index();
                $table->unsignedSmallInteger('nam_phe_duyet')->nullable()->index();
                $table->jsonb('properties')->nullable();
                $table->timestamps();

                $table->unique(['source', 'external_id'], 'gis_planning_zones_source_ext_unique');
            });

            if ($isPgsql) {
                DB::statement('ALTER TABLE gis_planning_zones ADD COLUMN geom geometry(Geometry, 4326)');
                DB::statement('CREATE INDEX gis_planning_zones_geom_gix ON gis_planning_zones USING GIST (geom)');
            }
        }

        // 2. Lớp Đường lộ & Cầu mới (Polyline, Point -> EPSG:4326)
        if (! Schema::hasTable('gis_roads_bridges')) {
            Schema::create('gis_roads_bridges', function (Blueprint $table) {
                $table->id();
                $table->string('source', 100);
                $table->string('external_id', 160);
                $table->string('geom_hash', 64)->nullable()->index();
                $table->string('feature_type', 32)->default('road')->index(); // road|bridge
                $table->string('ten_tuyen_cau', 255)->nullable()->index();
                $table->string('cap_duong', 80)->nullable()->index();
                $table->decimal('chieu_dai_m', 12, 2)->nullable();
                $table->decimal('be_rong_m', 10, 2)->nullable();
                $table->jsonb('properties')->nullable();
                $table->timestamps();

                $table->unique(['source', 'external_id'], 'gis_roads_bridges_source_ext_unique');
            });

            if ($isPgsql) {
                DB::statement('ALTER TABLE gis_roads_bridges ADD COLUMN geom geometry(Geometry, 4326)');
                DB::statement('CREATE INDEX gis_roads_bridges_geom_gix ON gis_roads_bridges USING GIST (geom)');
            }
        }

        // 3. Lớp Tải trọng & Tĩnh không cầu (Spatial Join vào gis_roads_bridges)
        if (! Schema::hasTable('gis_bridge_loads')) {
            Schema::create('gis_bridge_loads', function (Blueprint $table) {
                $table->id();
                $table->string('source', 100);
                $table->string('external_id', 160);
                $table->unsignedBigInteger('bridge_id')->nullable()->index();
                $table->string('ten_cau', 255)->index();
                $table->string('tuyen_duong_song', 255)->nullable()->index();
                $table->decimal('tai_trong_tan', 8, 2)->nullable()->index();
                $table->decimal('tinh_khong_ngang_m', 8, 2)->nullable();
                $table->decimal('tinh_khong_cao_m', 8, 2)->nullable();
                $table->string('van_ban_cong_bo', 255)->nullable();
                $table->date('ngay_cong_bo')->nullable();
                $table->decimal('spatial_match_distance_m', 10, 2)->nullable();
                $table->jsonb('properties')->nullable();
                $table->timestamps();

                $table->unique(['source', 'external_id'], 'gis_bridge_loads_source_ext_unique');
                $table->foreign('bridge_id', 'gis_bridge_loads_bridge_fk')
                    ->references('id')
                    ->on('gis_roads_bridges')
                    ->nullOnDelete();
            });

            if ($isPgsql) {
                DB::statement('ALTER TABLE gis_bridge_loads ADD COLUMN geom geometry(Point, 4326)');
                DB::statement('CREATE INDEX gis_bridge_loads_geom_gix ON gis_bridge_loads USING GIST (geom)');
            }
        }

        // 4. Lớp Nhà cửa hiện trạng (Google Open Buildings v3 + Overture Maps, confidence >= 0.75)
        if (! Schema::hasTable('gis_buildings')) {
            Schema::create('gis_buildings', function (Blueprint $table) {
                $table->id();
                $table->string('source', 100);
                $table->string('external_id', 160);
                $table->string('geom_hash', 64)->nullable()->index();
                $table->double('confidence')->nullable()->index();
                $table->double('area_m2')->nullable();
                $table->double('height_m')->nullable();
                $table->string('building_class', 80)->nullable()->index();
                $table->jsonb('properties')->nullable();
                $table->timestamps();

                $table->unique(['source', 'external_id'], 'gis_buildings_source_ext_unique');
            });

            if ($isPgsql) {
                DB::statement('ALTER TABLE gis_buildings ADD COLUMN geom geometry(MultiPolygon, 4326)');
                DB::statement('CREATE INDEX gis_buildings_geom_gix ON gis_buildings USING GIST (geom)');
            }
        }

        // 5. Lớp Tạp hóa & Điểm bán lẻ (Goong Places API + Danh bạ hộ kinh doanh thuế khoán)
        if (! Schema::hasTable('gis_retail_pois')) {
            Schema::create('gis_retail_pois', function (Blueprint $table) {
                $table->id();
                $table->string('source', 100);
                $table->string('external_id', 160);
                $table->string('geom_hash', 64)->nullable()->index();
                $table->string('ten_cua_hang', 255)->index();
                $table->string('loai_hinh', 80)->default('tap_hoa')->index();
                $table->string('ma_so_thue', 40)->nullable()->index();
                $table->string('dia_chi_day_du', 500)->nullable();
                $table->string('ap_khom', 150)->nullable()->index();
                $table->string('xa_phuong', 150)->nullable()->index();
                $table->string('huyen_thi', 150)->nullable()->index();
                $table->string('dien_thoai', 40)->nullable();
                $table->jsonb('properties')->nullable();
                $table->timestamps();

                $table->unique(['source', 'external_id'], 'gis_retail_pois_source_ext_unique');
            });

            if ($isPgsql) {
                DB::statement('ALTER TABLE gis_retail_pois ADD COLUMN geom geometry(Point, 4326)');
                DB::statement('CREATE INDEX gis_retail_pois_geom_gix ON gis_retail_pois USING GIST (geom)');
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gis_retail_pois');
        Schema::dropIfExists('gis_buildings');
        Schema::dropIfExists('gis_bridge_loads');
        Schema::dropIfExists('gis_roads_bridges');
        Schema::dropIfExists('gis_planning_zones');
        Schema::dropIfExists('gis_sync_logs');
    }
};
