"""Lớp 1: Quy hoạch & Chỉ giới (Cổng Quy hoạch Xây dựng Vĩnh Long / WebGIS huyện).

Kỹ thuật: Bắt WFS GetFeature (GeoJSON) và chuyển hệ tọa độ EPSG:9210 -> EPSG:4326.
"""

from __future__ import annotations

import hashlib
import os
from typing import Any

import requests
from pyproj import Transformer
from shapely.geometry import shape
from shapely.ops import transform

from core.config import compute_geom_hash, get_vinh_long_bbox
from core.postgis_writer import PostGISWriter

LAYER_NAME = "planning"
SOURCE_NAME = "vinh_long_planning_wfs"


def run(writer: PostGISWriter) -> dict[str, Any]:
    wfs_url = os.getenv("PLANNING_WFS_URL", "").strip()
    type_name = os.getenv("PLANNING_WFS_LAYER", "").strip()
    source_crs = os.getenv("PLANNING_SOURCE_CRS", "EPSG:9210").strip()

    log_id, t0 = writer.start_sync_log(LAYER_NAME, SOURCE_NAME, {"wfs_url": wfs_url, "source_crs": source_crs})

    if not wfs_url or not type_name:
        msg = "Chưa cấu hình PLANNING_WFS_URL hoặc PLANNING_WFS_LAYER trong .env"
        writer.finish_sync_log(log_id, t0, "skipped", error_message=msg)
        return {"layer": LAYER_NAME, "status": "skipped", "message": msg}

    try:
        bbox = get_vinh_long_bbox()
        params = {
            "service": "WFS",
            "version": "2.0.0",
            "request": "GetFeature",
            "typeNames": type_name,
            "outputFormat": "application/json",
            "bbox": bbox.as_wfs_string(),
        }
        resp = requests.get(wfs_url, params=params, timeout=60)
        resp.raise_for_status()
        payload = resp.json()
        features = payload.get("features", [])

        transformer = None
        if source_crs.upper() != "EPSG:4326":
            transformer = Transformer.from_crs(source_crs, "EPSG:4326", always_xy=True)

        rows: list[dict[str, Any]] = []
        for idx, feat in enumerate(features):
            raw_geom = feat.get("geometry")
            if not raw_geom:
                continue
            geom = shape(raw_geom)
            if geom.is_empty:
                continue
            if transformer is not None:
                geom = transform(transformer.transform, geom)

            props = feat.get("properties") or {}
            ext_id = str(
                feat.get("id")
                or props.get("ma_quy_hoach")
                or props.get("objectid")
                or hashlib.md5(f"{idx}:{geom.wkt[:120]}".encode()).hexdigest()
            )
            rows.append(
                {
                    "source": SOURCE_NAME,
                    "external_id": ext_id[:160],
                    "geom_hash": compute_geom_hash(geom),
                    "ma_quy_hoach": _first(props, ["ma_quy_hoach", "ma_qh", "code"]),
                    "ten_khu_vuc": _first(props, ["ten_khu_vuc", "ten_du_an", "name", "ten"]),
                    "loai_quy_hoach": _first(props, ["loai_quy_hoach", "loai_dat", "type"]),
                    "chi_gioi_xay_dung": _first(props, ["chi_gioi_xay_dung", "chi_gioi", "lo_gioi"]),
                    "don_vi_hanh_chinh": _first(props, ["don_vi_hanh_chinh", "huyen", "xa"]),
                    "nam_phe_duyet": _to_int(_first(props, ["nam_phe_duyet", "nam", "year"])),
                    "properties": props,
                    "wkt": geom.wkt,
                }
            )

        upserted = writer.upsert_planning_zones(rows)
        writer.finish_sync_log(log_id, t0, "success", fetched_count=len(features), upserted_count=upserted)
        return {"layer": LAYER_NAME, "status": "success", "fetched": len(features), "upserted": upserted}
    except Exception as exc:
        writer.finish_sync_log(log_id, t0, "failed", error_message=str(exc))
        raise


def _first(props: dict[str, Any], keys: list[str]) -> str | None:
    for k in keys:
        v = props.get(k)
        if v is not None and str(v).strip():
            return str(v).strip()
    return None


def _to_int(val: str | None) -> int | None:
    if not val:
        return None
    try:
        return int(float(val))
    except ValueError:
        return None
