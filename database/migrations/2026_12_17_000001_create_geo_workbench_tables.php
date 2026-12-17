<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('geo_workbench_projects')) {
            Schema::create('geo_workbench_projects', function (Blueprint $table) {
                $table->id();
                $table->string('name', 200);
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('input_type', 40)->default('satellite_tile'); // satellite_tile|geotiff|image_geo|image_pixel
                $table->string('crs', 40)->default('EPSG:4326'); // EPSG:4326|PIXEL
                $table->string('ward_code', 50)->nullable()->index();
                $table->json('bbox_json')->nullable();
                $table->string('source_image_path', 500)->nullable();
                $table->string('boundary_geojson_path', 500)->nullable();
                $table->string('input_vector_path', 500)->nullable();
                $table->string('osm_offline_path', 500)->nullable();
                $table->json('config_json')->nullable();
                $table->string('status', 30)->default('draft')->index(); // draft|running|completed|failed
                $table->text('last_message')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('geo_workbench_layers')) {
            Schema::create('geo_workbench_layers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id')->index();
                $table->string('name', 200);
                $table->string('layer_type', 50)->default('custom'); // river|road|canopy|building|boundary|custom
                $table->string('geometry_type', 30)->default('Polygon'); // Polygon|LineString|Mixed
                $table->json('style_json')->nullable();
                $table->boolean('is_visible')->default(true);
                $table->unsignedInteger('feature_count')->default(0);
                $table->timestamps();

                $table->foreign('project_id')
                    ->references('id')
                    ->on('geo_workbench_projects')
                    ->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('geo_workbench_features')) {
            Schema::create('geo_workbench_features', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('layer_id')->index();
                $table->string('external_osm_id', 80)->nullable()->index();
                $table->string('name', 255)->nullable();
                $table->longText('geometry_json');
                $table->json('properties_json')->nullable();
                $table->boolean('is_manual_edited')->default(false);
                $table->timestamps();

                $table->foreign('layer_id')
                    ->references('id')
                    ->on('geo_workbench_layers')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('geo_workbench_features');
        Schema::dropIfExists('geo_workbench_layers');
        Schema::dropIfExists('geo_workbench_projects');
    }
};
