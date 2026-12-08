import TileLayer from 'ol/layer/Tile';
import XYZ from 'ol/source/XYZ';
import { createXYZ } from 'ol/tilegrid';
import { fromLonLat, toLonLat } from 'ol/proj';
import { getVectorContext } from 'ol/render';
import { Fill, Style } from 'ol/style';
import api from '@/plugins/axios';

const CLIP_MASK_STYLE = new Style({
    fill: new Fill({ color: '#000000' }),
});

const CLASSIFICATION_LABELS = {
    unclassified: 'Chưa phân loại',
    conventional: 'Dừa thông thường',
    organic_planned: 'Quy hoạch hữu cơ',
    organic_converting: 'Đang chuyển đổi hữu cơ',
    organic_certified: 'Đạt chứng nhận hữu cơ',
};

export const VUNG_DUA_DATA_LAYERS = [
    { key: 'vung-dua-layer', label: 'Lớp vùng dừa', visible: false },
];

export const VUNG_DUA_LEGEND_ITEMS = [
    { key: 'vung-dua-common', label: 'Dừa thông thường / Chưa phân loại', type: 'polygon', color: '#052e16', fillColor: 'rgba(21, 128, 61, 0.88)' },
    { key: 'vung-dua-planned', label: 'Dừa quy hoạch hữu cơ', type: 'polygon', color: '#0c4a6e', fillColor: 'rgba(3, 105, 161, 0.88)' },
    { key: 'vung-dua-converting', label: 'Dừa đang chuyển đổi hữu cơ', type: 'polygon', color: '#92400e', fillColor: 'rgba(217, 119, 6, 0.88)' },
    { key: 'vung-dua-certified', label: 'Dừa đạt chứng nhận hữu cơ', type: 'polygon', color: '#022c22', fillColor: 'rgba(6, 78, 59, 0.92)' },
];

export default {
    beforeUnmount() {
        this.cleanupVungDuaListeners();
    },

    methods: {
        initVungDuaLayers() {
            if (!this._olMap) return;

            const tileSize = this.mapConfig?.tileSize || [256, 256];
            const maxZoom = this.mapConfig?.maxZoom || 19;
            const tileGrid256 = createXYZ({ tileSize, maxZoom });

            this._vungDuaSource = new XYZ({
                url: '/api/v1/vung-dua/tiles/all/{z}/{x}/{y}.png',
                tileGrid: tileGrid256,
                crossOrigin: 'anonymous',
            });

            this._vungDuaLayer = new TileLayer({
                className: 'ol-layer-vung-dua',
                source: this._vungDuaSource,
                visible: false,
                opacity: 0.88,
                minZoom: 8,
                zIndex: 11,
            });

            this._onVungDuaPostRender = (event) => {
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
                    if (geom) vectorContext.drawGeometry(geom);
                });
                ctx.restore();
            };

            this._vungDuaLayer.on('postrender', this._onVungDuaPostRender);
            this._olMap.addLayer(this._vungDuaLayer);

            this._onVungDuaMapClick = async (evt) => {
                if (!this._vungDuaLayer || !this._vungDuaLayer.getVisible()) return;
                const lonLat = toLonLat(evt.coordinate);
                if (!lonLat || lonLat.length < 2) return;

                const [lng, lat] = lonLat;
                try {
                    const { data } = await api.get('/vung-dua/identify', {
                        params: { lat: lat.toFixed(6), lng: lng.toFixed(6) },
                    });
                    const item = data?.data;
                    if (!item) return;

                    const classLabel = CLASSIFICATION_LABELS[item.classification] || item.classification;
                    const props = item.source_properties || {};
                    const desc = item.dien_tich_ha ? `Diện tích: ${item.dien_tich_ha} ha` : '';

                    const badgeColorMap = {
                        organic_certified: '#047857',
                        organic_converting: '#D97706',
                        organic_planned: '#0284C7',
                        conventional: '#16A34A',
                        unclassified: '#16A34A',
                    };

                    const highlights = [
                        ...(item.dien_tich_ha ? [{ label: 'Diện tích', value: `${item.dien_tich_ha} ha`, icon: 'mdi-texture-box' }] : []),
                        ...(props.tree_count ? [{ label: 'Số lượng cây', value: `${Number(props.tree_count).toLocaleString()} cây`, icon: 'mdi-palm-tree' }] : []),
                    ];

                    const details = [
                        ...(item.ma_vung ? [{ label: 'Mã vùng', value: item.ma_vung }] : []),
                        { label: 'Phân loại', value: classLabel },
                        ...(props.commune_name ? [{ label: 'Địa bàn', value: props.commune_name }] : []),
                        ...(props.variety ? [{ label: 'Giống dừa', value: props.variety }] : []),
                        ...(props.tree_age_avg ? [{ label: 'Tuổi cây TB', value: `${props.tree_age_avg} năm` }] : []),
                        ...(props.cooperative_name ? [{ label: 'Hợp tác xã', value: props.cooperative_name }] : []),
                        ...(props.enterprise_name ? [{ label: 'Doanh nghiệp', value: props.enterprise_name }] : []),
                        ...(props.msvt_code ? [{ label: 'Mã số vùng trồng', value: props.msvt_code }] : []),
                        ...(item.ghi_chu ? [{ label: 'Ghi chú', value: item.ghi_chu }] : []),
                    ];

                    const rawImages = Array.isArray(item.hinh_anh) ? item.hinh_anh : [];
                    this.popupData = {
                        id: item.id,
                        title: item.ten_vung || 'Vùng dừa',
                        subtitle: classLabel,
                        badgeColor: badgeColorMap[item.classification] || '#16A34A',
                        description: desc,
                        coordText: `${lat.toFixed(5)}, ${lng.toFixed(5)}`,
                        image: rawImages[0]?.url || '',
                        images: rawImages,
                        highlights,
                        details,
                        editUrl: `/vung-dua/edit/${item.id}`,
                    };

                    if (this._popupOverlay) {
                        this._popupOverlay.setPosition(evt.coordinate);
                    }
                } catch (error) {
                    console.error('Lỗi tra cứu vùng dừa:', error);
                }
            };

            this._olMap.on('singleclick', this._onVungDuaMapClick);
        },

        cleanupVungDuaListeners() {
            if (this._vungDuaLayer && this._onVungDuaPostRender) {
                this._vungDuaLayer.un('postrender', this._onVungDuaPostRender);
                this._onVungDuaPostRender = null;
            }
            if (this._olMap && this._onVungDuaMapClick) {
                this._olMap.un('singleclick', this._onVungDuaMapClick);
                this._onVungDuaMapClick = null;
            }
        },

        async loadVungDuaExtent() {
            if (this._vungDuaExtentLoaded) return;
            try {
                const { data } = await api.get('/vung-dua/extent');
                const bbox = data?.data;
                if (Array.isArray(bbox) && bbox.length === 4) {
                    const sw = fromLonLat([Number(bbox[0]), Number(bbox[1])]);
                    const ne = fromLonLat([Number(bbox[2]), Number(bbox[3])]);
                    this._vungDuaExtent = [sw[0], sw[1], ne[0], ne[1]];
                }
                this._vungDuaExtentLoaded = true;
                if (this._vungDuaLayer?.getVisible() && typeof this.focusCenterData === 'function') {
                    this.focusCenterData();
                }
            } catch (error) {
                console.error('Lỗi tải extent vùng dừa:', error);
            }
        },

        toggleVungDuaLayer(key, visible) {
            if (key === 'vung-dua-layer' && this._vungDuaLayer) {
                this._vungDuaLayer.setVisible(visible);
                if (visible) {
                    if (this._vungDuaExtentLoaded) {
                        this.focusCenterData?.();
                    } else {
                        this.loadVungDuaExtent();
                    }
                }
                return true;
            }

            return false;
        },
    },
};
