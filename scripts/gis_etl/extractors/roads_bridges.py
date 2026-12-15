"""Lớp 2: Đường lộ & Cầu mới (Vietmap / Goong Maps Vector Tiles .pbf).

Kỹ thuật: Tính lưới tile (z, x, y) phủ bbox 105.68–106.29, 9.87–10.34,
tải & giải mã .pbf bằng mapbox-vector-tile, chuyển pixel -> WGS84 (EPSG:4326).
"""

from __future__ import annotations

import hashlib
import math
import os
from typing import Any

import mapbox_vector_tile
import requests
from shapely.geometry import LineString, MultiLineString, Point
from shapely.ops import transform

from core.config import BBox, compute_geom_hash, get_vinh_long_bbox
from core.postgis_writer import PostGISWriter

LAYER_NAME = "roads_bridges"
SOURCE_NAME = "vector_tiles_roads_bridges"


def _deg2tile(lng: float, lat: float, z: int) -> tuple[int, int]:
    lat_rad = math.radians(lat)
    n = 2.0**z
    x = int((lng + 180.0) / 360.0 * n)
    y = int((1.0 - math.asinh(math.tan(lat_rad)) / math.pi) / 2.0 * n)
    return x, y


def _tile_pixel_to_wgs84(px: float, py: float, z: int, tx: int, ty: int, extent: int = 4096) -> tuple[float, float]:
    n = 2.0**z
    x_norm = tx + (px / extent)
    # mapbox-vector-tile trả trục y từ dưới lên (y_coord_down=False)
    y_norm = ty + (1.0 - (py / extent))
    lng = x_norm / n * 360.0 - 180.0
    lat_rad = math.atan(math.sinh(math.pi * (1.0 - 2.0 * y_norm / n)))
    lat = math.degrees(lat_rad)
    return lng, lat


def _iter_tiles(bbox: BBox, z: int) -> list[tuple[int, int]]:
    x_min, y_max = _deg2tile(bbox.min_lng, bbox.min_lat, z)
    x_max, y_min = _deg2tile(bbox.max_lng, bbox.max_lat, z)
    return [(x, y) for x in range(x_min, x_max + 1) for y in range(y_min, y_max + 1)]


def run(writer: PostGISWriter) -> dict[str, Any]:
    template = os.getenv("ROAD_TILE_URL_TEMPLATE", "").strip()
    api_key = os.getenv("VIETMAP_API_KEY", "").strip() or os.getenv("GOONG_API_KEY", "").strip()
    zoom = int(os.getenv("ROAD_TILE_ZOOM", "14"))

    log_id, t0 = writer.start_sync_log(LAYER_NAME, SOURCE_NAME, {"zoom": zoom})

    if not template:
        msg = "Chưa cấu hình ROAD_TILE_URL_TEMPLATE trong .env"
        writer.finish_sync_log(log_id, t0, "skipped", error_message=msg)
        return {"layer": LAYER_NAME, "status": "skipped", "message": msg}

    try:
        bbox = get_vinh_long_bbox()
        tiles = _iter_tiles(bbox, zoom)
        session = requests.Session()
        rows: list[dict[str, Any]] = []
        seen: set[str] = set()

        for tx, ty in tiles:
            url = template.format(z=zoom, x=tx, y=ty, api_key=api_key)
            resp = session.get(url, timeout=30)
            if resp.status_code in (204, 404):
                continue
            resp.raise_for_status()

            decoded = mapbox_vector_tile.decode(resp.content)
            for layer_key, layer_data in decoded.items():
                if not any(k in layer_key.lower() for k in ("road", "transport", "bridge", "street")):
                    continue
                extent = int(layer_data.get("extent", 4096))
                for feat in layer_data.get("features", []):
                    geom_dict = feat.get("geometry")
                    if not geom_dict:
                        continue
                    geom = _convert_mvt_geom(geom_dict, zoom, tx, ty, extent)
                    if geom is None or geom.is_empty:
                        continue

                    props = feat.get("properties") or {}
                    is_bridge = (
                        str(props.get("brunnel", "")).lower() == "bridge"
                        or str(props.get("bridge", "")).lower() in ("1", "true", "yes")
                        or "cầu" in str(props.get("name", "")).lower()
                    )
                    feature_type = "bridge" if is_bridge else "road"
                    ext_id = str(
                        feat.get("id")
                        or hashlib.md5(f"{feature_type}:{geom.wkt[:120]}".encode()).hexdigest()
                    )[:160]

                    if ext_id in seen:
                        continue
                    seen.add(ext_id)

                    rows.append(
                        {
                            "source": SOURCE_NAME,
                            "external_id": ext_id,
                            "geom_hash": compute_geom_hash(geom),
                            "feature_type": feature_type,
                            "ten_tuyen_cau": props.get("name") or props.get("name:vi") or props.get("ref"),
                            "cap_duong": props.get("class") or props.get("subclass") or props.get("highway"),
                            "chieu_dai_m": None,
                            "be_rong_m": None,
                            "properties": props,
                            "wkt": geom.wkt,
                        }
                    )

        upserted = writer.upsert_roads_bridges(rows)
        writer.finish_sync_log(
            log_id, t0, "success", fetched_count=len(rows), upserted_count=upserted, meta={"tiles": len(tiles)}
        )
        return {"layer": LAYER_NAME, "status": "success", "tiles": len(tiles), "upserted": upserted}
    except Exception as exc:
        writer.finish_sync_log(log_id, t0, "failed", error_message=str(exc))
        raise


def _convert_mvt_geom(geom_dict: dict[str, Any], z: int, tx: int, ty: int, extent: int):
    gtype = geom_dict.get("type")
    coords = geom_dict.get("coordinates")
    if not coords:
        return None

    def _xf(x, y, _z=None):
        return _tile_pixel_to_wgs84(x, y, z, tx, ty, extent)

    if gtype == "Point":
        return transform(_xf, Point(coords))
    if gtype == "LineString" and len(coords) >= 2:
        return transform(_xf, LineString(coords))
    if gtype == "MultiLineString":
        lines = [LineString(line) for line in coords if len(line) >= 2]
        return transform(_xf, MultiLineString(lines)) if lines else None
    return None
