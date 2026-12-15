<?php

namespace Tests\Feature;

use Tests\TestCase;

class VinhLongGisApiTest extends TestCase
{
    public function test_invalid_vector_tile_layer_returns_404(): void
    {
        $response = $this->get('/api/v1/gis-vinh-long/tiles/unknown-layer/14/13022/7730.pbf');

        $response->assertStatus(404);
    }

    public function test_valid_vector_tile_layer_below_min_zoom_returns_204(): void
    {
        $response = $this->get('/api/v1/gis-vinh-long/tiles/buildings/10/813/483.pbf');

        $response->assertStatus(204);
    }

    public function test_bridge_loads_rejects_invalid_bbox(): void
    {
        $response = $this->getJson('/api/v1/gis-vinh-long/bridge-loads?bbox=invalid');

        $response->assertStatus(422);
    }

    public function test_retail_pois_rejects_inverted_bbox(): void
    {
        $response = $this->getJson('/api/v1/gis-vinh-long/retail-pois?bbox=106.29,10.34,105.68,9.87');

        $response->assertStatus(422);
    }

    public function test_feature_detail_rejects_unknown_layer(): void
    {
        $response = $this->getJson('/api/v1/gis-vinh-long/features/unknown/1');

        $response->assertStatus(404);
    }
}
