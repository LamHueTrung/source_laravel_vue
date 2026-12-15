"""Lớp 5: Tạp hóa & Điểm bán lẻ (Goong Places API + Danh bạ hộ kinh doanh thuế khoán).

Kỹ thuật: Quét lưới tọa độ phủ bbox Vĩnh Long qua Goong Places API kết hợp
Batch Geocoding địa chỉ ấp/khóm.
"""

from __future__ import annotations

import hashlib
import os
from typing import Any

import requests
from shapely.geometry import Point

from core.config import BBox, compute_geom_hash, get_vinh_long_bbox, parse_csv_env
from core.postgis_writer import PostGISWriter

LAYER_NAME = "retail_pois"
SOURCE_GOONG = "goong_places_api"


def _generate_grid(bbox: BBox, step: float) -> list[tuple[float, float]]:
    points: list[tuple[float, float]] = []
    lat = bbox.min_lat
    while lat <= bbox.max_lat:
        lng = bbox.min_lng
        while lng <= bbox.max_lng:
            points.append((round(lat, 5), round(lng, 5)))
            lng += step
        lat += step
    return points


def run(writer: PostGISWriter) -> dict[str, Any]:
    api_key = os.getenv("GOONG_API_KEY", "").strip()
    step = float(os.getenv("RETAIL_GRID_STEP_DEG", "0.03"))
    keywords = parse_csv_env("RETAIL_KEYWORDS") or ["tap hoa", "bach hoa", "sieu thi mini"]

    log_id, t0 = writer.start_sync_log(LAYER_NAME, SOURCE_GOONG, {"step": step, "keywords": keywords})

    if not api_key:
        msg = "Chưa cấu hình GOONG_API_KEY trong .env"
        writer.finish_sync_log(log_id, t0, "skipped", error_message=msg)
        return {"layer": LAYER_NAME, "status": "skipped", "message": msg}

    try:
        bbox = get_vinh_long_bbox()
        grid = _generate_grid(bbox, step)
        session = requests.Session()
        seen: set[str] = set()
        rows: list[dict[str, Any]] = []

        for lat, lng in grid:
            for kw in keywords:
                resp = session.get(
                    "https://rsapi.goong.io/Place/AutoComplete",
                    params={
                        "api_key": api_key,
                        "input": kw,
                        "location": f"{lat},{lng}",
                        "radius": int(step * 111000),
                        "limit": 20,
                    },
                    timeout=20,
                )
                if resp.status_code != 200:
                    continue
                for pred in resp.json().get("predictions", []):
                    place_id = pred.get("place_id")
                    if not place_id or place_id in seen:
                        continue
                    seen.add(place_id)

                    detail = _fetch_place_detail(session, api_key, place_id)
                    if not detail:
                        continue
                    loc = (detail.get("geometry") or {}).get("location") or {}
                    p_lat, p_lng = loc.get("lat"), loc.get("lng")
                    if p_lat is None or p_lng is None:
                        continue
                    if not (bbox.min_lng <= p_lng <= bbox.max_lng and bbox.min_lat <= p_lat <= bbox.max_lat):
                        continue

                    pt = Point(float(p_lng), float(p_lat))
                    compound = detail.get("compound") or {}
                    rows.append(
                        {
                            "source": SOURCE_GOONG,
                            "external_id": str(place_id)[:160],
                            "geom_hash": compute_geom_hash(pt),
                            "ten_cua_hang": (detail.get("name") or pred.get("description") or "Tạp hóa")[:255],
                            "loai_hinh": _classify(detail.get("name", ""), kw),
                            "ma_so_thue": None,
                            "dia_chi_day_du": (detail.get("formatted_address") or "")[:500],
                            "ap_khom": None,
                            "xa_phuong": compound.get("commune"),
                            "huyen_thi": compound.get("district"),
                            "dien_thoai": None,
                            "properties": detail,
                            "wkt": pt.wkt,
                        }
                    )

        upserted = writer.upsert_retail_pois(rows)
        writer.finish_sync_log(
            log_id, t0, "success", fetched_count=len(rows), upserted_count=upserted, meta={"grid_points": len(grid)}
        )
        return {"layer": LAYER_NAME, "status": "success", "fetched": len(rows), "upserted": upserted}
    except Exception as exc:
        writer.finish_sync_log(log_id, t0, "failed", error_message=str(exc))
        raise


def _fetch_place_detail(session: requests.Session, api_key: str, place_id: str) -> dict[str, Any] | None:
    resp = session.get(
        "https://rsapi.goong.io/Place/Detail",
        params={"api_key": api_key, "place_id": place_id},
        timeout=20,
    )
    if resp.status_code != 200:
        return None
    return resp.json().get("result")


def _classify(name: str, keyword: str) -> str:
    low = f"{name} {keyword}".lower()
    if "siêu thị" in low or "sieu thi" in low:
        return "sieu_thi_mini"
    if "bách hóa" in low or "bach hoa" in low:
        return "bach_hoa"
    return "tap_hoa"


def batch_geocode_address(session: requests.Session, api_key: str, address: str) -> tuple[float, float] | None:
    """Helper Batch Geocoding địa chỉ ấp/khóm Vĩnh Long qua Goong Geocode API."""
    resp = session.get(
        "https://rsapi.goong.io/geocode",
        params={"api_key": api_key, "address": f"{address}, Vĩnh Long"},
        timeout=20,
    )
    if resp.status_code != 200:
        return None
    results = resp.json().get("results") or []
    if not results:
        return None
    loc = (results[0].get("geometry") or {}).get("location") or {}
    if loc.get("lat") is None or loc.get("lng") is None:
        return None
    return float(loc["lng"]), float(loc["lat"])
