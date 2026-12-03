"""
Công cụ AI (SAM - Segment Anything Model) làm đẹp & bám sát ảnh vệ tinh cho lớp Polygon Vùng dừa.

Quy trình:
1. Đọc file GeoJSON export từ Laravel (`php85 artisan vung-dua:refine-io export`).
2. Với mỗi vùng dừa:
   - Tải ảnh vệ tinh độ phân giải cao (Google Satellite, zoom 18) theo bbox có đệm.
   - Dùng Segment Anything (`SamGeo`) với prompt là hộp bao (bbox) của polygon gốc để tách ranh giới thực tế.
   - Kiểm tra độ trùng khớp IoU với polygon gốc:
     + Nếu IoU >= --min-iou: dùng polygon AI đã làm mượt (bám sát ảnh vệ tinh).
     + Nếu IoU < --min-iou (ảnh mây/nhiễu): fallback sang làm mượt hình học (Douglas-Peucker + Chaikin) từ polygon gốc để không làm sai vị trí.
3. Xuất file GeoJSON kết quả để import ngược vào Laravel (`php85 artisan vung-dua:refine-io import`).
"""

import argparse
import os
import tempfile
from pathlib import Path

import geopandas as gpd
from shapely.geometry import Polygon, MultiPolygon, shape
from shapely.ops import unary_union
from tqdm import tqdm

from samgeo import SamGeo

try:
    from samgeo.common import tms_to_geotiff
except ImportError:
    from leafmap import tms_to_geotiff


def chaikin_smooth(coords, iterations=2):
    """Làm mượt góc bậc thang bằng thuật toán Chaikin's Corner Cutting."""
    pts = list(coords)
    if len(pts) < 4:
        return pts

    is_closed = pts[0] == pts[-1]
    if is_closed:
        pts = pts[:-1]

    for _ in range(iterations):
        new_pts = []
        n = len(pts)
        for i in range(n):
            p0 = pts[i]
            p1 = pts[(i + 1) % n]
            q = (0.75 * p0[0] + 0.25 * p1[0], 0.75 * p0[1] + 0.25 * p1[1])
            r = (0.25 * p0[0] + 0.75 * p1[0], 0.25 * p0[1] + 0.75 * p1[1])
            new_pts.extend([q, r])
        pts = new_pts

    if is_closed:
        pts.append(pts[0])
    return pts


def smooth_geometry(geom, simplify_tol=0.00003, chaikin_iters=2):
    """Đơn giản hóa nhẹ rồi bo mượt cạnh cho Polygon / MultiPolygon."""
    simplified = geom.simplify(simplify_tol, preserve_topology=True)
    if simplified.is_empty:
        return geom

    if isinstance(simplified, Polygon):
        ext = chaikin_smooth(simplified.exterior.coords, chaikin_iters)
        ints = [chaikin_smooth(ring.coords, chaikin_iters) for ring in simplified.interiors]
        out = Polygon(ext, ints).buffer(0)
        return out if not out.is_empty else simplified

    if isinstance(simplified, MultiPolygon):
        parts = []
        for p in simplified.geoms:
            ext = chaikin_smooth(p.exterior.coords, chaikin_iters)
            ints = [chaikin_smooth(ring.coords, chaikin_iters) for ring in p.interiors]
            poly = Polygon(ext, ints).buffer(0)
            if not poly.is_empty:
                parts.append(poly)
        return unary_union(parts) if parts else simplified

    return simplified


def compute_iou(g1, g2):
    if g1.is_empty or g2.is_empty:
        return 0.0
    inter = g1.intersection(g2).area
    union = g1.union(g2).area
    return (inter / union) if union > 0 else 0.0


def refine_geojson(
    input_path: str,
    output_path: str,
    model_type: str = "vit_b",
    zoom: int = 18,
    min_iou: float = 0.35,
    pad_deg: float = 0.0004,
):
    gdf = gpd.read_file(input_path)
    if gdf.empty:
        print("File đầu vào rỗng.")
        return

    if gdf.crs is None:
        gdf = gdf.set_crs(epsg=4326)
    else:
        gdf = gdf.to_crs(epsg=4326)

    print(f"Đang khởi tạo mô hình SAM ({model_type})...")
    sam = SamGeo(
        model_type=model_type,
        automatic=False,
        sam_kwargs=None,
    )

    refined_geoms = []
    refined_areas_ha = []
    stats = {"sam_ok": 0, "fallback_smooth": 0}

    with tempfile.TemporaryDirectory() as tmpdir:
        for idx, row in tqdm(gdf.iterrows(), total=len(gdf), desc="Refining polygons"):
            orig_geom = row.geometry
            if orig_geom is None or orig_geom.is_empty:
                refined_geoms.append(orig_geom)
                refined_areas_ha.append(row.get("dien_tich_ha"))
                continue

            minx, miny, maxx, maxy = orig_geom.bounds
            bbox = [minx - pad_deg, miny - pad_deg, maxx + pad_deg, maxy + pad_deg]

            tif_path = os.path.join(tmpdir, f"tile_{idx}.tif")
            mask_path = os.path.join(tmpdir, f"mask_{idx}.tif")
            vec_path = os.path.join(tmpdir, f"vec_{idx}.geojson")

            best_geom = None
            try:
                tms_to_geotiff(
                    output=tif_path,
                    bbox=bbox,
                    zoom=zoom,
                    source="Satellite",
                    overwrite=True,
                    quiet=True,
                )

                sam.set_image(tif_path)
                # Dùng chính bbox của polygon gốc làm prompt cho SAM
                sam.predict(
                    boxes=[[minx, miny, maxx, maxy]],
                    point_crs="EPSG:4326",
                    output=mask_path,
                )
                sam.tiff_to_vector(mask_path, vec_path, simplify_tolerance=None)

                if os.path.exists(vec_path):
                    vec_gdf = gpd.read_file(vec_path).to_crs(epsg=4326)
                    if not vec_gdf.empty:
                        merged = unary_union(vec_gdf.geometry).buffer(0)
                        iou = compute_iou(orig_geom, merged)
                        if iou >= min_iou:
                            best_geom = smooth_geometry(merged, simplify_tol=0.00002, chaikin_iters=2)
                            stats["sam_ok"] += 1
            except Exception as e:
                print(f"\n[Warn] Feature #{idx} fallback smooth do lỗi SAM: {e}")

            if best_geom is None or best_geom.is_empty:
                best_geom = smooth_geometry(orig_geom, simplify_tol=0.00004, chaikin_iters=2)
                stats["fallback_smooth"] += 1

            refined_geoms.append(best_geom)

            # Tính lại diện tích theo hệ mét EPSG:3857 -> ha
            area_ha = gpd.GeoSeries([best_geom], crs="EPSG:4326").to_crs(epsg=3857).area.iloc[0] / 10000.0
            refined_areas_ha.append(round(float(area_ha), 4))

    out_gdf = gdf.copy()
    out_gdf["geometry"] = refined_geoms
    out_gdf["refined_area_ha"] = refined_areas_ha

    Path(output_path).parent.mkdir(parents=True, exist_ok=True)
    out_gdf.to_file(output_path, driver="GeoJSON")
    print(f"Hoàn tất! SAM bám vệ tinh: {stats['sam_ok']} | Fallback làm mượt: {stats['fallback_smooth']}")
    print(f"Đã xuất file: {output_path}")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="Làm đẹp Polygon vùng dừa bám ảnh vệ tinh bằng AI SAM")
    parser.add_argument("--input", required=True, help="File GeoJSON export từ Laravel")
    parser.add_argument("--output", required=True, help="File GeoJSON đầu ra sau khi refine")
    parser.add_argument("--model", default="vit_b", choices=["vit_b", "vit_l", "vit_h"], help="Mô hình SAM (vit_b nhanh nhất)")
    parser.add_argument("--zoom", type=int, default=18, help="Độ zoom ảnh vệ tinh (17 hoặc 18)")
    parser.add_argument("--min-iou", type=float, default=0.35, help="Ngưỡng IoU tối thiểu để chấp nhận kết quả AI")
    args = parser.parse_args()

    refine_geojson(
        input_path=args.input,
        output_path=args.output,
        model_type=args.model,
        zoom=args.zoom,
        min_iou=args.min_iou,
    )
