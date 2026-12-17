"""Georeferenced image & vector loader for FastSAM-OBIA GeoWorkbench.

Supports:
- GeoTIFF (.tif/.tiff) via rasterio (auto-reprojects bounds/coords to EPSG:4326)
- PNG/JPEG with worldfile (.pgw/.jgw), explicit bbox [minLng, minLat, maxLng, maxLat],
  or PIXEL mode when no georeference is provided.
- GeoJSON / JSON vector files (boundary clip, noisy river input, offline OSM).
"""

from __future__ import annotations

import json
import os
from dataclasses import dataclass
from typing import Any, Dict, List, Optional, Tuple

import numpy as np
from PIL import Image
from shapely.geometry import shape
from shapely.ops import unary_union
from shapely.validation import make_valid

try:
    import rasterio
    from pyproj import Transformer
except ImportError:
    rasterio = None
    Transformer = None


@dataclass
class LoadedRaster:
    image_rgb: np.ndarray  # H x W x 3 uint8
    crs: str  # "EPSG:4326" or "PIXEL"
    bbox: Optional[Tuple[float, float, float, float]]  # (min_x, min_y, max_x, max_y) in EPSG:4326
    width: int
    height: int
    source_crs: Optional[str] = None
    affine: Optional[Tuple[float, float, float, float, float, float]] = None  # (a, b, c, d, e, f)

    def pixel_to_coord(self, px: float, py: float) -> Tuple[float, float]:
        """Convert (col=px, row=py) to output coordinate (lng, lat) or (px, py)."""
        if self.crs == "PIXEL":
            return (round(float(px), 2), round(float(py), 2))

        if self.affine is not None:
            a, b, c, d, e, f = self.affine
            x = a * px + b * py + c
            y = d * px + e * py + f
            if self.source_crs and self.source_crs.upper() != "EPSG:4326" and Transformer is not None:
                transformer = Transformer.from_crs(self.source_crs, "EPSG:4326", always_xy=True)
                x, y = transformer.transform(x, y)
            return (round(float(x), 7), round(float(y), 7))

        if self.bbox is not None:
            min_lng, min_lat, max_lng, max_lat = self.bbox
            lng = min_lng + (px / max(1, self.width)) * (max_lng - min_lng)
            lat = max_lat - (py / max(1, self.height)) * (max_lat - min_lat)
            return (round(float(lng), 7), round(float(lat), 7))

        return (round(float(px), 2), round(float(py), 2))


def _read_worldfile(image_path: str) -> Optional[Tuple[float, float, float, float, float, float]]:
    base, ext = os.path.splitext(image_path)
    ext_low = ext.lower()
    candidates = [base + ".wld"]
    if ext_low == ".png":
        candidates.insert(0, base + ".pgw")
    elif ext_low in (".jpg", ".jpeg"):
        candidates.insert(0, base + ".jgw")
    elif ext_low in (".tif", ".tiff"):
        candidates.insert(0, base + ".tfw")

    for wf in candidates:
        if os.path.isfile(wf):
            with open(wf, "r", encoding="utf-8") as f:
                vals = [float(line.strip()) for line in f if line.strip()]
            if len(vals) >= 6:
                # Worldfile order: A, D, B, E, C, F -> Affine (a, b, c, d, e, f)
                return (vals[0], vals[2], vals[4], vals[1], vals[3], vals[5])
    return None


def load_raster(
    image_path: str,
    bbox: Optional[List[float]] = None,
    force_pixel_mode: bool = False,
) -> LoadedRaster:
    """Load GeoTIFF, PNG, or JPEG into a normalized LoadedRaster."""
    if not os.path.isfile(image_path):
        raise FileNotFoundError(f"Không tìm thấy file ảnh: {image_path}")

    ext = os.path.splitext(image_path)[1].lower()
    if ext in (".tif", ".tiff") and rasterio is not None and not force_pixel_mode:
        with rasterio.open(image_path) as src:
            bands = min(3, src.count)
            arr = src.read(list(range(1, bands + 1)))
            if bands == 1:
                arr = np.repeat(arr, 3, axis=0)
            rgb = np.transpose(arr, (1, 2, 0))
            if rgb.dtype != np.uint8:
                rgb_max = float(np.max(rgb)) if rgb.size else 1.0
                rgb = np.clip((rgb.astype(np.float32) / max(rgb_max, 1e-6)) * 255.0, 0, 255).astype(np.uint8)

            h, w = rgb.shape[:2]
            src_crs = src.crs.to_string() if src.crs else None
            t = src.transform
            affine = (t.a, t.b, t.c, t.d, t.e, t.f) if src_crs else None

            if src_crs:
                bounds = src.bounds
                min_x, min_y, max_x, max_y = bounds.left, bounds.bottom, bounds.right, bounds.top
                if src_crs.upper() != "EPSG:4326" and Transformer is not None:
                    tr = Transformer.from_crs(src_crs, "EPSG:4326", always_xy=True)
                    min_x, min_y = tr.transform(min_x, min_y)
                    max_x, max_y = tr.transform(max_x, max_y)
                return LoadedRaster(
                    image_rgb=rgb,
                    crs="EPSG:4326",
                    bbox=(float(min_x), float(min_y), float(max_x), float(max_y)),
                    width=w,
                    height=h,
                    source_crs=src_crs,
                    affine=affine,
                )

    img = Image.open(image_path).convert("RGB")
    rgb = np.array(img, dtype=np.uint8)
    h, w = rgb.shape[:2]

    if not force_pixel_mode:
        wf_affine = _read_worldfile(image_path)
        if wf_affine is not None:
            a, b, c, d, e, f = wf_affine
            xs = [c, a * w + c]
            ys = [f, e * h + f]
            return LoadedRaster(
                image_rgb=rgb,
                crs="EPSG:4326",
                bbox=(min(xs), min(ys), max(xs), max(ys)),
                width=w,
                height=h,
                source_crs="EPSG:4326",
                affine=wf_affine,
            )

        if bbox and len(bbox) == 4:
            min_lng, min_lat, max_lng, max_lat = [float(v) for v in bbox]
            return LoadedRaster(
                image_rgb=rgb,
                crs="EPSG:4326",
                bbox=(min_lng, min_lat, max_lng, max_lat),
                width=w,
                height=h,
            )

    return LoadedRaster(
        image_rgb=rgb,
        crs="PIXEL",
        bbox=None,
        width=w,
        height=h,
    )


def load_geojson_geometries(geojson_path: str) -> Tuple[List[Dict[str, Any]], Any]:
    """Load a GeoJSON FeatureCollection/Feature/Geometry and return (features, union_geometry)."""
    with open(geojson_path, "r", encoding="utf-8") as f:
        data = json.load(f)

    features: List[Dict[str, Any]] = []
    geoms = []

    if data.get("type") == "FeatureCollection":
        raw_features = data.get("features", [])
    elif data.get("type") == "Feature":
        raw_features = [data]
    else:
        raw_features = [{"type": "Feature", "geometry": data, "properties": {}}]

    for feat in raw_features:
        geom_dict = feat.get("geometry")
        if not geom_dict:
            continue
        geom = make_valid(shape(geom_dict))
        if geom.is_empty:
            continue
        geoms.append(geom)
        features.append(
            {
                "geometry": geom,
                "properties": feat.get("properties") or {},
            }
        )

    union_geom = make_valid(unary_union(geoms)) if geoms else None
    return features, union_geom
