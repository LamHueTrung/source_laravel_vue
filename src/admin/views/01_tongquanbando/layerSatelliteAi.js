import TileLayer from 'ol/layer/Tile';
import XYZ from 'ol/source/XYZ';
import { createXYZ } from 'ol/tilegrid';
import { toLonLat } from 'ol/proj';
import api from '@/plugins/axios';

export const SATELLITE_AI_DATA_LAYERS = [
    { key: 'ai-cong-trinh', label: 'Công trình (AI Vệ tinh)', visible: false },
    { key: 'ai-ao-ho', label: 'Ao, hồ (AI Vệ tinh)', visible: false },
    { key: 'ai-thua-ruong', label: 'Thửa ruộng (AI Vệ tinh)', visible: false },
    { key: 'ai-vuon-cay', label: 'Vườn cây (AI Vệ tinh)', visible: false },
];

export const SATELLITE_AI_LEGEND_ITEMS = [
    { key: 'ai-cong-trinh', label: 'Công trình (AI Vệ tinh)', type: 'polygon', color: '#DC2626', fillColor: 'rgba(248, 113, 113, 0.45)' },
    { key: 'ai-ao-ho', label: 'Ao, hồ (AI Vệ tinh)', type: 'polygon', color: '#0284C7', fillColor: 'rgba(56, 189, 248, 0.45)' },
    { key: 'ai-thua-ruong', label: 'Thửa ruộng (AI Vệ tinh)', type: 'polygon', color: '#CA8A04', fillColor: 'rgba(250, 204, 21, 0.4)' },
    { key: 'ai-vuon-cay', label: 'Vườn cây (AI Vệ tinh)', type: 'polygon', color: '#15803D', fillColor: 'rgba(74, 222, 128, 0.4)' },
];

const AI_LAYERS_META = {
    'ai-cong-trinh': { slug: 'cong_trinh', zIndex: 28, opacity: 0.82 },
    'ai-ao-ho': { slug: 'ao_ho', zIndex: 27, opacity: 0.82 },
    'ai-thua-ruong': { slug: 'thua_ruong', zIndex: 20, opacity: 0.72 },
    'ai-vuon-cay': { slug: 'vuon_cay', zIndex: 21, opacity: 0.72 },
};

export default {
    beforeUnmount() {
        this._cleanupSatelliteAiListeners();
    },

    methods: {
        initSatelliteAiLayers() {
            if (!this._olMap) return;

            const tileSize = this.mapConfig?.tileSize || [256, 256];
            const maxZoom = this.mapConfig?.maxZoom || 19;
            const tileGrid256 = createXYZ({ tileSize, maxZoom });

            this._aiLayers = {};
            this._aiSources = {};

            Object.entries(AI_LAYERS_META).forEach(([key, meta]) => {
                const source = new XYZ({
                    url: `/api/v1/satellite-ai/tiles/${meta.slug}/{z}/{x}/{y}.png`,
                    tileGrid: tileGrid256,
                    crossOrigin: 'anonymous',
                });

                const layer = new TileLayer({
                    className: `ol-layer-ai-${meta.slug}`,
                    source,
                    visible: false,
                    opacity: meta.opacity,
                    zIndex: meta.zIndex,
                });
                layer.set('aiLayerKey', key);
                layer.set('aiLayerSlug', meta.slug);

                if (typeof this.attachProvinceClipToLayer === 'function') {
                    this.attachProvinceClipToLayer(layer);
                }

                this._olMap.addLayer(layer);
                this._aiLayers[key] = layer;
                this._aiSources[key] = source;
            });

            this._attachSatelliteAiClickListener();
        },

        toggleSatelliteAiLayer(key, visible) {
            if (!this._aiLayers || !this._aiLayers[key]) {
                return false;
            }
            this._aiLayers[key].setVisible(visible);
            return true;
        },

        _attachSatelliteAiClickListener() {
            if (!this._olMap) return;

            this._onSatelliteAiClick = async (evt) => {
                if (!this._aiLayers) return;

                const activeSlugs = Object.values(this._aiLayers)
                    .filter((layer) => layer && layer.getVisible())
                    .map((layer) => layer.get('aiLayerSlug'))
                    .filter(Boolean);

                if (activeSlugs.length === 0) return;

                const lonLat = toLonLat(evt.coordinate);
                if (!lonLat || lonLat.length < 2) return;

                const [lng, lat] = lonLat;
                const zoom = Math.round(this._olMap.getView()?.getZoom() || 14);

                try {
                    const { data } = await api.get('/satellite-ai/identify', {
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
                        title: item.title || 'Đối tượng AI Vệ tinh',
                        subtitle: item.subtitle || '',
                        description: item.description || '',
                        coordText: `${lat.toFixed(5)}, ${lng.toFixed(5)}`,
                        details: Array.isArray(item.details) ? item.details : [],
                    };

                    if (this._popupOverlay) {
                        this._popupOverlay.setPosition(evt.coordinate);
                    }
                } catch (err) {
                    console.warn('[SatelliteAI] Lỗi tra cứu đối tượng:', err?.message || err);
                }
            };

            this._olMap.on('singleclick', this._onSatelliteAiClick);
        },

        _cleanupSatelliteAiListeners() {
            if (this._olMap && this._onSatelliteAiClick) {
                this._olMap.un('singleclick', this._onSatelliteAiClick);
                this._onSatelliteAiClick = null;
            }
        },
    },
};
