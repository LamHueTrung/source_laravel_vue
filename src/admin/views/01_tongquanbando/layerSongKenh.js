import TileLayer from 'ol/layer/Tile';
import XYZ from 'ol/source/XYZ';
import { createXYZ } from 'ol/tilegrid';
import { toLonLat } from 'ol/proj';
import { getVectorContext } from 'ol/render';
import { Fill, Style } from 'ol/style';
import api from '@/plugins/axios';

const CLIP_MASK_STYLE = new Style({
    fill: new Fill({ color: '#000000' }),
});

const LOAI_LABELS = {
    song: 'Sông',
    kenh: 'Kênh',
    rach: 'Rạch',
    muong: 'Mương',
    ho_ao: 'Hồ / Ao',
    khac: 'Thủy hệ',
};

export const SONG_KENH_DATA_LAYERS = [
    { key: 'song-kenh-layer', label: 'Lớp sông, kênh rạch', visible: false },
];

export const SONG_KENH_LEGEND_ITEMS = [
    { key: 'song-kenh', label: 'Sông, kênh rạch (Tile PNG)', type: 'polygon', color: '#0369A1', fillColor: 'rgba(2, 132, 199, 0.35)' },
];

export default {
    beforeUnmount() {
        this.cleanupSongKenhClipListeners();
        this.cleanupSongKenhClickListener();
    },

    methods: {
        initSongKenhLayers() {
            if (!this._olMap) return;

            const tileSize = this.mapConfig?.tileSize || [256, 256];
            const maxZoom = this.mapConfig?.maxZoom || 19;
            const tileGrid256 = createXYZ({ tileSize, maxZoom });

            this._songKenhSource = new XYZ({
                url: '/api/v1/song-kenh-rach/tiles/all/{z}/{x}/{y}.png',
                tileGrid: tileGrid256,
                crossOrigin: 'anonymous',
            });

            this._songKenhLayer = new TileLayer({
                className: 'ol-layer-song-kenh',
                source: this._songKenhSource,
                visible: false,
                opacity: 0.8,
                minZoom: 8,
                zIndex: 12,
            });

            this.attachProvinceClipToLayer(this._songKenhLayer);
            this._olMap.addLayer(this._songKenhLayer);
            this.attachSongKenhClickListener();
        },

        attachSongKenhClickListener() {
            if (!this._olMap) return;

            this._onSongKenhMapClick = async (evt) => {
                if (!this._songKenhLayer || !this._songKenhLayer.getVisible()) return;

                const lonLat = toLonLat(evt.coordinate);
                if (!lonLat || lonLat.length < 2) return;

                const [lng, lat] = lonLat;
                const zoom = Math.round(this._olMap.getView()?.getZoom() || 11);

                try {
                    const { data } = await api.get('/song-kenh-rach/identify', {
                        params: {
                            lat: lat.toFixed(6),
                            lng: lng.toFixed(6),
                            zoom,
                        },
                    });

                    const item = data?.data;
                    if (!item) return;

                    const loaiText = LOAI_LABELS[item.loai_thuy_he] || 'Sông, kênh rạch';
                    const descParts = [];
                    if (item.chieu_dai_m) descParts.push(`Dài: ${item.chieu_dai_m} m`);
                    if (item.be_rong_m) descParts.push(`Rộng: ${item.be_rong_m} m`);

                    const details = [
                        { label: 'Loại thủy hệ', value: loaiText },
                        ...(item.chieu_dai_m ? [{ label: 'Chiều dài', value: `${item.chieu_dai_m} m` }] : []),
                        ...(item.be_rong_m ? [{ label: 'Bề rộng', value: `${item.be_rong_m} m` }] : []),
                    ];

                    this.popupData = {
                        id: item.id,
                        title: item.ten_tuyen || 'Sông, kênh rạch',
                        subtitle: loaiText,
                        description: descParts.join(' • ') || '',
                        coordText: `${lat.toFixed(5)}, ${lng.toFixed(5)}`,
                        details,
                        editUrl: `/song-kenh-rach/edit/${item.id}`,
                    };

                    if (this._popupOverlay) {
                        this._popupOverlay.setPosition(evt.coordinate);
                    }
                } catch (error) {
                    console.error('Lỗi tra cứu tên sông/kênh rạch:', error);
                }
            };

            this._olMap.on('singleclick', this._onSongKenhMapClick);
        },

        cleanupSongKenhClickListener() {
            if (this._olMap && this._onSongKenhMapClick) {
                this._olMap.un('singleclick', this._onSongKenhMapClick);
                this._onSongKenhMapClick = null;
            }
        },

        /**
         * Cắt vùng hiển thị (clip) của tile layer chỉ nằm gọn bên trong ranh giới tỉnh Vĩnh Long
         * bằng globalCompositeOperation = 'destination-in' trên canvas riêng của layer.
         */
        attachProvinceClipToLayer(layer) {
            if (!layer) return;

            const onPostRender = (event) => {
                const ctx = event.context;
                if (!ctx) return;

                // Nếu đang lọc theo 1 xã -> chỉ hiển thị trong ranh giới xã đó; ngược lại -> ranh giới tỉnh
                const clipFeatures = this._activeWardFeature
                    ? [this._activeWardFeature]
                    : (this._provinceBoundarySource ? this._provinceBoundarySource.getFeatures() : []);
                if (!clipFeatures || clipFeatures.length === 0) return;

                ctx.save();
                ctx.globalCompositeOperation = 'destination-in';
                const vectorContext = getVectorContext(event);
                vectorContext.setStyle(CLIP_MASK_STYLE);
                clipFeatures.forEach((feature) => {
                    const geom = feature.getGeometry();
                    if (geom) {
                        vectorContext.drawGeometry(geom);
                    }
                });
                ctx.restore();
            };

            layer.on('postrender', onPostRender);

            if (!this._songKenhClipListeners) {
                this._songKenhClipListeners = [];
            }
            this._songKenhClipListeners.push({ layer, onPostRender });
        },

        cleanupSongKenhClipListeners() {
            if (!Array.isArray(this._songKenhClipListeners)) return;
            this._songKenhClipListeners.forEach(({ layer, onPostRender }) => {
                layer.un('postrender', onPostRender);
            });
            this._songKenhClipListeners = [];
        },

        toggleSongKenhLayer(key, visible) {
            if (key === 'song-kenh-layer' && this._songKenhLayer) {
                this._songKenhLayer.setVisible(visible);
                return true;
            }

            return false;
        },
    },
};
