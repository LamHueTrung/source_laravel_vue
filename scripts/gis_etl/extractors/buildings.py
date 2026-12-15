"""Lớp 4: Nhà cửa hiện trạng (Overture Maps GeoParquet + Google Open Buildings v3).

Kỹ thuật: Dùng DuckDB (spatial + httpfs) truy vấn trực tiếp GeoParquet/CSV theo bbox Vĩnh Long,
lọc confidence >= 0.75 và nạp hàng loạt vào PostGIS qua staging COPY.
"""

from __future__ import annotations

import hashlib
import os
from typing import Any

import duckdb
import requests

from core.config import get_vinh_long_bbox
from core.postgis_writer import PostGISWriter

LAYER_NAME = "buildings"
SOURCE_OVERTURE = "overture_maps_buildings"
SOURCE_GOOGLE = "google_open_buildings_v3"
OVERTURE_STAC_CATALOG = "https://stac.overturemaps.org/catalog.json"


def _resolve_overture_release() -> str:
    configured = os.getenv("OVERTURE_RELEASE", "").strip()
    if configured and configured.lower() != "latest" and configured != "2025-10-22.0":
        return configured
    resp = requests.get(OVERTURE_STAC_CATALOG, timeout=20)
    resp.raise_for_status()
    latest = str(resp.json().get("latest", "")).strip()
    if not latest:
        raise RuntimeError("Không lấy được phiên bản latest từ Overture STAC catalog.")
    return latest


def run(writer: PostGISWriter) -> dict[str, Any]:
    release = _resolve_overture_release()
    min_conf = float(os.getenv("OPEN_BUILDINGS_CONFIDENCE_MIN", "0.75"))
    google_csv_url = os.getenv("GOOGLE_OPEN_BUILDINGS_CSV_URL", "").strip()
    bbox = get_vinh_long_bbox()

    log_id, t0 = writer.start_sync_log(
        LAYER_NAME,
        SOURCE_OVERTURE,
        {"release": release, "min_confidence": min_conf, "bbox": bbox.as_tuple()},
    )

    try:
        con = duckdb.connect(database=":memory:")
        con.execute("INSTALL spatial; LOAD spatial;")
        con.execute("SET geometry_always_xy = true;")
        con.execute("INSTALL httpfs; LOAD httpfs;")
        con.execute("SET s3_region='us-west-2';")

        overture_path = f"s3://overturemaps-us-west-2/release/{release}/theme=buildings/type=building/*.parquet"
        query = f"""
            SELECT
                id,
                COALESCE(CAST(height AS DOUBLE), NULL) AS height_m,
                COALESCE(CAST(class AS VARCHAR), 'building') AS building_class,
                ST_AsText(geometry) AS wkt,
                ST_Area_Spheroid(geometry) AS area_m2
            FROM read_parquet('{overture_path}', filename=true, hive_partitioning=1)
            WHERE bbox.xmin <= {bbox.max_lng}
              AND bbox.xmax >= {bbox.min_lng}
              AND bbox.ymin <= {bbox.max_lat}
              AND bbox.ymax >= {bbox.min_lat}
        """

        rows: list[dict[str, Any]] = []
        for rec in con.execute(query).fetchall():
            ext_id, height_m, b_class, wkt, area_m2 = rec
            if not wkt:
                continue
            rows.append(
                {
                    "source": SOURCE_OVERTURE,
                    "external_id": str(ext_id)[:160],
                    "geom_hash": hashlib.sha256(wkt.encode()).hexdigest(),
                    "confidence": 1.0,
                    "area_m2": float(area_m2) if area_m2 is not None else None,
                    "height_m": float(height_m) if height_m is not None else None,
                    "building_class": b_class,
                    "properties": {"release": release},
                    "wkt": wkt,
                }
            )

        # Bổ sung Google Open Buildings v3 nếu có URL CSV/GeoParquet cấu hình
        if google_csv_url:
            g_query = f"""
                SELECT
                    full_plus_code,
                    CAST(confidence AS DOUBLE) AS confidence,
                    CAST(area_in_meters AS DOUBLE) AS area_m2,
                    geometry AS wkt
                FROM read_csv_auto('{google_csv_url}')
                WHERE CAST(confidence AS DOUBLE) >= {min_conf}
                  AND CAST(longitude AS DOUBLE) BETWEEN {bbox.min_lng} AND {bbox.max_lng}
                  AND CAST(latitude AS DOUBLE) BETWEEN {bbox.min_lat} AND {bbox.max_lat}
            """
            for rec in con.execute(g_query).fetchall():
                plus_code, conf, area_m2, wkt = rec
                if not wkt:
                    continue
                rows.append(
                    {
                        "source": SOURCE_GOOGLE,
                        "external_id": str(plus_code)[:160],
                        "geom_hash": hashlib.sha256(wkt.encode()).hexdigest(),
                        "confidence": float(conf),
                        "area_m2": float(area_m2) if area_m2 is not None else None,
                        "height_m": None,
                        "building_class": "building",
                        "properties": {"full_plus_code": plus_code},
                        "wkt": wkt,
                    }
                )

        upserted = writer.bulk_upsert_buildings(rows)
        writer.finish_sync_log(log_id, t0, "success", fetched_count=len(rows), upserted_count=upserted)
        return {"layer": LAYER_NAME, "status": "success", "fetched": len(rows), "upserted": upserted}
    except Exception as exc:
        writer.finish_sync_log(log_id, t0, "failed", error_message=str(exc))
        raise
