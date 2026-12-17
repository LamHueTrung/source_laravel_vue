"""
Tinh chỉnh lớp `vung_duas` bằng phép TRỪ AN TOÀN (orig_geom.difference(non_coconut)):
- Giữ nguyên khối vùng dừa gốc, KHÔNG đục lỗ hay làm nát tán dừa.
- Chỉ cắt bỏ các phần chắc chắn KHÔNG PHẢI dừa: mặt nước sông/kênh/ao (Sentinel-2 MNDWI)
  và công trình/mái nhà/sân bê tông (Sentinel-2 NDBI + bảng `cong_trinh`/`ao_ho` nếu có).
- Làm mượt viền tự nhiên và bảo toàn tối thiểu >= 40% diện tích gốc.
"""

from __future__ import annotations

import argparse
import json
import os
import sys
from pathlib import Path

if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")
if hasattr(sys.stderr, "reconfigure"):
    sys.stderr.reconfigure(encoding="utf-8", errors="replace")

import cv2
import numpy as np
import pymysql
from dotenv import load_dotenv
from pyproj import Transformer
from shapely.geometry import Polygon, mapping, shape
from shapely.ops import transform as shapely_transform
from shapely.ops import unary_union

BASE_DIR = Path(__file__).resolve().parent
PROJECT_ROOT = BASE_DIR.parent.parent
load_dotenv(BASE_DIR / ".env")

from copernicus_client import CopernicusClient


def get_mysql_conn() -> pymysql.Connection:
    return pymysql.connect(
        host=os.getenv("DB_HOST", "127.0.0.1"),
        port=int(os.getenv("DB_PORT", "3306")),
        user=os.getenv("DB_USERNAME", "root"),
        password=os.getenv("DB_PASSWORD", ""),
        database=os.getenv("DB_DATABASE", "source_base"),
        charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor,
        autocommit=False,
    )


def parse_geometry(raw: str):
    data = json.loads(raw)
    geoms = []
    if isinstance(data, dict) and data.get("type") == "FeatureCollection":
        for f in data.get("features", []):
            if f.get("geometry"):
                geoms.append(shape(f["geometry"]))
    elif isinstance(data, dict) and data.get("type") == "Feature" and data.get("geometry"):
        geoms.append(shape(data["geometry"]))
    elif isinstance(data, dict) and data.get("type") and data.get("coordinates"):
        geoms.append(shape(data))
    if not geoms:
        return None
    return unary_union(geoms).buffer(0)


def mask_to_polygons(mask: np.ndarray, bbox: tuple[float, float, float, float]) -> list[Polygon]:
    h, w = mask.shape
    min_lng, min_lat, max_lng, max_lat = bbox
    kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (3, 3))
    clean = cv2.morphologyEx(mask.astype(np.uint8), cv2.MORPH_OPEN, kernel)
    clean = cv2.morphologyEx(clean, cv2.MORPH_CLOSE, kernel)

    cnts, _ = cv2.findContours(clean, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    polys = []
    for cnt in cnts:
        if len(cnt) < 3 or cv2.contourArea(cnt) < 4:
            continue
        approx = cv2.approxPolyDP(cnt, 1.5, True)
        if len(approx) < 3:
            continue
        pts = [
            (
                round(min_lng + (float(pt[0]) / max(w, 1)) * (max_lng - min_lng), 6),
                round(max_lat - (float(pt[1]) / max(h, 1)) * (max_lat - min_lat), 6),
            )
            for pt in approx[:, 0, :]
        ]
        pts.append(pts[0])
        try:
            p = Polygon(pts).buffer(0)
            if not p.is_empty and p.is_valid:
                polys.append(p)
        except Exception:
            continue
    return polys


def load_local_obstacle_polygons(conn: pymysql.Connection, bbox: tuple[float, float, float, float]) -> list:
    """Lấy thêm các polygon công trình & ao hồ đã nhận diện (nếu có) để cắt chính xác khỏi vùng dừa."""
    min_lng, min_lat, max_lng, max_lat = bbox
    polys = []
    for tbl in ("cong_trinh", "ao_ho"):
        try:
            with conn.cursor() as cur:
                cur.execute(
                    f"SELECT polygon FROM `{tbl}` WHERE polygon IS NOT NULL AND max_lng >= %s AND min_lng <= %s AND max_lat >= %s AND min_lat <= %s",
                    (min_lng, max_lng, min_lat, max_lat),
                )
                for r in cur.fetchall():
                    g = parse_geometry(r["polygon"])
                    if g is not None and not g.is_empty:
                        polys.append(g)
        except Exception:
            continue
    return polys


def main() -> int:
    parser = argparse.ArgumentParser(description="Tinh chỉnh lớp vung_duas bằng phép TRỪ AN TOÀN (Sentinel-2 + cong_trinh/ao_ho)")
    parser.add_argument("--commune", default="Tiểu Cần", help="Lọc tên vùng dừa theo xã (VD: Tiểu Cần, để trống = tất cả)")
    parser.add_argument("--zoom", type=int, default=17)
    parser.add_argument("--dry-run", action="store_true", help="Chỉ chạy thử, không ghi đè DB")
    args = parser.parse_args()

    conn = get_mysql_conn()
    try:
        with conn.cursor() as cur:
            if args.commune.strip():
                cur.execute(
                    "SELECT id, ma_vung, ten_vung, polygon FROM vung_duas WHERE polygon IS NOT NULL AND polygon <> '' AND ten_vung LIKE %s ORDER BY id",
                    (f"%{args.commune.strip()}%",),
                )
            else:
                cur.execute("SELECT id, ma_vung, ten_vung, polygon FROM vung_duas WHERE polygon IS NOT NULL AND polygon <> '' ORDER BY id")
            rows = cur.fetchall()

        if not rows:
            print(f"[VungDua-FastSAM] Không tìm thấy vùng dừa nào khớp '{args.commune}'.")
            return 0

        parsed_rows = []
        all_geoms = []
        for r in rows:
            g = parse_geometry(r["polygon"])
            if g is not None and not g.is_empty:
                parsed_rows.append((r, g))
                all_geoms.append(g)

        bbox = unary_union(all_geoms).bounds
        print(f"[VungDua-FastSAM] Tìm thấy {len(parsed_rows)} vùng dừa | BBOX: {bbox} | Chế độ: TRỪ AN TOÀN")

        # 1. Lấy các đối tượng chắc chắn không phải dừa từ bảng cong_trinh & ao_ho
        non_coconut_polys = load_local_obstacle_polygons(conn, bbox)
        print(f"[VungDua-FastSAM] Đã nạp {len(non_coconut_polys)} công trình/ao hồ cục bộ để trừ.")

        # 2. Tải Multi-temporal Sentinel-2 để phát hiện mặt nước & khu bê tông/mái nhà rõ rệt
        copernicus = CopernicusClient()
        if copernicus.is_configured():
            try:
                spectral, captured_date = copernicus.fetch_spectral_indices(bbox, width=1024, height=1024, lookback_days=180)
                print(f"[VungDua-FastSAM] Đã tải Sentinel-2 Multi-temporal (ngày {captured_date})")
                ndvi_max = spectral[0]
                ndbi = spectral[3]
                mndwi = spectral[4]

                # Chỉ lấy những vùng CHẮC CHẮN là nước hoặc bê tông/mái nhà (ngưỡng chặt để không cắt nhầm dừa)
                sure_water = (mndwi > 0.08) & (ndvi_max < 0.20)
                sure_built = (ndbi > 0.05) & (ndvi_max < 0.22)
                spectral_obstacles = mask_to_polygons(sure_water | sure_built, bbox)
                non_coconut_polys.extend(spectral_obstacles)
                print(f"[VungDua-FastSAM] Phát hiện thêm {len(spectral_obstacles)} vùng nước/bê tông từ Sentinel-2.")
            except Exception as exc:
                print(f"[VungDua-FastSAM] Cảnh báo Sentinel-2: {exc}", file=sys.stderr)

        non_coconut_union = unary_union(non_coconut_polys).buffer(0) if non_coconut_polys else None
        to_metric = Transformer.from_crs("EPSG:4326", "EPSG:32648", always_xy=True)

        updated = 0
        for row, orig_geom in parsed_rows:
            refined = orig_geom
            if non_coconut_union is not None and not non_coconut_union.is_empty:
                candidate = orig_geom.difference(non_coconut_union).buffer(0)
                # Chỉ chấp nhận nếu giữ lại >= 40% diện tích gốc (tránh cắt quá đà)
                if (
                    not candidate.is_empty
                    and candidate.geom_type in ("Polygon", "MultiPolygon")
                    and (candidate.area / max(orig_geom.area, 1e-12)) >= 0.40
                ):
                    refined = candidate

            # Làm mượt nhẹ viền (đóng khe hở nhỏ & bỏ răng cưa)
            refined = refined.buffer(0.000012).buffer(-0.000012).simplify(0.000025, preserve_topology=True).buffer(0)
            if refined.is_empty or refined.geom_type not in ("Polygon", "MultiPolygon"):
                continue

            area_ha = round(float(shapely_transform(to_metric.transform, refined).area) / 10000.0, 4)
            c = refined.centroid
            toado = f"{c.y:.6f},{c.x:.6f}"
            poly_json = json.dumps(mapping(refined), ensure_ascii=False)

            if not args.dry_run:
                with conn.cursor() as cur:
                    cur.execute(
                        "UPDATE vung_duas SET polygon = %s, dien_tich_ha = %s, toado = %s, updated_at = NOW() WHERE id = %s",
                        (poly_json, area_ha, toado, row["id"]),
                    )
            updated += 1

        if not args.dry_run:
            conn.commit()
        print(f"[VungDua-FastSAM] Hoàn tất! Đã tinh chỉnh an toàn {updated}/{len(parsed_rows)} vùng dừa (dry_run={args.dry_run}).")
        return 0
    finally:
        conn.close()


if __name__ == "__main__":
    raise SystemExit(main())
