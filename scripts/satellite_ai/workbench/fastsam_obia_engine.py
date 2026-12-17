"""FastSAM + OBIA segmentation, tiling, polygon/polyline extraction, and boundary clipping."""

from __future__ import annotations

import math
from typing import Any, Dict, List, Optional, Tuple

import cv2
import numpy as np
from shapely.geometry import LineString, MultiLineString, Polygon, mapping
from shapely.ops import linemerge, unary_union
from shapely.validation import make_valid

from .georef_loader import LoadedRaster

try:
    import torch
    from ultralytics import FastSAM
except ImportError:
    torch = None
    FastSAM = None

try:
    from skimage.morphology import skeletonize
except ImportError:
    skeletonize = None


OBIA_PRESETS: Dict[str, Dict[str, Any]] = {
    "river": {
        "label": "Sông ngòi / Mặt nước",
        "geometry_type": "Polygon",
        "hsv_lower": [75, 25, 20],
        "hsv_upper": [145, 255, 210],
        "min_area_px": 150,
        "max_area_px": 5_000_000,
        "min_elongation": 1.0,
        "simplify_tolerance": 1.5,
    },
    "road": {
        "label": "Đường giao thông",
        "geometry_type": "LineString",
        "hsv_lower": [0, 0, 90],
        "hsv_upper": [180, 65, 235],
        "min_area_px": 120,
        "max_area_px": 2_000_000,
        "min_elongation": 2.2,
        "simplify_tolerance": 2.0,
    },
    "canopy": {
        "label": "Vườn cây / Vùng dừa",
        "geometry_type": "Polygon",
        "hsv_lower": [28, 35, 25],
        "hsv_upper": [95, 255, 220],
        "min_area_px": 200,
        "max_area_px": 10_000_000,
        "min_elongation": 1.0,
        "simplify_tolerance": 2.0,
    },
    "building": {
        "label": "Công trình / Mái nhà",
        "geometry_type": "Polygon",
        "hsv_lower": [0, 20, 80],
        "hsv_upper": [25, 255, 255],
        "min_area_px": 80,
        "max_area_px": 500_000,
        "min_elongation": 1.0,
        "simplify_tolerance": 1.0,
    },
    "custom": {
        "label": "Tùy chỉnh",
        "geometry_type": "Polygon",
        "hsv_lower": [0, 0, 0],
        "hsv_upper": [180, 255, 255],
        "min_area_px": 100,
        "max_area_px": 10_000_000,
        "min_elongation": 1.0,
        "simplify_tolerance": 1.5,
    },
}


def detect_runtime_device() -> Tuple[str, str]:
    """Auto-detect CUDA GPU vs CPU and choose FastSAM model weight."""
    if torch is not None and torch.cuda.is_available():
        return ("cuda", "FastSAM-x.pt")
    return ("cpu", "FastSAM-s.pt")


def _compute_elongation(poly: Polygon) -> float:
    rect = poly.minimum_rotated_rectangle
    if not isinstance(rect, Polygon):
        return 1.0
    coords = list(rect.exterior.coords)
    if len(coords) < 4:
        return 1.0
    d1 = math.hypot(coords[1][0] - coords[0][0], coords[1][1] - coords[0][1])
    d2 = math.hypot(coords[2][0] - coords[1][0], coords[2][1] - coords[1][1])
    short_side = max(min(d1, d2), 1e-3)
    long_side = max(d1, d2)
    return long_side / short_side


def _extract_masks_tile(
    tile_rgb: np.ndarray,
    preset: Dict[str, Any],
    model: Any = None,
    device: str = "cpu",
) -> List[np.ndarray]:
    """Run FastSAM on a tile and filter by OBIA HSV spectral rule; fallback to OpenCV OBIA."""
    hsv = cv2.cvtColor(tile_rgb, cv2.COLOR_RGB2HSV)
    lower = np.array(preset["hsv_lower"], dtype=np.uint8)
    upper = np.array(preset["hsv_upper"], dtype=np.uint8)
    spectral_mask = cv2.inRange(hsv, lower, upper)

    kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (5, 5))
    spectral_mask = cv2.morphologyEx(spectral_mask, cv2.MORPH_OPEN, kernel)
    spectral_mask = cv2.morphologyEx(spectral_mask, cv2.MORPH_CLOSE, kernel)

    masks: List[np.ndarray] = []

    if model is not None:
        try:
            results = model(tile_rgb, device=device, retina_masks=True, imgsz=1024, conf=0.35, iou=0.7, verbose=False)
            if results and results[0].masks is not None:
                raw_masks = results[0].masks.data.cpu().numpy()
                for m in raw_masks:
                    m_bin = (m > 0.5).astype(np.uint8) * 255
                    if m_bin.shape != spectral_mask.shape:
                        m_bin = cv2.resize(m_bin, (spectral_mask.shape[1], spectral_mask.shape[0]), interpolation=cv2.INTER_NEAREST)
                    area = int(np.count_nonzero(m_bin))
                    if area < preset["min_area_px"]:
                        continue
                    overlap = int(np.count_nonzero(cv2.bitwise_and(m_bin, spectral_mask)))
                    if (overlap / max(area, 1)) >= 0.35:
                        masks.append(m_bin)
                if masks:
                    return masks
        except Exception:
            pass

    # Fallback OBIA connected-components mask (fast & deterministic on CPU without weights)
    if np.count_nonzero(spectral_mask) > 0:
        masks.append(spectral_mask)
    return masks


def _mask_to_pixel_polygons(mask: np.ndarray, offset_x: int, offset_y: int, min_area_px: float) -> List[Polygon]:
    contours, _ = cv2.findContours(mask, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
    polys: List[Polygon] = []
    for cnt in contours:
        if len(cnt) < 3:
            continue
        pts = [(float(p[0][0] + offset_x), float(p[0][1] + offset_y)) for p in cnt]
        poly = make_valid(Polygon(pts))
        if poly.is_empty:
            continue
        if poly.geom_type == "Polygon" and poly.area >= min_area_px:
            polys.append(poly)
        elif poly.geom_type == "MultiPolygon":
            for sub in poly.geoms:
                if sub.area >= min_area_px:
                    polys.append(sub)
    return polys


def _polygon_to_centerline(poly: Polygon, simplify_px: float) -> List[LineString]:
    """Extract centerline polyline(s) from a pixel-space Polygon via skeletonization."""
    minx, miny, maxx, maxy = poly.bounds
    w = max(4, int(math.ceil(maxx - minx)) + 4)
    h = max(4, int(math.ceil(maxy - miny)) + 4)
    if w * h > 4_000_000:
        return [LineString(poly.exterior.coords).simplify(simplify_px)]

    canvas = np.zeros((h, w), dtype=np.uint8)
    pts = np.array([[int(round(x - minx + 2)), int(round(y - miny + 2))] for x, y in poly.exterior.coords], dtype=np.int32)
    cv2.fillPoly(canvas, [pts], 255)

    if skeletonize is not None:
        skel = (skeletonize(canvas > 0).astype(np.uint8)) * 255
    else:
        # Lightweight morphological thinning fallback
        skel = cv2.ximgproc.thinning(canvas) if hasattr(cv2, "ximgproc") else cv2.Canny(canvas, 50, 150)

    contours, _ = cv2.findContours(skel, cv2.RETR_LIST, cv2.CHAIN_APPROX_NONE)
    lines: List[LineString] = []
    for cnt in contours:
        if len(cnt) < 2:
            continue
        coords = [(float(p[0][0] + minx - 2), float(p[0][1] + miny - 2)) for p in cnt]
        line = LineString(coords).simplify(max(0.5, simplify_px))
        if not line.is_empty and line.length >= 4.0:
            lines.append(line)

    if not lines:
        return [LineString(poly.exterior.coords).simplify(simplify_px)]

    merged = linemerge(lines)
    if isinstance(merged, LineString):
        return [merged]
    if isinstance(merged, MultiLineString):
        return list(merged.geoms)
    return lines


def _transform_geom_to_output(geom: Any, raster: LoadedRaster) -> Any:
    """Transform pixel-space Shapely geometry to output CRS (EPSG:4326 or PIXEL)."""
    if geom.geom_type == "Polygon":
        ext = [raster.pixel_to_coord(x, y) for x, y in geom.exterior.coords]
        holes = [[raster.pixel_to_coord(x, y) for x, y in ring.coords] for ring in geom.interiors]
        return make_valid(Polygon(ext, holes))
    if geom.geom_type == "LineString":
        return LineString([raster.pixel_to_coord(x, y) for x, y in geom.coords])
    return geom


def run_fastsam_obia(
    raster: LoadedRaster,
    config: Dict[str, Any],
    boundary_geom: Any = None,
    log_fn=print,
) -> Dict[str, Any]:
    """Run tiled FastSAM + OBIA segmentation and return a GeoJSON FeatureCollection."""
    preset_key = config.get("preset", "river")
    preset = dict(OBIA_PRESETS.get(preset_key, OBIA_PRESETS["custom"]))
    for key in ("geometry_type", "hsv_lower", "hsv_upper", "min_area_px", "max_area_px", "min_elongation", "simplify_tolerance"):
        if key in config and config[key] is not None:
            preset[key] = config[key]

    device, weight_name = detect_runtime_device()
    model = None
    if FastSAM is not None and config.get("use_fastsam", True):
        try:
            log_fn(f"[FastSAM-OBIA] Khởi tạo {weight_name} trên thiết bị: {device.upper()}")
            model = FastSAM(weight_name)
        except Exception as exc:
            log_fn(f"[FastSAM-OBIA] Không tải được {weight_name} ({exc}), chuyển sang OBIA OpenCV fallback.")

    tile_size = int(config.get("tile_size", 1024))
    overlap = int(config.get("tile_overlap", 128))
    step = max(128, tile_size - overlap)

    all_polys: List[Polygon] = []
    ys = list(range(0, raster.height, step))
    xs = list(range(0, raster.width, step))
    total_tiles = max(1, len(ys) * len(xs))
    done_tiles = 0

    for y0 in ys:
        for x0 in xs:
            y1 = min(raster.height, y0 + tile_size)
            x1 = min(raster.width, x0 + tile_size)
            tile = raster.image_rgb[y0:y1, x0:x1]
            masks = _extract_masks_tile(tile, preset, model=model, device=device)
            for m in masks:
                all_polys.extend(_mask_to_pixel_polygons(m, x0, y0, float(preset["min_area_px"])))
            done_tiles += 1
            pct = int(10 + (done_tiles / total_tiles) * 55)
            log_fn(f"[PROGRESS] {pct}% Đã xử lý tile {done_tiles}/{total_tiles}")

    # Stitch polygons across tile boundaries
    stitched: List[Polygon] = []
    if all_polys:
        merged = make_valid(unary_union(all_polys))
        if merged.geom_type == "Polygon":
            stitched = [merged]
        elif merged.geom_type == "MultiPolygon":
            stitched = list(merged.geoms)

    features: List[Dict[str, Any]] = []
    simplify_px = float(preset["simplify_tolerance"])
    min_area = float(preset["min_area_px"])
    max_area = float(preset["max_area_px"])
    min_elong = float(preset["min_elongation"])
    target_geom_type = str(preset.get("geometry_type", "Polygon"))

    idx = 0
    for poly in stitched:
        if poly.area < min_area or poly.area > max_area:
            continue
        elong = _compute_elongation(poly)
        if elong < min_elong:
            continue

        poly_s = make_valid(poly.simplify(simplify_px, preserve_topology=True))
        if poly_s.is_empty:
            continue

        pixel_geoms = _polygon_to_centerline(poly_s, simplify_px) if target_geom_type == "LineString" else [poly_s]

        for g_px in pixel_geoms:
            g_out = _transform_geom_to_output(g_px, raster)
            if boundary_geom is not None and raster.crs == "EPSG:4326":
                g_out = make_valid(g_out.intersection(boundary_geom))
                if g_out.is_empty:
                    continue

            idx += 1
            features.append(
                {
                    "type": "Feature",
                    "geometry": mapping(g_out),
                    "properties": {
                        "feature_index": idx,
                        "layer_type": preset_key,
                        "label": preset["label"],
                        "area_px": round(float(poly.area), 1),
                        "elongation": round(float(elong), 2),
                        "crs": raster.crs,
                        "is_denoised": False,
                    },
                }
            )

    log_fn(f"[PROGRESS] 75% Hoàn tất FastSAM-OBIA: trích xuất {len(features)} đối tượng ({target_geom_type}).")
    return {
        "type": "FeatureCollection",
        "crs": raster.crs,
        "features": features,
    }
