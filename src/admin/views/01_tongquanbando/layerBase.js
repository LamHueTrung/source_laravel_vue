import mapBaseMixin from '@/components/common/map/mapBaseMixin';
import layerSongKenhMixin, { SONG_KENH_DATA_LAYERS, SONG_KENH_LEGEND_ITEMS } from './layerSongKenh';
import layerVungDuaMixin, { VUNG_DUA_DATA_LAYERS, VUNG_DUA_LEGEND_ITEMS } from './layerVungDua';
import layerDiaDiemMixin, { DIA_DIEM_DATA_LAYERS, DIA_DIEM_LEGEND_ITEMS } from './layerDiaDiem';

export default {
    mixins: [mapBaseMixin, layerSongKenhMixin, layerVungDuaMixin, layerDiaDiemMixin],

    data() {
        return {
            menuLeftOpen: true,
            detailVisible: false,
            detailTitle: 'Danh sách đối tượng bản đồ',
            detailObject: null,
            searchKeyword: '',
            dataLayers: [
                { key: 'province-boundary', label: 'Ranh giới tỉnh', visible: true },
                { key: 'ward-boundary', label: 'Ranh giới phường/xã', visible: true },
                ...SONG_KENH_DATA_LAYERS.map((item) => ({ ...item })),
                ...VUNG_DUA_DATA_LAYERS.map((item) => ({ ...item })),
                ...DIA_DIEM_DATA_LAYERS.map((item) => ({ ...item })),
                { key: 'interactive-objects', label: 'Đối tượng tổng quan', visible: true },
            ],
            legendItems: [
                { key: 'province', label: 'Ranh giới tỉnh Vĩnh Long', type: 'polygon', color: '#DC2626', fillColor: 'transparent' },
                { key: 'ward', label: 'Ranh giới phường / xã', type: 'polygon', color: '#EF4444', fillColor: 'transparent' },
                ...SONG_KENH_LEGEND_ITEMS.map((item) => ({ ...item })),
                ...VUNG_DUA_LEGEND_ITEMS.map((item) => ({ ...item })),
                ...DIA_DIEM_LEGEND_ITEMS.map((item) => ({ ...item })),
                { key: 'point', label: 'Điểm tọa độ (Marker)', type: 'point', color: '#DC2626' },
                { key: 'line', label: 'Tuyến đường / Kênh (Polyline)', type: 'line', color: '#2563EB' },
                { key: 'polygon', label: 'Vùng chuyên đề (Polygon)', type: 'polygon', color: '#7C3AED', fillColor: 'rgba(124, 58, 237, 0.18)' },
            ],
            // Danh sách đối tượng bản đồ (sẽ nạp từ API thực tế)
            overviewObjects: [],
        };
    },

    computed: {
        filteredDetailItems() {
            const kw = this.searchKeyword.trim().toLowerCase();
            if (!kw) return this.overviewObjects;
            return this.overviewObjects.filter(
                (item) =>
                    (item.title || '').toLowerCase().includes(kw) ||
                    (item.description || '').toLowerCase().includes(kw)
            );
        },
    },

    watch: {
        selectedAdminCode() {
            this.$nextTick(() => {
                if (this._olMap) {
                    this._olMap.render();
                }
            });
        },
    },

    mounted() {
        this.initOverviewMap();
    },

    methods: {
        initOverviewMap() {
            this.initBaseMap({
                province: 'Vĩnh Long',
                defaultCenter: [105.9722, 10.2537],
                defaultZoom: 10.5,
                tileSize: [256, 256],
                showAdminFilter: true,
            });

            this.initSongKenhLayers();
            this.initVungDuaLayers();
            this.initDiaDiemLayers();
            this.addInteractiveFeatures(this.overviewObjects);
        },

        handleToggleLayer({ key, visible }) {
            const target = this.dataLayers.find((l) => l.key === key);
            if (target) target.visible = visible;

            if (key === 'province-boundary' && this._provinceBoundaryLayer) {
                this._provinceBoundaryLayer.setVisible(visible);
            } else if (key === 'ward-boundary' && this._wardBoundaryLayer) {
                this._wardBoundaryLayer.setVisible(visible);
            } else if (this.toggleSongKenhLayer(key, visible)) {
                return;
            } else if (this.toggleVungDuaLayer(key, visible)) {
                return;
            } else if (this.toggleDiaDiemLayer(key, visible)) {
                return;
            } else if (key === 'interactive-objects' && this._featureLayer) {
                this._featureLayer.setVisible(visible);
            }
        },

        handlePopupViewMore(data) {
            this.detailObject = data || null;
            this.detailTitle = data?.title || 'Thông tin chi tiết';
            this.detailVisible = true;
            if (data && data.id) {
                this.activeFeatureId = data.id;
            }
        },

        handleSelectDetailItem(item) {
            if (!item || !this._featureSource) return;
            const feature = this._featureSource.getFeatures().find((f) => f.get('id') === item.id);
            if (feature) {
                this.activateFeature(feature);
            }
        },
    },
};
