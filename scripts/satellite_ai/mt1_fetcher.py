"""Tải & ghép ảnh vệ tinh Google mt1 theo BBOX của 1 xã (có cache cục bộ)."""

from __future__ import annotations

import io
import math
from concurrent.futures import ThreadPoolExecutor, as_completed
from pathlib import Path

import numpy as np
import requests
from PIL import Image

USER_AGENT = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36"


def deg2tile(lon: float, lat: float, zoom: int) -> tuple[int, int]:
    n = 2**zoom
    x = int((lon + 180.0) / 360.0 * n)
    lat_rad = math.radians(lat)
    y = int((1.0 - math.asinh(math.tan(lat_rad)) / math.pi) / 2.0 * n)
    return max(0, min(n - 1, x)), max(0, min(n - 1, y))


def tile2deg(x: float, y: float, zoom: int) -> tuple[float, float]:
    n = 2**zoom
    lon = x / n * 360.0 - 180.0
    lat_rad = math.atan(math.sinh(math.pi * (1.0 - 2.0 * y / n)))
    lat = math.degrees(lat_rad)
    return lon, lat


def _fetch_single_tile(z: int, x: int, y: int, cache_dir: Path) -> tuple[int, int, Image.Image | None]:
    cache_path = cache_dir / str(z) / str(x) / f"{y}.jpg"
    if cache_path.exists() and cache_path.stat().st_size > 0:
        try:
            return x, y, Image.open(cache_path).convert("RGB")
        except Exception:
            pass

    url = f"https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}"
    try:
        r = requests.get(url, headers={"User-Agent": USER_AGENT}, timeout=12)
        if r.status_code == 200 and len(r.content) > 200:
            cache_path.parent.mkdir(parents=True, exist_ok=True)
            cache_path.write_bytes(r.content)
            return x, y, Image.open(io.BytesIO(r.content)).convert("RGB")
    except Exception:
        pass
    return x, y, None


def fetch_mt1_mosaic(
    bbox: tuple[float, float, float, float],
    zoom: int,
    cache_dir: Path,
    workers: int = 6,
) -> tuple[np.ndarray, tuple[float, float, float, float]]:
    """
    Ghép các tile mt1 phủ bbox thành mảng RGB (H, W, 3) và trả về bbox thực tế của ảnh ghép.
    """
    min_lng, min_lat, max_lng, max_lat = bbox
    x_min, y_max = deg2tile(min_lng, min_lat, zoom)
    x_max, y_min = deg2tile(max_lng, max_lat, zoom)

    xs = range(min(x_min, x_max), max(x_min, x_max) + 1)
    ys = range(min(y_min, y_max), max(y_min, y_max) + 1)
    cols = len(xs)
    rows = len(ys)

    canvas = Image.new("RGB", (cols * 256, rows * 256), (0, 0, 0))
    x0, y0 = min(x_min, x_max), min(y_min, y_max)

    with ThreadPoolExecutor(max_workers=workers) as pool:
        futures = [pool.submit(_fetch_single_tile, zoom, x, y, cache_dir) for x in xs for y in ys]
        for fut in as_completed(futures):
            tx, ty, img = fut.result()
            if img is not None:
                canvas.paste(img, ((tx - x0) * 256, (ty - y0) * 256))

    actual_min_lng, actual_max_lat = tile2deg(x0, y0, zoom)
    actual_max_lng, actual_min_lat = tile2deg(x0 + cols, y0 + rows, zoom)

    return np.asarray(canvas, dtype=np.uint8), (actual_min_lng, actual_min_lat, actual_max_lng, actual_max_lat)
