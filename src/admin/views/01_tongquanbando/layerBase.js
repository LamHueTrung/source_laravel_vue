import mapBaseMixin from '@/components/common/map/mapBaseMixin';

export default {
    mixins: [mapBaseMixin],

    data() {
        return {
            menuLeftOpen: true,
            detailVisible: false,
            detailTitle: 'Danh sách đối tượng bản đồ',
            searchKeyword: '',
            dataLayers: [
                { key: 'province-boundary', label: 'Ranh giới tỉnh', visible: true },
                { key: 'ward-boundary', label: 'Ranh giới phường/xã', visible: true },
                { key: 'interactive-objects', label: 'Đối tượng tổng quan', visible: true },
            ],
            legendItems: [
                { key: 'province', label: 'Ranh giới tỉnh Vĩnh Long', type: 'polygon', color: '#DC2626', fillColor: 'transparent' },
                { key: 'ward', label: 'Ranh giới phường / xã', type: 'polygon', color: '#EF4444', fillColor: 'transparent' },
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

            this.addInteractiveFeatures(this.overviewObjects);
        },

        handleToggleLayer({ key, visible }) {
            const target = this.dataLayers.find((l) => l.key === key);
            if (target) target.visible = visible;

            if (key === 'province-boundary' && this._provinceBoundaryLayer) {
                this._provinceBoundaryLayer.setVisible(visible);
            } else if (key === 'ward-boundary' && this._wardBoundaryLayer) {
                this._wardBoundaryLayer.setVisible(visible);
            } else if (key === 'interactive-objects' && this._featureLayer) {
                this._featureLayer.setVisible(visible);
            }
        },

        handlePopupViewMore(data) {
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
