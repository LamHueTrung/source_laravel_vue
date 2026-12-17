"""Automated verification for FastSAM-OBIA GeoWorkbench Python engine."""

import json
import os
import tempfile

import cv2
import numpy as np

from workbench.fastsam_obia_engine import run_fastsam_obia
from workbench.georef_loader import load_geojson_geometries, load_raster
from workbench.river_osm_cleaner import clean_river_layer_with_osm, fetch_osm_waterways


def test_pixel_mode_and_river_osm_pipeline():
    with tempfile.TemporaryDirectory() as tmp:
        # 1. Create synthetic RGB satellite image with a blue-cyan river band
        img = np.full((256, 256, 3), (40, 120, 45), dtype=np.uint8)  # green land
        cv2.rectangle(img, (20, 100), (236, 150), (30, 120, 180), -1)  # cyan-blue river (RGB)
        img_path = os.path.join(tmp, "sample.png")
        cv2.imwrite(img_path, cv2.cvtColor(img, cv2.COLOR_RGB2BGR))

        # Test PIXEL mode (no bbox)
        raster_px = load_raster(img_path, force_pixel_mode=True)
        assert raster_px.crs == "PIXEL"
        fc_px = run_fastsam_obia(
            raster_px,
            {"preset": "river", "geometry_type": "Polygon", "use_fastsam": False, "min_area_px": 50},
            log_fn=lambda _: None,
        )
        assert fc_px["type"] == "FeatureCollection"
        assert fc_px["crs"] == "PIXEL"
        assert len(fc_px["features"]) >= 1

        # Test EPSG:4326 mode with bbox + boundary clip + 2-stage OSM river clean
        bbox = [105.60, 10.40, 105.70, 10.50]
        raster_geo = load_raster(img_path, bbox=bbox)
        assert raster_geo.crs == "EPSG:4326"

        fc_geo = run_fastsam_obia(
            raster_geo,
            {"preset": "river", "geometry_type": "Polygon", "use_fastsam": False, "min_area_px": 50},
            log_fn=lambda _: None,
        )
        assert len(fc_geo["features"]) >= 1

        # Create offline OSM waterway GeoJSON
        osm_path = os.path.join(tmp, "osm_offline.geojson")
        with open(osm_path, "w", encoding="utf-8") as f:
            json.dump(
                {
                    "type": "FeatureCollection",
                    "features": [
                        {
                            "type": "Feature",
                            "geometry": {
                                "type": "LineString",
                                "coordinates": [[105.61, 10.45], [105.69, 10.45]],
                            },
                            "properties": {
                                "osm_id": "way/999001",
                                "name": "Sông Tiền (Test)",
                                "waterway": "river",
                            },
                        }
                    ],
                },
                f,
            )

        osm_items = fetch_osm_waterways(
            raster_geo.bbox,
            cache_dir=os.path.join(tmp, "cache"),
            offline_geojson_path=osm_path,
            log_fn=lambda _: None,
        )
        assert len(osm_items) == 1

        # Noisy river layer (includes real river + fake noise polygon far away)
        noisy_path = os.path.join(tmp, "noisy_river.geojson")
        with open(noisy_path, "w", encoding="utf-8") as f:
            json.dump(
                {
                    "type": "FeatureCollection",
                    "features": [
                        fc_geo["features"][0],
                        {
                            "type": "Feature",
                            "geometry": {
                                "type": "Polygon",
                                "coordinates": [[[105.61, 10.48], [105.62, 10.48], [105.62, 10.49], [105.61, 10.49], [105.61, 10.48]]],
                            },
                            "properties": {"name": "Nhiễu ao"},
                        },
                    ],
                },
                f,
            )

        river_feats, _ = load_geojson_geometries(noisy_path)
        cleaned = clean_river_layer_with_osm(
            input_river_features=river_feats,
            water_fc=fc_geo,
            osm_items=osm_items,
            buffer_meters=2500.0,
            require_osm_name=True,
            log_fn=lambda _: None,
        )
        assert len(cleaned["features"]) == 1
        assert cleaned["features"][0]["properties"]["name"] == "Sông Tiền (Test)"
        assert cleaned["features"][0]["properties"]["is_denoised"] is True


if __name__ == "__main__":
    test_pixel_mode_and_river_osm_pipeline()
    print("ALL WORKBENCH PYTHON TESTS PASSED!")
