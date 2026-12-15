import VectorTileLayer from 'ol/layer/VectorTile';
import VectorTileSource from 'ol/source/VectorTile';
import VectorLayer from 'ol/layer/Vector';
import VectorSource from 'ol/source/Vector';
import MVT from 'ol/format/MVT';
import GeoJSON from 'ol/format/GeoJSON';
import { transformExtent } from 'ol/proj';
import { Circle as CircleStyle, Fill, Stroke, Style } from 'ol/style';
import axios from 'axios';

export const VINH_LONG_GIS_DATA_LAYERS = [
    { key: 'vl-planning', label: 'Quy hoạch & Chỉ giới', visible: false },
    { key: 'vl-roads-bridges', label: 'Đường lộ & Cầu mới', visible: false },
    { key: 'vl-bridge-loads', label: 'Tải trọng & Tĩnh không cầu', visible: false },
    { key: 'vl-buildings', label: 'Nhà cửa hiện trạng (z ≥ 14)', visible: false },
    { key: 'vl-retail-pois', label: 'Tạp hóa & Điểm bán lẻ', visible: false },
];

export const VINH_LONG_GIS_LEGEND_ITEMS = [
    { key: 'vl-planning', label: 'Quy hoạch & Chỉ giới', type: 'polygon', color: '#D97706', fillColor: 'rgba(245, 158, 11, 0.18)' },
    { key: 'vl-roads-bridges', label: 'Đường lộ & Cầu mới', type: 'line', color: '#0284C7' },
    { key: 'vl-bridge-loads', label: 'Tải trọng & Tĩnh không cầu', type: 'point', color: '#EA580C' },
    { key: 'vl-buildings', label: 'Nhà cửa hiện trạng', type: 'polygon', color: '#475569', fillColor: 'rgba(100, 116, 139, 0.25)' },
    { key: 'vl-retail-pois', label: 'Tạp hóa & Điểm bán lẻ', type: 'point', color: '#16A34A' },
];

// Cache styles để tránh tạo mới trên từng feature
const STYLES = {
    planning: new Style({
        stroke: new Stroke({ color: '#D97706', width: 1.5 }),
        fill: new Fill({ color: 'rgba(245, 158, 11, 0.18)' }),
    }),
    road: new Style({
        stroke: new Stroke({ color: '#0284C7', width: 2 }),
    }),
    bridge: new Style({
        image: new CircleStyle({
            radius: 5,
            fill: new Fill({ color: '#0369A1' }),
            stroke: new Stroke({ color: '#FFFFFF', width: 1.5 }),
        }),
        stroke: new Stroke({ color: '#0369A1', width: 3 }),
    }),
    building: new Style({
        stroke: new Stroke({ color: '#475569', width: 0.75 }),
        fill: new Fill({ color: 'rgba(100, 116, 139, 0.25)' }),
    }),
    bridgeLoad: new Style({
        image: new CircleStyle({
            radius: 6,
            fill: new Fill({ color: '#EA580C' }),
            stroke: new Stroke({ color: '#FFFFFF', width: 1.5 }),
        }),
    }),
    retailPoi: new Style({
        image: new CircleStyle({
            radius: 5,
            fill: new Fill({ color: '#16A34A' }),
            stroke: new Stroke({ color: '#FFFFFF', width: 1.5 }),
        }),
    }),
};

const MVT_LAYERS_META = {
    'vl-planning': { slug: 'planning', zIndex: 25, minZoom: 10 },
    'vl-roads-bridges': { slug: 'roads-bridges', zIndex: 26, minZoom: 10 },
    'vl-buildings': { slug: 'buildings', zIndex: 24, minZoom: 14 },
};

export default {
    beforeUnmount() {
        this._cleanupVinhLongGisListeners();
    },

    methods: {
        initVinhLongGisLayers() {
            if (!this._olMap) return;

            const mvtFormat = new MVT();
            this._vlLayers = {};
            this._vlSources = {};
            this._vlGeoJsonFormat = new GeoJSON();
            this._vlMoveEndTimer = null;

            // 1. Ba lớp Vector Tiles (.pbf) từ PostGIS ST_AsMVT
            Object.entries(MVT_LAYERS_META).forEach(([key, meta]) => {
                const source = new VectorTileSource({
                    format: mvtFormat,
                    url: `/api/v1/gis-vinh-long/tiles/${meta.slug}/{z}/{x}/{y}.pbf`,
                    maxZoom: 20,
                });

                const layer = new VectorTileLayer({
                    source,
                    visible: false,
                    zIndex: meta.zIndex,
                    minZoom: meta.minZoom,
                    declutter: true,
                    style: (feature) => {
                        if (key === 'vl-planning') return STYLES.planning;
                        if (key === 'vl-buildings') return STYLES.building;
                        return feature.get('feature_type') === 'bridge' ? STYLES.bridge : STYLES.road;
                    },
                });
                layer.set('gisLayerKey', key);
                this._olMap.addLayer(layer);
                this._vlLayers[key] = layer;
                this._vlSources[key] = source;
            });

            // 2. Hai lớp GeoJSON theo bbox (Tải trọng cầu & Tạp hóa)
            const bridgeLoadsSource = new VectorSource();
            const bridgeLoadsLayer = new VectorLayer({
                source: bridgeLoadsSource,
                visible: false,
                zIndex: 35,
                style: STYLES.bridgeLoad,
            });
            bridgeLoadsLayer.set('gisLayerKey', 'vl-bridge-loads');
            this._olMap.addLayer(bridgeLoadsLayer);
            this._vlLayers['vl-bridge-loads'] = bridgeLoadsLayer;
            this._vlSources['vl-bridge-loads'] = bridgeLoadsSource;

            const retailSource = new VectorSource();
            const retailLayer = new VectorLayer({
                source: retailSource,
                visible: false,
                zIndex: 34,
                style: STYLES.retailPoi,
            });
            retailLayer.set('gisLayerKey', 'vl-retail-pois');
            this._olMap.addLayer(retailLayer);
            this._vlLayers['vl-retail-pois'] = retailLayer;
            this._vlSources['vl-retail-pois'] = retailSource;

            // Tự động tải lại lớp GeoJSON đang bật khi người dùng kéo/zoom bản đồ
            this._vlOnMoveEnd = () => {
                if (this._vlMoveEndTimer) clearTimeout(this._vlMoveEndTimer);
                this._vlMoveEndTimer = setTimeout(() => {
                    if (this._vlLayers['vl-bridge-loads']?.getVisible()) {
                        this._loadVinhLongGeoJson('vl-bridge-loads', '/api/v1/gis-vinh-long/bridge-loads');
                    }
                    if (this._vlLayers['vl-retail-pois']?.getVisible()) {
                        this._loadVinhLongGeoJson('vl-retail-pois', '/api/v1/gis-vinh-long/retail-pois');
                    }
                }, 350);
            };
            this._olMap.on('moveend', this._vlOnMoveEnd);
        },

        toggleVinhLongGisLayer(key, visible) {
            if (!this._vlLayers || !this._vlLayers[key]) {
                return false;
            }

            this._vlLayers[key].setVisible(visible);

            if (visible && key === 'vl-bridge-loads') {
                this._loadVinhLongGeoJson('vl-bridge-loads', '/api/v1/gis-vinh-long/bridge-loads');
            } else if (visible && key === 'vl-retail-pois') {
                this._loadVinhLongGeoJson('vl-retail-pois', '/api/v1/gis-vinh-long/retail-pois');
            }

            return true;
        },

        async _loadVinhLongGeoJson(key, endpoint) {
            if (!this._olMap || !this._vlSources?.[key]) return;
            const view = this._olMap.getView();
            const size = this._olMap.getSize();
            if (!view || !size) return;

            const extent3857 = view.calculateExtent(size);
            const [minLng, minLat, maxLng, maxLat] = transformExtent(extent3857, 'EPSG:3857', 'EPSG:4326');
            const bbox = `${minLng.toFixed(5)},${minLat.toFixed(5)},${maxLng.toFixed(5)},${maxLat.toFixed(5)}`;

            try {
                const { data } = await axios.get(endpoint, { params: { bbox, limit: 1000 } });
                const features = this._vlGeoJsonFormat.readFeatures(data, {
                    dataProjection: 'EPSG:4326',
                    featureProjection: 'EPSG:3857',
                });
                const source = this._vlSources[key];
                source.clear(true);
                source.addFeatures(features);
            } catch (err) {
                // Giữ im lặng trên UI khi chưa có dữ liệu hoặc mạng lỗi tạm thời
                console.warn(`[VinhLongGIS] Không thể tải ${key}:`, err?.message || err);
            }
        },

        _cleanupVinhLongGisListeners() {
            if (this._vlMoveEndTimer) {
                clearTimeout(this._vlMoveEndTimer);
                this._vlMoveEndTimer = null;
            }
            if (this._olMap && this._vlOnMoveEnd) {
                this._olMap.un('moveend', this._vlOnMoveEnd);
                this._vlOnMoveEnd = null;
            }
        },
    },
};
