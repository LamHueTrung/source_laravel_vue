-- ============================================================================
-- Vĩnh Long GIS Schema (PostgreSQL + PostGIS, EPSG:4326)
-- Chạy trực tiếp trên Supabase SQL Editor
-- ============================================================================

CREATE EXTENSION IF NOT EXISTS postgis;

-- 0. Nhật ký đồng bộ ETL
CREATE TABLE IF NOT EXISTS gis_sync_logs (
    id BIGSERIAL PRIMARY KEY,
    layer_name VARCHAR(64) NOT NULL,
    source VARCHAR(100) NOT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'running',
    fetched_count INTEGER NOT NULL DEFAULT 0,
    upserted_count INTEGER NOT NULL DEFAULT 0,
    duration_ms INTEGER NULL,
    error_message TEXT NULL,
    meta JSONB NULL,
    started_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW(),
    finished_at TIMESTAMP WITH TIME ZONE NULL,
    created_at TIMESTAMP WITH TIME ZONE NULL,
    updated_at TIMESTAMP WITH TIME ZONE NULL
);
CREATE INDEX IF NOT EXISTS gis_sync_logs_layer_idx ON gis_sync_logs (layer_name);
CREATE INDEX IF NOT EXISTS gis_sync_logs_status_idx ON gis_sync_logs (status);

-- 1. Quy hoạch & Chỉ giới (Polygon, Polyline -> EPSG:4326)
CREATE TABLE IF NOT EXISTS gis_planning_zones (
    id BIGSERIAL PRIMARY KEY,
    source VARCHAR(100) NOT NULL,
    external_id VARCHAR(160) NOT NULL,
    geom_hash VARCHAR(64) NULL,
    ma_quy_hoach VARCHAR(100) NULL,
    ten_khu_vuc VARCHAR(255) NULL,
    loai_quy_hoach VARCHAR(120) NULL,
    chi_gioi_xay_dung VARCHAR(255) NULL,
    don_vi_hanh_chinh VARCHAR(150) NULL,
    nam_phe_duyet SMALLINT NULL,
    properties JSONB NULL,
    geom geometry(Geometry, 4326) NULL,
    created_at TIMESTAMP WITH TIME ZONE NULL,
    updated_at TIMESTAMP WITH TIME ZONE NULL,
    CONSTRAINT gis_planning_zones_source_ext_unique UNIQUE (source, external_id)
);
CREATE INDEX IF NOT EXISTS gis_planning_zones_geom_gix ON gis_planning_zones USING GIST (geom);

-- 2. Đường lộ & Cầu mới (Polyline, Point -> EPSG:4326)
CREATE TABLE IF NOT EXISTS gis_roads_bridges (
    id BIGSERIAL PRIMARY KEY,
    source VARCHAR(100) NOT NULL,
    external_id VARCHAR(160) NOT NULL,
    geom_hash VARCHAR(64) NULL,
    feature_type VARCHAR(32) NOT NULL DEFAULT 'road',
    ten_tuyen_cau VARCHAR(255) NULL,
    cap_duong VARCHAR(80) NULL,
    chieu_dai_m NUMERIC(12, 2) NULL,
    be_rong_m NUMERIC(10, 2) NULL,
    properties JSONB NULL,
    geom geometry(Geometry, 4326) NULL,
    created_at TIMESTAMP WITH TIME ZONE NULL,
    updated_at TIMESTAMP WITH TIME ZONE NULL,
    CONSTRAINT gis_roads_bridges_source_ext_unique UNIQUE (source, external_id)
);
CREATE INDEX IF NOT EXISTS gis_roads_bridges_geom_gix ON gis_roads_bridges USING GIST (geom);
CREATE INDEX IF NOT EXISTS gis_roads_bridges_type_idx ON gis_roads_bridges (feature_type);

-- 3. Tải trọng & Tĩnh không cầu (Spatial Join -> gis_roads_bridges)
CREATE TABLE IF NOT EXISTS gis_bridge_loads (
    id BIGSERIAL PRIMARY KEY,
    source VARCHAR(100) NOT NULL,
    external_id VARCHAR(160) NOT NULL,
    bridge_id BIGINT NULL REFERENCES gis_roads_bridges(id) ON DELETE SET NULL,
    ten_cau VARCHAR(255) NOT NULL,
    tuyen_duong_song VARCHAR(255) NULL,
    tai_trong_tan NUMERIC(8, 2) NULL,
    tinh_khong_ngang_m NUMERIC(8, 2) NULL,
    tinh_khong_cao_m NUMERIC(8, 2) NULL,
    van_ban_cong_bo VARCHAR(255) NULL,
    ngay_cong_bo DATE NULL,
    spatial_match_distance_m NUMERIC(10, 2) NULL,
    properties JSONB NULL,
    geom geometry(Point, 4326) NULL,
    created_at TIMESTAMP WITH TIME ZONE NULL,
    updated_at TIMESTAMP WITH TIME ZONE NULL,
    CONSTRAINT gis_bridge_loads_source_ext_unique UNIQUE (source, external_id)
);
CREATE INDEX IF NOT EXISTS gis_bridge_loads_geom_gix ON gis_bridge_loads USING GIST (geom);
CREATE INDEX IF NOT EXISTS gis_bridge_loads_bridge_idx ON gis_bridge_loads (bridge_id);

-- 4. Nhà cửa hiện trạng (Google Open Buildings v3 + Overture Maps)
CREATE TABLE IF NOT EXISTS gis_buildings (
    id BIGSERIAL PRIMARY KEY,
    source VARCHAR(100) NOT NULL,
    external_id VARCHAR(160) NOT NULL,
    geom_hash VARCHAR(64) NULL,
    confidence DOUBLE PRECISION NULL,
    area_m2 DOUBLE PRECISION NULL,
    height_m DOUBLE PRECISION NULL,
    building_class VARCHAR(80) NULL,
    properties JSONB NULL,
    geom geometry(MultiPolygon, 4326) NULL,
    created_at TIMESTAMP WITH TIME ZONE NULL,
    updated_at TIMESTAMP WITH TIME ZONE NULL,
    CONSTRAINT gis_buildings_source_ext_unique UNIQUE (source, external_id)
);
CREATE INDEX IF NOT EXISTS gis_buildings_geom_gix ON gis_buildings USING GIST (geom);

-- 5. Tạp hóa & Điểm bán lẻ (Goong Places API + Thuế khoán)
CREATE TABLE IF NOT EXISTS gis_retail_pois (
    id BIGSERIAL PRIMARY KEY,
    source VARCHAR(100) NOT NULL,
    external_id VARCHAR(160) NOT NULL,
    geom_hash VARCHAR(64) NULL,
    ten_cua_hang VARCHAR(255) NOT NULL,
    loai_hinh VARCHAR(80) NOT NULL DEFAULT 'tap_hoa',
    ma_so_thue VARCHAR(40) NULL,
    dia_chi_day_du VARCHAR(500) NULL,
    ap_khom VARCHAR(150) NULL,
    xa_phuong VARCHAR(150) NULL,
    huyen_thi VARCHAR(150) NULL,
    dien_thoai VARCHAR(40) NULL,
    properties JSONB NULL,
    geom geometry(Point, 4326) NULL,
    created_at TIMESTAMP WITH TIME ZONE NULL,
    updated_at TIMESTAMP WITH TIME ZONE NULL,
    CONSTRAINT gis_retail_pois_source_ext_unique UNIQUE (source, external_id)
);
CREATE INDEX IF NOT EXISTS gis_retail_pois_geom_gix ON gis_retail_pois USING GIST (geom);
CREATE INDEX IF NOT EXISTS gis_retail_pois_loai_idx ON gis_retail_pois (loai_hinh);
