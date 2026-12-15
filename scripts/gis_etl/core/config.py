"""Cấu hình chung cho pipeline GIS ETL tỉnh Vĩnh Long."""

from __future__ import annotations

import hashlib
import os
from dataclasses import dataclass
from pathlib import Path
from typing import Tuple

from dotenv import load_dotenv
from shapely.geometry.base import BaseGeometry

BASE_DIR = Path(__file__).resolve().parent.parent
load_dotenv(BASE_DIR / ".env")


@dataclass(frozen=True)
class BBox:
    min_lng: float
    min_lat: float
    max_lng: float
    max_lat: float

    def as_tuple(self) -> Tuple[float, float, float, float]:
        return (self.min_lng, self.min_lat, self.max_lng, self.max_lat)

    def as_wfs_string(self) -> str:
        return f"{self.min_lng},{self.min_lat},{self.max_lng},{self.max_lat},EPSG:4326"


def get_vinh_long_bbox() -> BBox:
    raw = os.getenv("VINH_LONG_BBOX", "105.68,9.87,106.29,10.34")
    parts = [float(p.strip()) for p in raw.split(",")]
    if len(parts) != 4:
        raise ValueError("VINH_LONG_BBOX phải có đúng 4 giá trị: min_lng,min_lat,max_lng,max_lat")
    return BBox(parts[0], parts[1], parts[2], parts[3])


def get_pg_dsn() -> str:
    host = os.getenv("PGHOST", "127.0.0.1")
    port = os.getenv("PGPORT", "5432")
    dbname = os.getenv("PGDATABASE", "dongbo_txgn")
    user = os.getenv("PGUSER", "postgres")
    password = os.getenv("PGPASSWORD", "")
    return f"host={host} port={port} dbname={dbname} user={user} password={password}"


def compute_geom_hash(geom: BaseGeometry | None) -> str | None:
    if geom is None or geom.is_empty:
        return None
    return hashlib.sha256(geom.wkb).hexdigest()


def parse_csv_env(key: str) -> list[str]:
    raw = os.getenv(key, "").strip()
    if not raw:
        return []
    return [item.strip() for item in raw.split(",") if item.strip()]
