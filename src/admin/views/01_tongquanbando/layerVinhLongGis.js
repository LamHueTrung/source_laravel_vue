import TileLayer from 'ol/layer/Tile';
import XYZ from 'ol/source/XYZ';
import { createXYZ } from 'ol/tilegrid';
import { toLonLat } from 'ol/proj';
import api from '@/plugins/axios';

export const VINH_LONG_GIS_DATA_LAYERS = [
    { key: 'vl-quyhoach-vn', label: 'Quy hoạch chung (QuyHoachVN)', visible: false },
    { key: 'vl-himawari', label: 'Vệ tinh mây Himawari (Thời tiết)', visible: false },
    { key: 'vl-buildings', label: 'Nhà cửa hiện trạng', visible: false },
];

export const VINH_LONG_GIS_LEGEND_ITEMS = [
    { key: 'vl-quyhoach-vn', label: 'Quy hoạch chung (QuyHoachVN)', type: 'polygon', color: '#9333EA', fillColor: 'rgba(147, 51, 234, 0.3)' },
    { key: 'vl-himawari', label: 'Vệ tinh mây Himawari', type: 'polygon', color: '#0EA5E9', fillColor: 'rgba(14, 165, 233, 0.25)' },
    { key: 'vl-buildings', label: 'Nhà cửa hiện trạng', type: 'polygon', color: '#EA580C', fillColor: 'rgba(251, 146, 60, 0.45)' },
];

const RASTER_LAYERS_META = {
    'vl-planning': { slug: 'planning', zIndex: 25, opacity: 0.85 },
    'vl-roads-bridges': { slug: 'roads-bridges', zIndex: 26, opacity: 0.9 },
    'vl-buildings': { slug: 'buildings', zIndex: 24, opacity: 0.78 },
    'vl-bridge-loads': { slug: 'bridge-loads', zIndex: 35, opacity: 0.95 },
    'vl-retail-pois': { slug: 'retail-pois', zIndex: 34, opacity: 0.95 },
};

export default {
    beforeUnmount() {
        this._cleanupVinhLongGisListeners();
    },

    methods: {
        initVinhLongGisLayers() {
            if (!this._olMap) return;

            const tileSize = this.mapConfig?.tileSize || [256, 256];
            const maxZoom = this.mapConfig?.maxZoom || 19;
            const tileGrid256 = createXYZ({ tileSize, maxZoom });

            this._vlLayers = {};
            this._vlSources = {};

            // Cả 5 lớp sử dụng Raster Tile PNG 256x256 để hiển thị rõ ở mọi mức zoom
            Object.entries(RASTER_LAYERS_META).forEach(([key, meta]) => {
                const source = new XYZ({
                    url: `/api/v1/gis-vinh-long/tiles/${meta.slug}/{z}/{x}/{y}.png`,
                    tileGrid: tileGrid256,
                    crossOrigin: 'anonymous',
                });

                const layer = new TileLayer({
                    className: `ol-layer-${meta.slug}`,
                    source,
                    visible: false,
                    opacity: meta.opacity,
                    zIndex: meta.zIndex,
                });
                layer.set('gisLayerKey', key);
                layer.set('gisLayerSlug', meta.slug);

                if (typeof this.attachProvinceClipToLayer === 'function') {
                    this.attachProvinceClipToLayer(layer);
                }

                this._olMap.addLayer(layer);
                this._vlLayers[key] = layer;
                this._vlSources[key] = source;
            });

            // Thêm 2 lớp Raster Tile từ quyhoachvietnam.com.vn (Quy hoạch chung & Vệ tinh mây Himawari)
            const qhVnSource = new XYZ({
                url: '/api/v1/gis-vinh-long/quyhoach-vn/{z}/{x}/{y}.png',
                tileGrid: tileGrid256,
                crossOrigin: 'anonymous',
            });
            const qhVnLayer = new TileLayer({
                className: 'ol-layer-quyhoach-vn',
                source: qhVnSource,
                visible: false,
                opacity: 0.78,
                zIndex: 23,
            });
            qhVnLayer.set('gisLayerKey', 'vl-quyhoach-vn');
            this._olMap.addLayer(qhVnLayer);
            this._vlLayers['vl-quyhoach-vn'] = qhVnLayer;
            this._vlSources['vl-quyhoach-vn'] = qhVnSource;

            const himawariSource = new XYZ({
                url: '/api/v1/gis-vinh-long/himawari/{z}/{x}/{y}.jpg',
                tileGrid: createXYZ({ tileSize, maxZoom: 7 }),
                crossOrigin: 'anonymous',
            });
            const himawariLayer = new TileLayer({
                className: 'ol-layer-himawari',
                source: himawariSource,
                visible: false,
                opacity: 0.65,
                zIndex: 22,
            });
            himawariLayer.set('gisLayerKey', 'vl-himawari');
            this._olMap.addLayer(himawariLayer);
            this._vlLayers['vl-himawari'] = himawariLayer;
            this._vlSources['vl-himawari'] = himawariSource;

            this._attachVinhLongGisClickListener();
        },

        toggleVinhLongGisLayer(key, visible) {
            if (!this._vlLayers || !this._vlLayers[key]) {
                return false;
            }

            this._vlLayers[key].setVisible(visible);
            return true;
        },

        _attachVinhLongGisClickListener() {
            if (!this._olMap) return;

            this._onVinhLongGisClick = async (evt) => {
                if (!this._vlLayers) return;

                const activeSlugs = Object.entries(this._vlLayers)
                    .filter(([, layer]) => layer && layer.getVisible())
                    .map(([, layer]) => layer.get('gisLayerSlug'))
                    .filter(Boolean);

                if (activeSlugs.length === 0) return;

                const lonLat = toLonLat(evt.coordinate);
                if (!lonLat || lonLat.length < 2) return;

                const [lng, lat] = lonLat;
                const zoom = Math.round(this._olMap.getView()?.getZoom() || 12);

                try {
                    const { data } = await api.get('/gis-vinh-long/identify', {
                        params: {
                            lat: lat.toFixed(6),
                            lng: lng.toFixed(6),
                            zoom,
                            layers: activeSlugs.join(','),
                        },
                    });

                    const item = data?.data;
                    if (!item) return;

                    this.popupData = {
                        id: item.id,
                        title: item.title || 'Đối tượng GIS',
                        subtitle: item.subtitle || '',
                        description: item.description || '',
                        coordText: `${lat.toFixed(5)}, ${lng.toFixed(5)}`,
                        details: Array.isArray(item.details) ? item.details : [],
                    };

                    if (this._popupOverlay) {
                        this._popupOverlay.setPosition(evt.coordinate);
                    }
                } catch (err) {
                    console.warn('[VinhLongGIS] Không thể tra cứu đối tượng:', err?.message || err);
                }
            };

            this._olMap.on('singleclick', this._onVinhLongGisClick);
        },

        _cleanupVinhLongGisListeners() {
            if (this._olMap && this._onVinhLongGisClick) {
                this._olMap.un('singleclick', this._onVinhLongGisClick);
                this._onVinhLongGisClick = null;
            }
        },
    },
};
