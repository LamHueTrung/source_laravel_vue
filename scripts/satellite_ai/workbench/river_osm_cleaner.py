"""2-Stage River Denoising + OSM Spatial Join & Segment Clipping.

Stage 1: Verify water presence from FastSAM-OBIA water mask & remove isolated noise/slivers.
Stage 2: Fetch OSM waterways via Overpass API (with local bbox JSON cache) or offline GeoJSON,
         buffer & spatial-join to keep valid river segments, clip/split, and assign OSM names.
"""

from __future__ import annotations

import hashlib
import json
import os
from typing import Any, Dict, List, Optional, Tuple

import requests
from shapely.geometry import LineString, Polygon, mapping, shape
from shapely.ops import unary_union
from shapely.validation import make_valid


OVERPASS_ENDPOINTS = [
    "https://overpass-api.de/api/interpreter",
    "https://overpass.kumi.systems/api/interpreter",
]


def _bbox_cache_path(cache_dir: str, bbox: Tuple[float, float, float, float]) -> str:
    os.makedirs(cache_dir, exist_ok=True)
    key = ",".join(f"{v:.4f}" for v in bbox)
    digest = hashlib.md5(key.encode("utf-8")).hexdigest()[:12]
    return os.path.join(cache_dir, f"osm_water_{digest}.geojson")


def fetch_osm_waterways(
    bbox: Tuple[float, float, float, float],
    cache_dir: str,
    offline_geojson_path: Optional[str] = None,
    log_fn=print,
) -> List[Dict[str, Any]]:
    """Return list of {geometry, osm_id, name, waterway_type} from offline file, cache, or Overpass."""
    if offline_geojson_path and os.path.isfile(offline_geojson_path):
        log_fn(f"[OSM] Đọc dữ liệu OSM offline: {offline_geojson_path}")
        with open(offline_geojson_path, "r", encoding="utf-8") as f:
            data = json.load(f)
        return _parse_osm_geojson(data)

    cache_file = _bbox_cache_path(cache_dir, bbox)
    if os.path.isfile(cache_file):
        log_fn(f"[OSM] Dùng cache OSM local: {os.path.basename(cache_file)}")
        with open(cache_file, "r", encoding="utf-8") as f:
            data = json.load(f)
        return _parse_osm_geojson(data)

    min_lng, min_lat, max_lng, max_lat = bbox
    query = f"""
    [out:json][timeout:30];
    (
      way["waterway"~"river|canal|stream"]({min_lat},{min_lng},{max_lat},{max_lng});
      way["natural"="water"]({min_lat},{min_lng},{max_lat},{max_lng});
    );
    out body;
    >;
    out skel qt;
    """

    raw_json = None
    for url in OVERPASS_ENDPOINTS:
        try:
            log_fn(f"[OSM] Đang tải dữ liệu sông ngòi từ Overpass ({url})...")
            resp = requests.post(url, data={"data": query}, timeout=35)
            if resp.status_code == 200:
                raw_json = resp.json()
                break
        except Exception as exc:
            log_fn(f"[OSM] Lỗi gọi {url}: {exc}")

    if not raw_json:
        log_fn("[OSM] Không tải được dữ liệu Overpass — bỏ qua bước đối chiếu OSM.")
        return []

    geojson_fc = _overpass_to_geojson(raw_json)
    with open(cache_file, "w", encoding="utf-8") as f:
        json.dump(geojson_fc, f, ensure_ascii=False)
    return _parse_osm_geojson(geojson_fc)


def _overpass_to_geojson(data: Dict[str, Any]) -> Dict[str, Any]:
    nodes: Dict[int, Tuple[float, float]] = {}
    for el in data.get("elements", []):
        if el.get("type") == "node":
            nodes[int(el["id"])] = (float(el["lon"]), float(el["lat"]))

    features = []
    for el in data.get("elements", []):
        if el.get("type") != "way":
            continue
        coords = [nodes[nid] for nid in el.get("nodes", []) if nid in nodes]
        if len(coords) < 2:
            continue
        tags = el.get("tags") or {}
        is_closed = coords[0] == coords[-1] and len(coords) >= 4 and tags.get("natural") == "water"
        geom = Polygon(coords) if is_closed else LineString(coords)
        features.append(
            {
                "type": "Feature",
                "geometry": mapping(make_valid(geom)),
                "properties": {
                    "osm_id": f"way/{el['id']}",
                    "name": tags.get("name") or tags.get("name:vi") or "",
                    "waterway_type": tags.get("waterway") or tags.get("natural") or "water",
                },
            }
        )
    return {"type": "FeatureCollection", "features": features}


def _parse_osm_geojson(fc: Dict[str, Any]) -> List[Dict[str, Any]]:
    items = []
    for feat in fc.get("features", []):
        g = feat.get("geometry")
        if not g:
            continue
        props = feat.get("properties") or {}
        items.append(
            {
                "geometry": make_valid(shape(g)),
                "osm_id": str(props.get("osm_id") or props.get("id") or ""),
                "name": str(props.get("name") or props.get("name:vi") or ""),
                "waterway_type": str(props.get("waterway_type") or props.get("waterway") or "water"),
            }
        )
    return items


def clean_river_layer_with_osm(
    input_river_features: List[Dict[str, Any]],
    water_fc: Optional[Dict[str, Any]],
    osm_items: List[Dict[str, Any]],
    buffer_meters: float = 35.0,
    require_osm_name: bool = False,
    boundary_geom: Any = None,
    log_fn=print,
) -> Dict[str, Any]:
    """Run 2-stage denoising on a tangled river layer using water mask + OSM."""
    # Approximate meters to degrees at Vietnam latitude (~10 deg N)
    buffer_deg = max(5.0, float(buffer_meters)) / 111_000.0

    # Stage 1: Build verified water union from FastSAM-OBIA
    water_union = None
    if water_fc and water_fc.get("features"):
        w_geoms = [make_valid(shape(f["geometry"])) for f in water_fc["features"] if f.get("geometry")]
        if w_geoms:
            water_union = make_valid(unary_union(w_geoms))

    candidate_geoms = []
    for item in input_river_features:
        g = item["geometry"]
        if water_union is not None:
            inter = make_valid(g.intersection(water_union.buffer(buffer_deg * 0.25)))
            if not inter.is_empty:
                candidate_geoms.append(inter)
        else:
            candidate_geoms.append(g)

    if not candidate_geoms:
        log_fn("[RiverCleaner] Không còn hình học hợp lệ sau bước xác thực mặt nước.")
        return {"type": "FeatureCollection", "crs": "EPSG:4326", "features": []}

    river_union = make_valid(unary_union(candidate_geoms))
    if boundary_geom is not None:
        river_union = make_valid(river_union.intersection(boundary_geom))

    # Stage 2: Match & clip by OSM waterway segments
    cleaned_features: List[Dict[str, Any]] = []
    if osm_items:
        for idx, osm in enumerate(osm_items, start=1):
            if require_osm_name and not osm["name"].strip():
                continue
            corridor = make_valid(osm["geometry"].buffer(buffer_deg))
            clipped = make_valid(river_union.intersection(corridor))
            if clipped.is_empty:
                continue
            cleaned_features.append(
                {
                    "type": "Feature",
                    "geometry": mapping(clipped),
                    "properties": {
                        "feature_index": idx,
                        "layer_type": "river",
                        "osm_id": osm["osm_id"],
                        "name": osm["name"] or f"Đoạn sông #{idx}",
                        "waterway_type": osm["waterway_type"],
                        "is_denoised": True,
                    },
                }
            )
    else:
        cleaned_features.append(
            {
                "type": "Feature",
                "geometry": mapping(river_union),
                "properties": {
                    "feature_index": 1,
                    "layer_type": "river",
                    "name": "Sông ngòi (đã lọc mặt nước)",
                    "is_denoised": True,
                },
            }
        )

    log_fn(f"[PROGRESS] 95% Hoàn tất lọc nhiễu sông ngòi + OSM: {len(cleaned_features)} đoạn sạch.")
    return {
        "type": "FeatureCollection",
        "crs": "EPSG:4326",
        "features": cleaned_features,
    }
