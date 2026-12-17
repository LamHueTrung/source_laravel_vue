"""Tool tải Raster Tiles quy hoạch & vệ tinh Himawari từ quyhoachvietnam.com.vn cho tỉnh Vĩnh Long mới."""

from __future__ import annotations

import argparse
import math
import os
import sys
import urllib.error
import urllib.request
from concurrent.futures import ThreadPoolExecutor, as_completed
from datetime import datetime, timedelta, timezone
from pathlib import Path

from dotenv import load_dotenv

BASE_DIR = Path(__file__).resolve().parent
PROJECT_ROOT = BASE_DIR.parent.parent
load_dotenv(BASE_DIR / ".env")

DEFAULT_BBOX = os.getenv("VINH_LONG_BBOX", "105.67,9.52,106.86,10.35")
DEFAULT_SOURCES = os.getenv("QUYHOACH_VN_SOURCES", "data65/qhctravinh,data144/qhcbentre")
USER_AGENT = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36"


def deg2tile(lon: float, lat: float, zoom: int) -> tuple[int, int]:
    n = 2**zoom
    x = int((lon + 180.0) / 360.0 * n)
    lat_rad = math.radians(lat)
    y = int((1.0 - math.asinh(math.tan(lat_rad)) / math.pi) / 2.0 * n)
    return max(0, min(n - 1, x)), max(0, min(n - 1, y))


def parse_bbox(raw: str) -> tuple[float, float, float, float]:
    parts = [float(p.strip()) for p in raw.split(",")]
    if len(parts) != 4:
        raise ValueError(f"BBOX không hợp lệ: {raw}")
    return parts[0], parts[1], parts[2], parts[3]


def download_file(url: str, dest: Path, timeout: int = 12) -> str:
    if dest.exists() and dest.stat().st_size > 0:
        return "cached"

    req = urllib.request.Request(
        url,
        headers={
            "User-Agent": USER_AGENT,
            "Referer": "https://quyhoachvietnam.com.vn/",
        },
    )
    try:
        with urllib.request.urlopen(req, timeout=timeout) as resp:
            if resp.status != 200:
                return f"skip_{resp.status}"
            data = resp.read()
            if not data:
                return "empty"
            dest.parent.mkdir(parents=True, exist_ok=True)
            dest.write_bytes(data)
            return "downloaded"
    except urllib.error.HTTPError as e:
        return f"http_{e.code}"
    except Exception:
        return "error"


def run_planning(sources: list[str], bbox: tuple[float, float, float, float], min_z: int, max_z: int, workers: int) -> None:
    min_lng, min_lat, max_lng, max_lat = bbox
    cache_root = PROJECT_ROOT / "storage" / "app" / "tile-cache" / "quyhoach-vn"

    tasks: list[tuple[str, Path]] = []
    for src in sources:
        src_clean = src.strip("/")
        slug = src_clean.replace("/", "_")
        for z in range(min_z, max_z + 1):
            x_min, y_max = deg2tile(min_lng, min_lat, z)
            x_max, y_min = deg2tile(max_lng, max_lat, z)
            for x in range(min(x_min, x_max), max(x_min, x_max) + 1):
                for y in range(min(y_min, y_max), max(y_min, y_max) + 1):
                    url = f"https://quyhoachvietnam.com.vn/{src_clean}/{z}/{x}/{y}.png"
                    dest = cache_root / slug / str(z) / str(x) / f"{y}.png"
                    tasks.append((url, dest))

    print(f"[QuyHoachVN] Tổng số tile cần kiểm tra/tải: {len(tasks)} (z={min_z}..{max_z}, sources={sources})")
    stats: dict[str, int] = {}
    with ThreadPoolExecutor(max_workers=workers) as pool:
        futures = [pool.submit(download_file, u, d) for u, d in tasks]
        for idx, fut in enumerate(as_completed(futures), 1):
            st = fut.result()
            stats[st] = stats.get(st, 0) + 1
            if idx % 200 == 0 or idx == len(tasks):
                print(f"[QuyHoachVN] Tiến độ {idx}/{len(tasks)} | {stats}")

    print(f"[QuyHoachVN] Hoàn tất! Kết quả: {stats}")


def resolve_himawari_slot() -> tuple[str, str]:
    now = datetime.now(timezone.utc) - timedelta(minutes=20)
    minute = (now.minute // 10) * 10
    base = now.replace(minute=minute, second=0, microsecond=0)
    for step in range(18):
        dt = base - timedelta(minutes=10 * step)
        date_str = dt.strftime("%Y-%m-%d")
        hhmm = dt.strftime("%H%M")
        # Himawari sử dụng thứ tự {z}/{y}/{x}.jpg (VD: 7/60/99.jpg)
        probe_url = f"https://quyhoachvietnam.com.vn/earth/data/viqy/himawari/{date_str}/{hhmm}/7/60/99.jpg"
        req = urllib.request.Request(probe_url, headers={"User-Agent": USER_AGENT, "Referer": "https://quyhoachvietnam.com.vn/"})
        try:
            with urllib.request.urlopen(req, timeout=8) as r:
                if r.status == 200 and len(r.read()) > 100:
                    return date_str, hhmm
        except Exception:
            continue
    return base.strftime("%Y-%m-%d"), base.strftime("%H%M")


def run_himawari(bbox: tuple[float, float, float, float], zoom: int, workers: int) -> None:
    min_lng, min_lat, max_lng, max_lat = bbox
    date_str, hhmm = resolve_himawari_slot()
    cache_root = PROJECT_ROOT / "storage" / "app" / "tile-cache" / "himawari" / date_str / hhmm

    x_min, y_max = deg2tile(min_lng, min_lat, zoom)
    x_max, y_min = deg2tile(max_lng, max_lat, zoom)

    tasks: list[tuple[str, Path]] = []
    for x in range(min(x_min, x_max), max(x_min, x_max) + 1):
        for y in range(min(y_min, y_max), max(y_min, y_max) + 1):
            url = f"https://quyhoachvietnam.com.vn/earth/data/viqy/himawari/{date_str}/{hhmm}/{zoom}/{y}/{x}.jpg"
            dest = cache_root / str(zoom) / str(x) / f"{y}.jpg"
            tasks.append((url, dest))

    print(f"[Himawari] Khung giờ UTC: {date_str} {hhmm} | Tiles: {len(tasks)} (z={zoom})")
    stats: dict[str, int] = {}
    with ThreadPoolExecutor(max_workers=workers) as pool:
        futures = [pool.submit(download_file, u, d) for u, d in tasks]
        for fut in as_completed(futures):
            st = fut.result()
            stats[st] = stats.get(st, 0) + 1

    print(f"[Himawari] Hoàn tất! Kết quả: {stats}")


def main() -> int:
    parser = argparse.ArgumentParser(description="Tải tile Quy hoạch & Himawari từ quyhoachvietnam.com.vn cho Vĩnh Long mới")
    parser.add_argument("--mode", choices=["planning", "himawari", "all"], default="all")
    parser.add_argument("--bbox", default=DEFAULT_BBOX, help="min_lng,min_lat,max_lng,max_lat")
    parser.add_argument("--sources", default=DEFAULT_SOURCES, help="Danh sách nguồn quy hoạch phân tách bởi dấu phẩy")
    parser.add_argument("--min-zoom", type=int, default=10)
    parser.add_argument("--max-zoom", type=int, default=14)
    parser.add_argument("--himawari-zoom", type=int, default=7)
    parser.add_argument("--workers", type=int, default=8)
    args = parser.parse_args()

    bbox = parse_bbox(args.bbox)
    sources = [s.strip() for s in args.sources.split(",") if s.strip()]

    if args.mode in ("planning", "all"):
        run_planning(sources, bbox, args.min_zoom, args.max_zoom, args.workers)
    if args.mode in ("himawari", "all"):
        run_himawari(bbox, args.himawari_zoom, args.workers)

    return 0


if __name__ == "__main__":
    sys.exit(main())
