"""
Công cụ Mức 1: Làm mượt hình học (Douglas-Peucker + Chaikin Smoothing)
và cắt trừ lớp Sông, Kênh rạch để Polygon Vùng dừa mượt mà, không tràn xuống mặt nước.

Chạy cực nhanh trên CPU (vài giây cho hàng nghìn thửa), dùng chung môi trường .venv với sam_refine_vung_dua.
"""

import argparse
from pathlib import Path

import geopandas as gpd
from shapely.geometry import Polygon, MultiPolygon
from shapely.ops import unary_union
from shapely.strtree import STRtree
from tqdm import tqdm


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


def smooth_geometry(geom, simplify_tol=0.00004, chaikin_iters=2):
    """Đơn giản hóa bậc thang 10m rồi bo mượt cạnh cho Polygon / MultiPolygon."""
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


def keep_polygonal(geom):
    """Chỉ giữ lại phần Polygon/MultiPolygon sau phép cắt difference."""
    if geom is None or geom.is_empty:
        return None
    if isinstance(geom, (Polygon, MultiPolygon)):
        return geom
    if hasattr(geom, "geoms"):
        polys = [g for g in geom.geoms if isinstance(g, (Polygon, MultiPolygon)) and not g.is_empty]
        return unary_union(polys) if polys else None
    return None


def run_smooth(
    input_path: str,
    output_path: str,
    water_path: str = "",
    simplify_tol: float = 0.000045,
    chaikin_iters: int = 2,
):
    gdf = gpd.read_file(input_path)
    if gdf.empty:
        print("File đầu vào rỗng.")
        return

    if gdf.crs is None:
        gdf = gdf.set_crs(epsg=4326)
    else:
        gdf = gdf.to_crs(epsg=4326)

    water_geoms = []
    water_tree = None
    if water_path and Path(water_path).exists():
        print(f"Đang nạp lớp sông ngòi để cắt trừ mặt nước: {water_path} ...")
        water_gdf = gpd.read_file(water_path)
        if not water_gdf.empty:
            if water_gdf.crs is None:
                water_gdf = water_gdf.set_crs(epsg=4326)
            else:
                water_gdf = water_gdf.to_crs(epsg=4326)
            water_geoms = [g.buffer(0) for g in water_gdf.geometry if g is not None and not g.is_empty]
            if water_geoms:
                water_tree = STRtree(water_geoms)
                print(f"Đã nạp {len(water_geoms)} polygon sông/kênh vào spatial index.")

    refined_geoms = []
    refined_areas_ha = []
    clipped_count = 0

    for _, row in tqdm(gdf.iterrows(), total=len(gdf), desc="Smoothing & clipping"):
        orig_geom = row.geometry
        if orig_geom is None or orig_geom.is_empty:
            refined_geoms.append(orig_geom)
            refined_areas_ha.append(row.get("dien_tich_ha"))
            continue

        smoothed = smooth_geometry(orig_geom.buffer(0), simplify_tol=simplify_tol, chaikin_iters=chaikin_iters)

        # Cắt trừ phần tràn xuống sông/kênh rạch
        if water_tree is not None and smoothed is not None and not smoothed.is_empty:
            hit_indices = water_tree.query(smoothed, predicate="intersects")
            if len(hit_indices) > 0:
                water_union = unary_union([water_geoms[i] for i in hit_indices])
                diff = keep_polygonal(smoothed.difference(water_union))
                if diff is not None and not diff.is_empty:
                    smoothed = diff
                    clipped_count += 1

        refined_geoms.append(smoothed)
        area_ha = gpd.GeoSeries([smoothed], crs="EPSG:4326").to_crs(epsg=3857).area.iloc[0] / 10000.0
        refined_areas_ha.append(round(float(area_ha), 4))

    out_gdf = gdf.copy()
    out_gdf["geometry"] = refined_geoms
    out_gdf["refined_area_ha"] = refined_areas_ha

    Path(output_path).parent.mkdir(parents=True, exist_ok=True)
    out_gdf.to_file(output_path, driver="GeoJSON")
    print(f"Hoàn tất Mức 1 cho {len(out_gdf)} thửa! Số thửa đã cắt trừ sông/kênh: {clipped_count}")
    print(f"Đã xuất file: {output_path}")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="Mức 1: Làm mượt Polygon (Douglas-Peucker + Chaikin) & cắt trừ lớp sông ngòi")
    parser.add_argument("--input", required=True, help="File GeoJSON export từ Laravel")
    parser.add_argument("--output", required=True, help="File GeoJSON đầu ra sau khi làm mượt")
    parser.add_argument("--water", default="docs/LayerSongNgoiFinal.geojson", help="File GeoJSON lớp sông ngòi để cắt trừ")
    parser.add_argument("--simplify", type=float, default=0.000045, help="Ngưỡng Douglas-Peucker (độ, mặc định 0.000045 ~ 5m)")
    parser.add_argument("--iterations", type=int, default=2, help="Số vòng làm mượt Chaikin (1-3)")
    args = parser.parse_args()

    run_smooth(
        input_path=args.input,
        output_path=args.output,
        water_path=args.water,
        simplify_tol=args.simplify,
        chaikin_iters=args.iterations,
    )
