"""
CLI nhận diện 4 loại đối tượng (cong_trinh, ao_ho, thua_ruong, vuon_cay) cho 1 xã
kết hợp ảnh vệ tinh Google mt1 + chỉ số đa phổ Copernicus Sentinel-2 (tối ưu GPU NVIDIA 6GB).
"""

from __future__ import annotations

import argparse
import hashlib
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
from mt1_fetcher import fetch_mt1_mosaic
from sam_segmenter import deduplicate_polygons_iou, is_fastsam_available, segment_image_tiles_fastsam

SUPPORTED_LAYERS = ("cong_trinh", "ao_ho", "thua_ruong", "vuon_cay")

# Diện tích tối thiểu (m2) theo từng loại (cân bằng: lọc nhiễu vụn, giữ rõ từng lô/ao/nhà)
MIN_AREA_M2 = {
    "cong_trinh": 25.0,
    "ao_ho": 100.0,
    "thua_ruong": 500.0,
    "vuon_cay": 500.0,
}

LABEL_PREFIX = {
    "cong_trinh": "Công trình",
    "ao_ho": "Ao / Hồ",
    "thua_ruong": "Thửa ruộng",
    "vuon_cay": "Vườn cây",
}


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


def parse_ward_geometry(raw_polygon: str):
    data = json.loads(raw_polygon)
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
        raise ValueError("Không thể parse polygon ranh giới xã.")
    geom = unary_union(geoms)
    return geom.buffer(0)


def regularize_rice_polygon(poly: Polygon) -> Polygon:
    """
    Chuẩn hóa hình học thửa ruộng bám sát hình chữ nhật hoặc chữ L:
    - Nếu tỷ lệ lấp đầy so với hình chữ nhật ngoại tiếp xoay (minimum_rotated_rectangle) >= 0.76 -> dùng thẳng hình chữ nhật.
    - Ngược lại -> đơn giản hóa cạnh thẳng sắc nét (chữ L / đa giác vuông góc).
    """
    try:
        mrr = poly.minimum_rotated_rectangle
        if mrr.is_empty or mrr.area <= 0:
            return poly
        fill_ratio = poly.area / mrr.area
        if fill_ratio >= 0.76:
            return mrr
        # Giữ dáng chữ L / đa giác cạnh thẳng
        simplified = poly.simplify(0.000045, preserve_topology=True)
        return simplified if not simplified.is_empty and simplified.is_valid else poly
    except Exception:
        return poly


def split_rice_mask_watershed(mask: np.ndarray, rgb: np.ndarray) -> list[np.ndarray]:
    """
    Chia mảng ruộng thành từng thửa riêng biệt dựa trên bờ thửa/kênh mương trên ảnh mt1.
    KHÔNG dùng ngưỡng dist.max() toàn cục (tránh xóa mất 95% thửa ruộng nhỏ/vừa).
    """
    binary = (mask.astype(np.uint8) * 255)
    # 1. Làm mượt nhẹ mask đất ruộng trước để lấp lỗ hổng nhỏ bên trong thửa
    close_k = cv2.getStructuringElement(cv2.MORPH_RECT, (7, 7))
    binary = cv2.morphologyEx(binary, cv2.MORPH_CLOSE, close_k)

    # 2. Phát hiện bờ thửa & kênh mương rõ nét trên mt1 bằng CLAHE + Canny
    gray = cv2.cvtColor(rgb, cv2.COLOR_RGB2GRAY)
    clahe = cv2.createCLAHE(clipLimit=2.0, tileGridSize=(8, 8)).apply(gray)
    blur = cv2.GaussianBlur(clahe, (5, 5), 0)
    edges = cv2.Canny(blur, 45, 130)
    borders = cv2.dilate(edges, cv2.getStructuringElement(cv2.MORPH_RECT, (3, 3)), iterations=1)

    # Cắt bờ thửa ra khỏi mask ruộng
    cut_mask = cv2.bitwise_and(binary, cv2.bitwise_not(borders))
    open_k = cv2.getStructuringElement(cv2.MORPH_RECT, (5, 5))
    cut_mask = cv2.morphologyEx(cut_mask, cv2.MORPH_OPEN, open_k)

    # 3. Lấy trực tiếp từng thửa đã tách qua bờ; chỉ tách thêm cục bộ nếu 1 khối quá lớn (> 25.000 px)
    num_labels, labels, stats, _ = cv2.connectedComponentsWithStats(cut_mask, connectivity=4)
    all_contours: list[np.ndarray] = []

    for lbl in range(1, num_labels):
        area_px = int(stats[lbl, cv2.CC_STAT_AREA])
        if area_px < 120:
            continue
        x = int(stats[lbl, cv2.CC_STAT_LEFT])
        y = int(stats[lbl, cv2.CC_STAT_TOP])
        w = int(stats[lbl, cv2.CC_STAT_WIDTH])
        h = int(stats[lbl, cv2.CC_STAT_HEIGHT])

        sub_mask = ((labels[y : y + h, x : x + w] == lbl).astype(np.uint8)) * 255

        if area_px > 25000 and w > 40 and h > 40:
            # Tách cục bộ khối quá lớn bằng distance transform riêng trên ROI này
            dist = cv2.distanceTransform(sub_mask, cv2.DIST_L2, 5)
            dmax = float(dist.max())
            if dmax > 12.0:
                _, sure_fg = cv2.threshold(dist, max(8.0, 0.35 * dmax), 255, 0)
                sure_fg = np.uint8(sure_fg)
                n_sub, markers = cv2.connectedComponents(sure_fg)
                if n_sub > 2:
                    markers = markers + 1
                    unknown = cv2.subtract(sub_mask, sure_fg)
                    markers[unknown == 255] = 0
                    sub_rgb = np.ascontiguousarray(rgb[y : y + h, x : x + w])
                    markers = cv2.watershed(sub_rgb, markers)
                    sub_mask = np.where(markers > 1, 255, 0).astype(np.uint8)
                    sub_mask[markers == -1] = 0

        cnts, _ = cv2.findContours(sub_mask, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
        for c in cnts:
            if len(c) >= 3:
                c[:, 0, 0] += x
                c[:, 0, 1] += y
                all_contours.append(c)

    return all_contours


def extract_polygons_from_mask(
    mask: np.ndarray,
    bbox: tuple[float, float, float, float],
    ward_geom,
    ndvi_map: np.ndarray,
    ndwi_map: np.ndarray,
    ndbi_map: np.ndarray,
    layer: str,
    to_metric: Transformer,
    rgb: np.ndarray | None = None,
) -> list[dict]:
    h, w = mask.shape
    min_lng, min_lat, max_lng, max_lat = bbox

    if layer == "thua_ruong" and rgb is not None:
        contours = split_rice_mask_watershed(mask, rgb)
    else:
        kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (3, 3))
        clean = cv2.morphologyEx(mask.astype(np.uint8), cv2.MORPH_OPEN, kernel)
        clean = cv2.morphologyEx(clean, cv2.MORPH_CLOSE, kernel)
        contours, _ = cv2.findContours(clean, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)

    results = []
    min_area = MIN_AREA_M2[layer]

    for cnt in contours:
        if len(cnt) < 3:
            continue
        epsilon = 1.5 if layer == "cong_trinh" else 2.2
        approx = cv2.approxPolyDP(cnt, epsilon, True)
        if len(approx) < 3:
            continue

        pts = []
        for pt in approx[:, 0, :]:
            px, py = float(pt[0]), float(pt[1])
            lng = min_lng + (px / max(w, 1)) * (max_lng - min_lng)
            lat = max_lat - (py / max(h, 1)) * (max_lat - min_lat)
            pts.append((round(lng, 6), round(lat, 6)))
        pts.append(pts[0])

        try:
            poly = Polygon(pts).buffer(0)
            if poly.is_empty or not poly.is_valid:
                continue
            if layer == "thua_ruong":
                poly = regularize_rice_polygon(poly)
            clipped = poly.intersection(ward_geom)
            if clipped.is_empty:
                continue
            if clipped.geom_type not in ("Polygon", "MultiPolygon"):
                continue

            metric_geom = shapely_transform(to_metric.transform, clipped)
            area_m2 = float(metric_geom.area)
            if area_m2 < min_area:
                continue

            # Tính giá trị trung bình chỉ số quang phổ tại tâm đối tượng
            c = clipped.centroid
            cx = int(np.clip((c.x - min_lng) / max(max_lng - min_lng, 1e-9) * (w - 1), 0, w - 1))
            cy = int(np.clip((max_lat - c.y) / max(max_lat - min_lat, 1e-9) * (h - 1), 0, h - 1))

            b_min_lng, b_min_lat, b_max_lng, b_max_lat = clipped.bounds
            ext_key = hashlib.md5(f"{layer}:{b_min_lng:.6f}:{b_min_lat:.6f}:{area_m2:.1f}".encode()).hexdigest()[:24]

            results.append({
                "external_id": f"{layer}_{ext_key}",
                "toado": f"{c.y:.6f},{c.x:.6f}",
                "min_lng": b_min_lng,
                "min_lat": b_min_lat,
                "max_lng": b_max_lng,
                "max_lat": b_max_lat,
                "polygon": json.dumps(mapping(clipped), ensure_ascii=False),
                "area_m2": round(area_m2, 2),
                "confidence": 0.85,
                "ndvi_mean": round(float(ndvi_map[cy, cx]), 4),
                "ndwi_mean": round(float(ndwi_map[cy, cx]), 4),
                "ndbi_mean": round(float(ndbi_map[cy, cx]), 4),
            })
        except Exception:
            continue

    return results


def build_layer_masks(rgb: np.ndarray, spectral: np.ndarray | None) -> tuple[dict[str, np.ndarray], np.ndarray, np.ndarray, np.ndarray]:
    h, w, _ = rgb.shape
    if spectral is not None and spectral.shape[0] >= 5:
        ndvi_max = cv2.resize(spectral[0], (w, h), interpolation=cv2.INTER_LINEAR)
        ndvi_min = cv2.resize(spectral[1], (w, h), interpolation=cv2.INTER_LINEAR)
        ndwi = cv2.resize(spectral[2], (w, h), interpolation=cv2.INTER_LINEAR)
        ndbi = cv2.resize(spectral[3], (w, h), interpolation=cv2.INTER_LINEAR)
        mndwi = cv2.resize(spectral[4], (w, h), interpolation=cv2.INTER_LINEAR)
        ndvi = ndvi_max
        ndvi_range = ndvi_max - ndvi_min
    else:
        r = rgb[:, :, 0].astype(np.float32)
        g = rgb[:, :, 1].astype(np.float32)
        b = rgb[:, :, 2].astype(np.float32)
        ndvi = (g - r) / (g + r + 1e-6)
        ndvi_max = ndvi
        ndvi_min = ndvi
        ndvi_range = np.zeros_like(ndvi)
        ndwi = (b - r) / (b + r + 1e-6)
        ndbi = (r - g) / (r + g + 1e-6)
        mndwi = ndwi

    # Tính độ nhám kết cấu cục bộ trên mt1 để phân biệt tán cây rậm vs mặt ruộng phẳng
    gray = cv2.cvtColor(rgb, cv2.COLOR_RGB2GRAY).astype(np.float32)
    mean_local = cv2.blur(gray, (15, 15))
    sq_local = cv2.blur(gray * gray, (15, 15))
    texture_std = np.sqrt(np.maximum(sq_local - mean_local * mean_local, 0.0))

    hsv = cv2.cvtColor(rgb, cv2.COLOR_RGB2HSV)
    sat = hsv[:, :, 1]
    val = hsv[:, :, 2]

    # 1. Ao, hồ, mặt nước: MNDWI/NDWI dương rõ rệt, không có đỉnh NDVI cao
    ao_ho = ((mndwi > 0.05) | (ndwi > 0.10)) & (ndvi_max < 0.25)

    # 2. Công trình / nhà cửa: NDVI đỉnh thấp quanh năm + NDBI dương hoặc mái sáng ít bão hòa
    cong_trinh = (~ao_ho) & (ndvi_max < 0.30) & ((ndbi > 0.0) | ((val > 155) & (sat < 65)))

    # 3. Vườn cây / cây lâu năm: xanh quanh năm (ndvi_min cao, ít biến động mùa vụ) + tán nhám
    vuon_cay = (~ao_ho) & (~cong_trinh) & (
        ((ndvi_min >= 0.42) & (ndvi_max >= 0.55)) | ((ndvi_min >= 0.35) & (texture_std > 20.0))
    )

    # 4. Thửa ruộng / đất lúa: có biến động mùa vụ (ndvi_range >= 0.14) hoặc NDVI đỉnh >= 0.26
    # Bắt trọn 100% ruộng lúa (đang xanh, đang chín, hay mới gặt nâu)
    thua_ruong = (~ao_ho) & (~cong_trinh) & (~vuon_cay) & (
        (ndvi_range >= 0.14) | (ndvi_max >= 0.26)
    )

    return {
        "cong_trinh": cong_trinh,
        "ao_ho": ao_ho,
        "thua_ruong": thua_ruong,
        "vuon_cay": vuon_cay,
    }, ndvi, ndwi, ndbi


def upsert_layer_rows(conn: pymysql.Connection, layer: str, ward_code: str, ward_name: str, captured_date: str, rows: list[dict]) -> int:
    # Xóa sạch dữ liệu cũ của đúng xã này trước khi nạp kết quả mới để không bị chồng đè
    with conn.cursor() as cur:
        cur.execute(f"DELETE FROM `{layer}` WHERE ward_code = %s", (ward_code,))
    if not rows:
        conn.commit()
        return 0
    sql = f"""
        INSERT INTO `{layer}` (
            external_id, ten, province_code, ward_code, ward_name,
            toado, min_lng, min_lat, max_lng, max_lat,
            polygon, area_m2, confidence, ndvi_mean, ndwi_mean, ndbi_mean,
            source, captured_date, properties, created_at, updated_at
        ) VALUES (
            %(external_id)s, %(ten)s, '86', %(ward_code)s, %(ward_name)s,
            %(toado)s, %(min_lng)s, %(min_lat)s, %(max_lng)s, %(max_lat)s,
            %(polygon)s, %(area_m2)s, %(confidence)s, %(ndvi_mean)s, %(ndwi_mean)s, %(ndbi_mean)s,
            'mt1_sentinel2_ai', %(captured_date)s, %(properties)s, NOW(), NOW()
        )
        ON DUPLICATE KEY UPDATE
            ten = VALUES(ten),
            toado = VALUES(toado),
            min_lng = VALUES(min_lng),
            min_lat = VALUES(min_lat),
            max_lng = VALUES(max_lng),
            max_lat = VALUES(max_lat),
            polygon = VALUES(polygon),
            area_m2 = VALUES(area_m2),
            confidence = VALUES(confidence),
            ndvi_mean = VALUES(ndvi_mean),
            ndwi_mean = VALUES(ndwi_mean),
            ndbi_mean = VALUES(ndbi_mean),
            captured_date = VALUES(captured_date),
            updated_at = NOW()
    """
    prefix = LABEL_PREFIX[layer]
    payloads = []
    for idx, r in enumerate(rows, 1):
        payloads.append({
            **r,
            "ten": f"{prefix} {ward_name} #{idx}",
            "ward_code": ward_code,
            "ward_name": ward_name,
            "captured_date": captured_date,
            "properties": json.dumps({"ward_code": ward_code, "ward_name": ward_name}, ensure_ascii=False),
        })

    with conn.cursor() as cur:
        for i in range(0, len(payloads), 500):
            cur.executemany(sql, payloads[i : i + 500])
    conn.commit()
    return len(payloads)


def main() -> int:
    parser = argparse.ArgumentParser(description="Nhận diện 4 đối tượng vệ tinh (mt1 + Sentinel-2) cho 1 xã")
    parser.add_argument("--ward-code", required=True, help="Mã xã (ProvinceCode trong bảng province)")
    parser.add_argument("--layers", default=",".join(SUPPORTED_LAYERS), help="Danh sách lớp cần chạy")
    parser.add_argument("--zoom", type=int, default=int(os.getenv("MT1_ZOOM", "17")))
    parser.add_argument("--workers", type=int, default=int(os.getenv("MT1_WORKERS", "6")))
    args = parser.parse_args()

    target_layers = [x.strip() for x in args.layers.split(",") if x.strip() in SUPPORTED_LAYERS]
    if not target_layers:
        print("Không có lớp hợp lệ.", file=sys.stderr)
        return 1

    conn = get_mysql_conn()
    try:
        with conn.cursor() as cur:
            cur.execute(
                "SELECT ProvinceCode, ProvinceName, polygon FROM province WHERE ProvinceCode = %s AND polygon IS NOT NULL LIMIT 1",
                (args.ward_code,),
            )
            ward = cur.fetchone()
        if not ward:
            print(f"Không tìm thấy xã với ProvinceCode={args.ward_code}", file=sys.stderr)
            return 1

        ward_name = ward["ProvinceName"]
        ward_geom = parse_ward_geometry(ward["polygon"])
        bbox = ward_geom.bounds  # (min_lng, min_lat, max_lng, max_lat)
        print(f"[SatelliteAI] Xã: {ward_name} ({args.ward_code}) | BBOX: {bbox} | Zoom: {args.zoom}")

        # 1. Tải ảnh vệ tinh mt1
        mt1_cache = PROJECT_ROOT / "storage" / "app" / "tile-cache" / "mt1-raw"
        rgb, actual_bbox = fetch_mt1_mosaic(bbox, args.zoom, mt1_cache, workers=args.workers)
        print(f"[SatelliteAI] Đã ghép ảnh mt1: {rgb.shape[1]}x{rgb.shape[0]} px")

        # 2. Tải chỉ số đa phổ Sentinel-2 từ Copernicus Data Space
        copernicus = CopernicusClient()
        spectral = None
        captured_date = "2026-12-17"
        if copernicus.is_configured():
            try:
                spectral, captured_date = copernicus.fetch_spectral_indices(
                    actual_bbox,
                    width=1024,
                    height=1024,
                    lookback_days=int(os.getenv("SENTINEL_LOOKBACK_DAYS", "90")),
                    max_cloud=int(os.getenv("SENTINEL_MAX_CLOUD", "25")),
                )
                print(f"[SatelliteAI] Đã tải Sentinel-2 đa phổ (ngày {captured_date})")
            except Exception as exc:
                print(f"[SatelliteAI] Cảnh báo: Không tải được Sentinel-2 ({exc}), dùng fallback RGB.", file=sys.stderr)

        # 3. Phân loại & tách polygon: ưu tiên FastSAM (OBIA trên GPU 6GB), tự fallback nếu chưa cài ultralytics
        to_metric = Transformer.from_crs("EPSG:4326", "EPSG:32648", always_xy=True)
        summary = {"ward_code": args.ward_code, "ward_name": ward_name, "captured_date": captured_date, "layers": {}}

        if is_fastsam_available():
            print("[SatelliteAI] Sử dụng chế độ AI Deep Learning (FastSAM + OBIA Sentinel-2)...")
            h, w, _ = rgb.shape
            if spectral is not None and spectral.shape[0] >= 5:
                ndvi_max = cv2.resize(spectral[0], (w, h), interpolation=cv2.INTER_LINEAR)
                ndvi_min = cv2.resize(spectral[1], (w, h), interpolation=cv2.INTER_LINEAR)
                ndwi_map = cv2.resize(spectral[2], (w, h), interpolation=cv2.INTER_LINEAR)
                ndbi_map = cv2.resize(spectral[3], (w, h), interpolation=cv2.INTER_LINEAR)
                mndwi_map = cv2.resize(spectral[4], (w, h), interpolation=cv2.INTER_LINEAR)
            else:
                r_ch = rgb[:, :, 0].astype(np.float32)
                g_ch = rgb[:, :, 1].astype(np.float32)
                b_ch = rgb[:, :, 2].astype(np.float32)
                ndvi_max = (g_ch - r_ch) / (g_ch + r_ch + 1e-6)
                ndvi_min = ndvi_max
                ndwi_map = (b_ch - r_ch) / (b_ch + r_ch + 1e-6)
                ndbi_map = (r_ch - g_ch) / (r_ch + g_ch + 1e-6)
                mndwi_map = ndwi_map

            gray = cv2.cvtColor(rgb, cv2.COLOR_RGB2GRAY).astype(np.float32)
            mean_local = cv2.blur(gray, (15, 15))
            sq_local = cv2.blur(gray * gray, (15, 15))
            texture_std = np.sqrt(np.maximum(sq_local - mean_local * mean_local, 0.0))

            raw_contours = segment_image_tiles_fastsam(rgb, tile_size=1024, overlap=128)
            min_lng, min_lat, max_lng, max_lat = actual_bbox
            buckets: dict[str, list[dict]] = {l: [] for l in SUPPORTED_LAYERS}

            for cnt in raw_contours:
                approx = cv2.approxPolyDP(cnt, 2.0, True)
                if len(approx) < 3:
                    continue
                pts = []
                for pt in approx[:, 0, :]:
                    px, py = float(pt[0]), float(pt[1])
                    lng = min_lng + (px / max(w, 1)) * (max_lng - min_lng)
                    lat = max_lat - (py / max(h, 1)) * (max_lat - min_lat)
                    pts.append((round(lng, 6), round(lat, 6)))
                pts.append(pts[0])

                try:
                    poly = Polygon(pts).buffer(0)
                    if poly.is_empty or not poly.is_valid:
                        continue
                    clipped = poly.intersection(ward_geom)
                    if clipped.is_empty or clipped.geom_type not in ("Polygon", "MultiPolygon"):
                        continue

                    area_m2 = float(shapely_transform(to_metric.transform, clipped).area)
                    if area_m2 < 25.0:
                        continue

                    # Đo chỉ số quang phổ & độ nhám texture trên TOÀN BỘ diện tích polygon (không chỉ 17x17 ở tâm)
                    bx, by, bw, bh = cv2.boundingRect(cnt)
                    x1, y1 = max(0, bx), max(0, by)
                    x2, y2 = min(w, bx + bw), min(h, by + bh)
                    if x2 <= x1 or y2 <= y1:
                        continue
                    poly_mask = np.zeros((y2 - y1, x2 - x1), dtype=np.uint8)
                    shifted_cnt = cnt.copy()
                    shifted_cnt[:, 0, 0] -= x1
                    shifted_cnt[:, 0, 1] -= y1
                    cv2.drawContours(poly_mask, [shifted_cnt], -1, 1, thickness=-1)
                    mask_bool = poly_mask == 1
                    if not np.any(mask_bool):
                        continue

                    v_ndvi_max = float(np.mean(ndvi_max[y1:y2, x1:x2][mask_bool]))
                    v_ndvi_min = float(np.mean(ndvi_min[y1:y2, x1:x2][mask_bool]))
                    v_ndvi_range = v_ndvi_max - v_ndvi_min
                    v_ndwi = float(np.mean(ndwi_map[y1:y2, x1:x2][mask_bool]))
                    v_mndwi = float(np.mean(mndwi_map[y1:y2, x1:x2][mask_bool]))
                    v_ndbi = float(np.mean(ndbi_map[y1:y2, x1:x2][mask_bool]))
                    v_tex = float(np.mean(texture_std[y1:y2, x1:x2][mask_bool]))
                    c = clipped.centroid

                    # Phân loại OBIA chặt chẽ trên toàn bộ polygon: loại sân/khu dân cư/vườn cây khỏi thua_ruong
                    if (v_mndwi > 0.05 or v_ndwi > 0.10) and v_ndvi_max < 0.25 and area_m2 >= MIN_AREA_M2["ao_ho"]:
                        cls = "ao_ho"
                    elif area_m2 < 2500.0 and v_ndvi_max < 0.28 and v_ndbi > -0.02:
                        cls = "cong_trinh"
                    elif area_m2 >= MIN_AREA_M2["vuon_cay"] and v_ndvi_max >= 0.42 and v_tex >= 20.0:
                        cls = "vuon_cay"
                    elif (
                        area_m2 >= MIN_AREA_M2["thua_ruong"]
                        and v_tex < 20.0
                        and v_ndbi < 0.06
                        and (v_ndvi_max >= 0.28 or v_ndvi_range >= 0.14)
                    ):
                        cls = "thua_ruong"
                    else:
                        continue

                    if cls not in target_layers:
                        continue

                    final_geom = regularize_rice_polygon(clipped) if (cls == "thua_ruong" and clipped.geom_type == "Polygon") else clipped
                    final_geom = final_geom.intersection(ward_geom)
                    if final_geom.is_empty or final_geom.geom_type not in ("Polygon", "MultiPolygon"):
                        continue

                    b_min_lng, b_min_lat, b_max_lng, b_max_lat = final_geom.bounds
                    ext_key = hashlib.md5(f"{cls}:{b_min_lng:.6f}:{b_min_lat:.6f}:{area_m2:.1f}".encode()).hexdigest()[:24]
                    buckets[cls].append({
                        "_poly": final_geom,
                        "external_id": f"{cls}_{ext_key}",
                        "toado": f"{c.y:.6f},{c.x:.6f}",
                        "min_lng": b_min_lng,
                        "min_lat": b_min_lat,
                        "max_lng": b_max_lng,
                        "max_lat": b_max_lat,
                        "polygon": json.dumps(mapping(final_geom), ensure_ascii=False),
                        "area_m2": round(area_m2, 2),
                        "confidence": 0.90,
                        "ndvi_mean": round(v_ndvi_max, 4),
                        "ndwi_mean": round(v_ndwi, 4),
                        "ndbi_mean": round(v_ndbi, 4),
                    })
                except Exception:
                    continue

            for layer in target_layers:
                deduped = deduplicate_polygons_iou(buckets[layer], iou_threshold=0.45)
                for d in deduped:
                    d.pop("_poly", None)
                saved = upsert_layer_rows(conn, layer, args.ward_code, ward_name, captured_date, deduped)
                summary["layers"][layer] = saved
                print(f"[SatelliteAI][FastSAM] Lớp {layer}: lưu {saved} đối tượng.")
        else:
            print("[SatelliteAI] Cảnh báo: Chưa cài ultralytics (FastSAM), đang dùng fallback OpenCV.")
            masks, ndvi_map, ndwi_map, ndbi_map = build_layer_masks(rgb, spectral)
            for layer in target_layers:
                rows = extract_polygons_from_mask(
                    masks[layer], actual_bbox, ward_geom, ndvi_map, ndwi_map, ndbi_map, layer, to_metric, rgb=rgb
                )
                saved = upsert_layer_rows(conn, layer, args.ward_code, ward_name, captured_date, rows)
                summary["layers"][layer] = saved
                print(f"[SatelliteAI] Lớp {layer}: lưu {saved} đối tượng.")

        print("=== SUMMARY_JSON ===")
        print(json.dumps(summary, ensure_ascii=False))
        return 0
    finally:
        conn.close()


if __name__ == "__main__":
    raise SystemExit(main())
