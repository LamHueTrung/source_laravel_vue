"""CLI entry point for FastSAM-OBIA GeoWorkbench."""

from __future__ import annotations

import argparse
import json
import os
import sys

# Ensure parent directory is on sys.path for package imports
SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
PARENT_DIR = os.path.dirname(SCRIPT_DIR)
if PARENT_DIR not in sys.path:
    sys.path.insert(0, PARENT_DIR)

from workbench.fastsam_obia_engine import run_fastsam_obia
from workbench.georef_loader import load_geojson_geometries, load_raster
from workbench.river_osm_cleaner import clean_river_layer_with_osm, fetch_osm_waterways


def main() -> int:
    parser = argparse.ArgumentParser(description="FastSAM-OBIA GeoWorkbench Runner")
    parser.add_argument("--config-file", required=True, help="Path to job config JSON")
    parser.add_argument("--output-geojson", required=True, help="Path to write output GeoJSON")
    args = parser.parse_args()

    with open(args.config_file, "r", encoding="utf-8") as f:
        cfg = json.load(f)

    print("[PROGRESS] 5% Đang nạp dữ liệu đầu vào...", flush=True)
    image_path = cfg.get("source_image_path")
    bbox = cfg.get("bbox")
    force_pixel = cfg.get("crs") == "PIXEL"

    raster = load_raster(image_path, bbox=bbox, force_pixel_mode=force_pixel)

    boundary_geom = None
    boundary_path = cfg.get("boundary_geojson_path")
    if boundary_path and os.path.isfile(boundary_path):
        _, boundary_geom = load_geojson_geometries(boundary_path)
        print("[Workbench] Đã nạp lớp ranh giới clip.", flush=True)

    result_fc = run_fastsam_obia(raster, cfg, boundary_geom=boundary_geom, log_fn=lambda m: print(m, flush=True))

    # Optional 2-stage river denoising + OSM clipping
    if cfg.get("enable_river_osm_clean") and raster.crs == "EPSG:4326":
        input_vector_path = cfg.get("input_vector_path")
        if input_vector_path and os.path.isfile(input_vector_path):
            river_feats, _ = load_geojson_geometries(input_vector_path)
        else:
            from shapely.geometry import shape
            from shapely.validation import make_valid
            river_feats = [
                {"geometry": make_valid(shape(ft["geometry"])), "properties": ft.get("properties") or {}}
                for ft in result_fc.get("features", [])
                if ft.get("geometry")
            ]

        osm_items = []
        if cfg.get("use_osm", True) and raster.bbox is not None:
            cache_dir = cfg.get("osm_cache_dir") or os.path.join(os.path.dirname(args.output_geojson), "osm_cache")
            osm_items = fetch_osm_waterways(
                raster.bbox,
                cache_dir=cache_dir,
                offline_geojson_path=cfg.get("osm_offline_path"),
                log_fn=lambda m: print(m, flush=True),
            )

        result_fc = clean_river_layer_with_osm(
            input_river_features=river_feats,
            water_fc=result_fc,
            osm_items=osm_items,
            buffer_meters=float(cfg.get("osm_buffer_meters", 35.0)),
            require_osm_name=bool(cfg.get("require_osm_name", False)),
            boundary_geom=boundary_geom,
            log_fn=lambda m: print(m, flush=True),
        )

    os.makedirs(os.path.dirname(os.path.abspath(args.output_geojson)), exist_ok=True)
    with open(args.output_geojson, "w", encoding="utf-8") as f:
        json.dump(result_fc, f, ensure_ascii=False)

    print(f"[PROGRESS] 100% Hoàn tất! Xuất {len(result_fc.get('features', []))} đối tượng.", flush=True)
    print("=== WORKBENCH_DONE ===", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
