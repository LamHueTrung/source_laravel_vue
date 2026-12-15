"""Lớp 3: Tải trọng & Tĩnh không cầu (Công bố tỉnh Vĩnh Long & Cục Đường thủy nội địa).

Kỹ thuật: Tải PDF từ URL công bố, trích xuất bảng bằng pdfplumber và chạy
Spatial Join vào điểm cầu trong bảng gis_roads_bridges.
"""

from __future__ import annotations

import hashlib
import io
import os
import re
from typing import Any

import pdfplumber
import requests

from core.config import parse_csv_env
from core.postgis_writer import PostGISWriter

LAYER_NAME = "bridge_loads"
SOURCE_NAME = "vinh_long_bridge_load_pdf"


def run(writer: PostGISWriter) -> dict[str, Any]:
    pdf_urls = parse_csv_env("BRIDGE_LOAD_PDF_URLS")
    radius_m = float(os.getenv("BRIDGE_SPATIAL_JOIN_RADIUS_M", "150"))

    log_id, t0 = writer.start_sync_log(LAYER_NAME, SOURCE_NAME, {"pdf_count": len(pdf_urls), "radius_m": radius_m})

    if not pdf_urls:
        msg = "Chưa cấu hình BRIDGE_LOAD_PDF_URLS trong .env"
        writer.finish_sync_log(log_id, t0, "skipped", error_message=msg)
        return {"layer": LAYER_NAME, "status": "skipped", "message": msg}

    try:
        rows: list[dict[str, Any]] = []
        for url in pdf_urls:
            resp = requests.get(url, timeout=60)
            resp.raise_for_status()
            extracted = _extract_tables_from_pdf(resp.content, url)
            rows.extend(extracted)

        upserted = writer.upsert_bridge_loads(rows)
        joined = writer.spatial_join_bridge_loads(radius_m=radius_m)

        writer.finish_sync_log(
            log_id,
            t0,
            "success",
            fetched_count=len(rows),
            upserted_count=upserted,
            meta={"pdf_count": len(pdf_urls), "spatial_joined": joined},
        )
        return {"layer": LAYER_NAME, "status": "success", "fetched": len(rows), "upserted": upserted, "joined": joined}
    except Exception as exc:
        writer.finish_sync_log(log_id, t0, "failed", error_message=str(exc))
        raise


def _extract_tables_from_pdf(pdf_bytes: bytes, source_url: str) -> list[dict[str, Any]]:
    records: list[dict[str, Any]] = []
    with pdfplumber.open(io.BytesIO(pdf_bytes)) as pdf:
        for page_idx, page in enumerate(pdf.pages):
            tables = page.extract_tables() or []
            for table in tables:
                if not table or len(table) < 2:
                    continue
                headers = [_norm(c) for c in table[0]]
                for row_idx, raw_row in enumerate(table[1:]):
                    cells = [str(c).strip() if c else "" for c in raw_row]
                    if not any(cells):
                        continue
                    row_map = {headers[i]: cells[i] for i in range(min(len(headers), len(cells)))}
                    ten_cau = _find_col(row_map, ["ten cau", "cau", "cong trinh"]) or cells[1 if len(cells) > 1 else 0]
                    if not ten_cau or len(ten_cau) < 2:
                        continue

                    tuyen = _find_col(row_map, ["tuyen", "duong", "song", "kenh"])
                    tai_trong = _parse_number(_find_col(row_map, ["tai trong", "hl", "tan"]))
                    tk_ngang = _parse_number(_find_col(row_map, ["tinh khong ngang", "khoang thong thuyen", "rong"]))
                    tk_cao = _parse_number(_find_col(row_map, ["tinh khong cao", "chieu cao", "cao"]))

                    ext_id = hashlib.md5(f"{source_url}:{ten_cau.lower()}:{tuyen or ''}".encode()).hexdigest()
                    records.append(
                        {
                            "source": SOURCE_NAME,
                            "external_id": ext_id,
                            "ten_cau": ten_cau[:255],
                            "tuyen_duong_song": tuyen[:255] if tuyen else None,
                            "tai_trong_tan": tai_trong,
                            "tinh_khong_ngang_m": tk_ngang,
                            "tinh_khong_cao_m": tk_cao,
                            "van_ban_cong_bo": source_url[:255],
                            "ngay_cong_bo": None,
                            "properties": {"page": page_idx + 1, "row": row_idx + 1, "raw": row_map},
                            "wkt": None,
                        }
                    )
    return records


def _norm(text: Any) -> str:
    return re.sub(r"\s+", " ", str(text or "").strip().lower())


def _find_col(row_map: dict[str, str], keywords: list[str]) -> str | None:
    for k, v in row_map.items():
        if any(kw in k for kw in keywords) and v:
            return v
    return None


def _parse_number(val: str | None) -> float | None:
    if not val:
        return None
    m = re.search(r"(\d+(?:[.,]\d+)?)", val)
    if not m:
        return None
    return float(m.group(1).replace(",", "."))
