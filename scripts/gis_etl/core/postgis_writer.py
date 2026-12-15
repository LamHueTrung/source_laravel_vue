"""Module ghi dữ liệu vào PostgreSQL/PostGIS hỗ trợ Upsert & Staging COPY."""

from __future__ import annotations

import json
import time
from typing import Any, Iterable, Sequence

import psycopg
from psycopg.types.json import Jsonb

from core.config import get_pg_dsn


class PostGISWriter:
    def __init__(self, dsn: str | None = None) -> None:
        self.dsn = dsn or get_pg_dsn()

    def connect(self) -> psycopg.Connection:
        return psycopg.connect(self.dsn, autocommit=False, prepare_threshold=None)

    def start_sync_log(self, layer_name: str, source: str, meta: dict[str, Any] | None = None) -> tuple[int, float]:
        t0 = time.perf_counter()
        with self.connect() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    INSERT INTO gis_sync_logs (layer_name, source, status, meta, started_at, created_at, updated_at)
                    VALUES (%s, %s, 'running', %s, NOW(), NOW(), NOW())
                    RETURNING id
                    """,
                    (layer_name, source, Jsonb(meta or {})),
                )
                log_id = int(cur.fetchone()[0])
            conn.commit()
        return log_id, t0

    def finish_sync_log(
        self,
        log_id: int,
        t0: float,
        status: str,
        fetched_count: int = 0,
        upserted_count: int = 0,
        error_message: str | None = None,
        meta: dict[str, Any] | None = None,
    ) -> None:
        duration_ms = int((time.perf_counter() - t0) * 1000)
        with self.connect() as conn:
            with conn.cursor() as cur:
                cur.execute(
                    """
                    UPDATE gis_sync_logs
                    SET status = %s,
                        fetched_count = %s,
                        upserted_count = %s,
                        duration_ms = %s,
                        error_message = %s,
                        meta = COALESCE(%s, meta),
                        finished_at = NOW(),
                        updated_at = NOW()
                    WHERE id = %s
                    """,
                    (
                        status,
                        fetched_count,
                        upserted_count,
                        duration_ms,
                        error_message,
                        Jsonb(meta) if meta is not None else None,
                        log_id,
                    ),
                )
            conn.commit()

    def upsert_planning_zones(self, rows: Sequence[dict[str, Any]]) -> int:
        if not rows:
            return 0
        sql = """
            INSERT INTO gis_planning_zones (
                source, external_id, geom_hash, ma_quy_hoach, ten_khu_vuc,
                loai_quy_hoach, chi_gioi_xay_dung, don_vi_hanh_chinh,
                nam_phe_duyet, properties, geom, created_at, updated_at
            )
            VALUES (
                %(source)s, %(external_id)s, %(geom_hash)s, %(ma_quy_hoach)s, %(ten_khu_vuc)s,
                %(loai_quy_hoach)s, %(chi_gioi_xay_dung)s, %(don_vi_hanh_chinh)s,
                %(nam_phe_duyet)s, %(properties)s,
                ST_SetSRID(ST_GeomFromText(%(wkt)s), 4326), NOW(), NOW()
            )
            ON CONFLICT (source, external_id) DO UPDATE SET
                geom_hash = EXCLUDED.geom_hash,
                ma_quy_hoach = EXCLUDED.ma_quy_hoach,
                ten_khu_vuc = EXCLUDED.ten_khu_vuc,
                loai_quy_hoach = EXCLUDED.loai_quy_hoach,
                chi_gioi_xay_dung = EXCLUDED.chi_gioi_xay_dung,
                don_vi_hanh_chinh = EXCLUDED.don_vi_hanh_chinh,
                nam_phe_duyet = EXCLUDED.nam_phe_duyet,
                properties = EXCLUDED.properties,
                geom = EXCLUDED.geom,
                updated_at = NOW()
            WHERE gis_planning_zones.geom_hash IS DISTINCT FROM EXCLUDED.geom_hash
               OR gis_planning_zones.properties IS DISTINCT FROM EXCLUDED.properties
        """
        return self._exec_batch(sql, rows)

    def upsert_roads_bridges(self, rows: Sequence[dict[str, Any]]) -> int:
        if not rows:
            return 0
        sql = """
            INSERT INTO gis_roads_bridges (
                source, external_id, geom_hash, feature_type, ten_tuyen_cau,
                cap_duong, chieu_dai_m, be_rong_m, properties, geom, created_at, updated_at
            )
            VALUES (
                %(source)s, %(external_id)s, %(geom_hash)s, %(feature_type)s, %(ten_tuyen_cau)s,
                %(cap_duong)s, %(chieu_dai_m)s, %(be_rong_m)s, %(properties)s,
                ST_SetSRID(ST_GeomFromText(%(wkt)s), 4326), NOW(), NOW()
            )
            ON CONFLICT (source, external_id) DO UPDATE SET
                geom_hash = EXCLUDED.geom_hash,
                feature_type = EXCLUDED.feature_type,
                ten_tuyen_cau = EXCLUDED.ten_tuyen_cau,
                cap_duong = EXCLUDED.cap_duong,
                chieu_dai_m = EXCLUDED.chieu_dai_m,
                be_rong_m = EXCLUDED.be_rong_m,
                properties = EXCLUDED.properties,
                geom = EXCLUDED.geom,
                updated_at = NOW()
            WHERE gis_roads_bridges.geom_hash IS DISTINCT FROM EXCLUDED.geom_hash
               OR gis_roads_bridges.properties IS DISTINCT FROM EXCLUDED.properties
        """
        return self._exec_batch(sql, rows)

    def upsert_bridge_loads(self, rows: Sequence[dict[str, Any]]) -> int:
        if not rows:
            return 0
        sql = """
            INSERT INTO gis_bridge_loads (
                source, external_id, ten_cau, tuyen_duong_song,
                tai_trong_tan, tinh_khong_ngang_m, tinh_khong_cao_m,
                van_ban_cong_bo, ngay_cong_bo, properties, geom, created_at, updated_at
            )
            VALUES (
                %(source)s, %(external_id)s, %(ten_cau)s, %(tuyen_duong_song)s,
                %(tai_trong_tan)s, %(tinh_khong_ngang_m)s, %(tinh_khong_cao_m)s,
                %(van_ban_cong_bo)s, %(ngay_cong_bo)s, %(properties)s,
                CASE WHEN %(wkt)s IS NOT NULL THEN ST_SetSRID(ST_GeomFromText(%(wkt)s), 4326) ELSE NULL END,
                NOW(), NOW()
            )
            ON CONFLICT (source, external_id) DO UPDATE SET
                ten_cau = EXCLUDED.ten_cau,
                tuyen_duong_song = EXCLUDED.tuyen_duong_song,
                tai_trong_tan = EXCLUDED.tai_trong_tan,
                tinh_khong_ngang_m = EXCLUDED.tinh_khong_ngang_m,
                tinh_khong_cao_m = EXCLUDED.tinh_khong_cao_m,
                van_ban_cong_bo = EXCLUDED.van_ban_cong_bo,
                ngay_cong_bo = EXCLUDED.ngay_cong_bo,
                properties = EXCLUDED.properties,
                geom = COALESCE(EXCLUDED.geom, gis_bridge_loads.geom),
                updated_at = NOW()
        """
        return self._exec_batch(sql, rows)

    def spatial_join_bridge_loads(self, radius_m: float = 150.0) -> int:
        """Nối không gian (Spatial Join) bảng tải trọng cầu vào điểm cầu trong gis_roads_bridges."""
        sql = """
            UPDATE gis_bridge_loads bl
            SET bridge_id = matched.id,
                spatial_match_distance_m = matched.dist_m,
                geom = COALESCE(bl.geom, ST_Centroid(matched.geom)),
                updated_at = NOW()
            FROM (
                SELECT DISTINCT ON (bl_sub.id)
                    bl_sub.id AS bl_id,
                    rb.id,
                    rb.geom,
                    CASE
                        WHEN bl_sub.geom IS NOT NULL THEN
                            ST_Distance(bl_sub.geom::geography, rb.geom::geography)
                        ELSE 0
                    END AS dist_m
                FROM gis_bridge_loads bl_sub
                JOIN gis_roads_bridges rb
                  ON rb.feature_type = 'bridge'
                 AND (
                     (bl_sub.geom IS NOT NULL AND ST_DWithin(bl_sub.geom::geography, rb.geom::geography, %s))
                     OR (rb.ten_tuyen_cau IS NOT NULL AND LOWER(rb.ten_tuyen_cau) = LOWER(bl_sub.ten_cau))
                 )
                ORDER BY bl_sub.id, dist_m ASC
            ) matched
            WHERE bl.id = matched.bl_id
        """
        with self.connect() as conn:
            with conn.cursor() as cur:
                cur.execute(sql, (radius_m,))
                updated = cur.rowcount or 0
            conn.commit()
        return updated

    def bulk_upsert_buildings(self, rows: Iterable[dict[str, Any]], batch_size: int = 5000) -> int:
        """Nạp hàng loạt lớp Nhà cửa theo từng batch (TEMP TABLE + COPY -> Upsert) tránh statement_timeout."""
        all_rows = list(rows)
        total = len(all_rows)
        if total == 0:
            return 0

        total_affected = 0
        for start in range(0, total, batch_size):
            chunk = all_rows[start : start + batch_size]
            affected = self._copy_upsert_building_chunk(chunk)
            total_affected += affected
            print(f"[buildings] Đã xử lý {min(start + batch_size, total)}/{total} bản ghi...", flush=True)

        return total_affected

    def _copy_upsert_building_chunk(self, chunk: Sequence[dict[str, Any]], max_retries: int = 5) -> int:
        for attempt in range(1, max_retries + 1):
            try:
                with self.connect() as conn:
                    with conn.cursor() as cur:
                        cur.execute("SET LOCAL statement_timeout = 0")
                        cur.execute(
                            """
                            CREATE TEMP TABLE staging_gis_buildings (
                                source VARCHAR(100),
                                external_id VARCHAR(160),
                                geom_hash VARCHAR(64),
                                confidence DOUBLE PRECISION,
                                area_m2 DOUBLE PRECISION,
                                height_m DOUBLE PRECISION,
                                building_class VARCHAR(80),
                                properties JSONB,
                                wkt TEXT
                            ) ON COMMIT DROP
                            """
                        )
                        with cur.copy(
                            "COPY staging_gis_buildings (source, external_id, geom_hash, confidence, area_m2, height_m, building_class, properties, wkt) FROM STDIN"
                        ) as copy:
                            for r in chunk:
                                copy.write_row(
                                    (
                                        r["source"],
                                        r["external_id"],
                                        r.get("geom_hash"),
                                        r.get("confidence"),
                                        r.get("area_m2"),
                                        r.get("height_m"),
                                        r.get("building_class"),
                                        json.dumps(r.get("properties") or {}, ensure_ascii=False),
                                        r["wkt"],
                                    )
                                )

                        cur.execute(
                            """
                            INSERT INTO gis_buildings (
                                source, external_id, geom_hash, confidence, area_m2,
                                height_m, building_class, properties, geom, created_at, updated_at
                            )
                            SELECT
                                source, external_id, geom_hash, confidence, area_m2,
                                height_m, building_class, properties,
                                ST_Multi(ST_MakeValid(ST_SetSRID(ST_GeomFromText(wkt), 4326))),
                                NOW(), NOW()
                            FROM staging_gis_buildings
                            ON CONFLICT (source, external_id) DO UPDATE SET
                                geom_hash = EXCLUDED.geom_hash,
                                confidence = EXCLUDED.confidence,
                                area_m2 = EXCLUDED.area_m2,
                                height_m = EXCLUDED.height_m,
                                building_class = EXCLUDED.building_class,
                                properties = EXCLUDED.properties,
                                geom = EXCLUDED.geom,
                                updated_at = NOW()
                            WHERE gis_buildings.geom_hash IS DISTINCT FROM EXCLUDED.geom_hash
                               OR gis_buildings.confidence IS DISTINCT FROM EXCLUDED.confidence
                            """
                        )
                        affected = cur.rowcount or 0
                    conn.commit()
                return affected
            except psycopg.OperationalError as exc:
                if attempt == max_retries:
                    raise
                wait_s = 3 * (2 ** (attempt - 1))
                print(f"[buildings] Lỗi kết nối (lần {attempt}/{max_retries}): {exc}. Thử lại sau {wait_s}s...", flush=True)
                time.sleep(wait_s)
        return 0

    def upsert_retail_pois(self, rows: Sequence[dict[str, Any]]) -> int:
        if not rows:
            return 0
        sql = """
            INSERT INTO gis_retail_pois (
                source, external_id, geom_hash, ten_cua_hang, loai_hinh,
                ma_so_thue, dia_chi_day_du, ap_khom, xa_phuong, huyen_thi,
                dien_thoai, properties, geom, created_at, updated_at
            )
            VALUES (
                %(source)s, %(external_id)s, %(geom_hash)s, %(ten_cua_hang)s, %(loai_hinh)s,
                %(ma_so_thue)s, %(dia_chi_day_du)s, %(ap_khom)s, %(xa_phuong)s, %(huyen_thi)s,
                %(dien_thoai)s, %(properties)s,
                ST_SetSRID(ST_GeomFromText(%(wkt)s), 4326), NOW(), NOW()
            )
            ON CONFLICT (source, external_id) DO UPDATE SET
                geom_hash = EXCLUDED.geom_hash,
                ten_cua_hang = EXCLUDED.ten_cua_hang,
                loai_hinh = EXCLUDED.loai_hinh,
                ma_so_thue = EXCLUDED.ma_so_thue,
                dia_chi_day_du = EXCLUDED.dia_chi_day_du,
                ap_khom = EXCLUDED.ap_khom,
                xa_phuong = EXCLUDED.xa_phuong,
                huyen_thi = EXCLUDED.huyen_thi,
                dien_thoai = EXCLUDED.dien_thoai,
                properties = EXCLUDED.properties,
                geom = EXCLUDED.geom,
                updated_at = NOW()
            WHERE gis_retail_pois.geom_hash IS DISTINCT FROM EXCLUDED.geom_hash
               OR gis_retail_pois.properties IS DISTINCT FROM EXCLUDED.properties
        """
        return self._exec_batch(sql, rows)

    def _exec_batch(self, sql: str, rows: Sequence[dict[str, Any]]) -> int:
        prepared = []
        for r in rows:
            item = dict(r)
            if "properties" in item and not isinstance(item["properties"], Jsonb):
                item["properties"] = Jsonb(item["properties"] or {})
            prepared.append(item)

        with self.connect() as conn:
            with conn.cursor() as cur:
                cur.executemany(sql, prepared)
                affected = len(prepared)
            conn.commit()
        return affected
