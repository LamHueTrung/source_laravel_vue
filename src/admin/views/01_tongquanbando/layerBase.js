import { createEmpty, extend, isEmpty } from 'ol/extent';
import mapBaseMixin from '@/components/common/map/mapBaseMixin';
import layerSongKenhMixin, { SONG_KENH_DATA_LAYERS, SONG_KENH_LEGEND_ITEMS } from './layerSongKenh';
import layerVungDuaMixin, { VUNG_DUA_DATA_LAYERS, VUNG_DUA_LEGEND_ITEMS } from './layerVungDua';
import layerDiaDiemMixin, { DIA_DIEM_DATA_LAYERS, DIA_DIEM_LEGEND_ITEMS } from './layerDiaDiem';
import layerVinhLongGisMixin, { VINH_LONG_GIS_DATA_LAYERS, VINH_LONG_GIS_LEGEND_ITEMS } from './layerVinhLongGis';
import layerSatelliteAiMixin, { SATELLITE_AI_DATA_LAYERS, SATELLITE_AI_LEGEND_ITEMS } from './layerSatelliteAi';

export default {
    mixins: [mapBaseMixin, layerSongKenhMixin, layerVungDuaMixin, layerDiaDiemMixin, layerVinhLongGisMixin, layerSatelliteAiMixin],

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
                ...VINH_LONG_GIS_DATA_LAYERS.map((item) => ({ ...item })),
                ...SATELLITE_AI_DATA_LAYERS.map((item) => ({ ...item })),
            ],
            legendItems: [
                { key: 'province', label: 'Ranh giới tỉnh Vĩnh Long', type: 'polygon', color: '#DC2626', fillColor: 'transparent' },
                { key: 'ward', label: 'Ranh giới phường / xã', type: 'polygon', color: '#EF4444', fillColor: 'transparent' },
                ...SONG_KENH_LEGEND_ITEMS.map((item) => ({ ...item })),
                ...VUNG_DUA_LEGEND_ITEMS.map((item) => ({ ...item })),
                ...DIA_DIEM_LEGEND_ITEMS.map((item) => ({ ...item })),
                ...VINH_LONG_GIS_LEGEND_ITEMS.map((item) => ({ ...item })),
                ...SATELLITE_AI_LEGEND_ITEMS.map((item) => ({ ...item })),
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
                defaultCenter: [106.195, 9.812],
                defaultZoom: 12.5,
                tileSize: [256, 256],
                showAdminFilter: true,
                defaultAdminName: 'Tiểu Cần',
            });

            this.initSongKenhLayers();
            this.initVungDuaLayers();
            this.initDiaDiemLayers();
            this.initVinhLongGisLayers();
            this.initSatelliteAiLayers();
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
                this.focusCenterData();
                return;
            } else if (this.toggleVungDuaLayer(key, visible)) {
                if (!visible || this._vungDuaExtentLoaded) {
                    this.focusCenterData();
                }
                return;
            } else if (this.toggleDiaDiemLayer(key, visible)) {
                if (!visible || this._diaDiemLoaded) {
                    this.focusCenterData();
                }
                return;
            } else if (this.toggleVinhLongGisLayer(key, visible)) {
                return;
            } else if (this.toggleSatelliteAiLayer(key, visible)) {
                return;
            } else if (key === 'interactive-objects' && this._featureLayer) {
                this._featureLayer.setVisible(visible);
                this.focusCenterData();
            }
        },

        resetZoomCenter() {
            this.focusCenterData();
        },

        /**
         * Focus vào tâm dữ liệu của tất cả lớp dữ liệu đang bật (trừ lớp ranh giới).
         * - Nếu đang lọc theo ranh giới (selectedAdminCode) -> focus vào ranh giới được lọc.
         * - Nếu không có lớp dữ liệu nào đang bật -> fallback về lớp ranh giới đang bật.
         */
        focusCenterData({ preferBoundary = false } = {}) {
            if (!this._olMap) return;
            const view = this._olMap.getView();
            if (!view) return;

            const fitOptions = {
                padding: [48, 48, 48, 48],
                duration: 450,
                maxZoom: 16,
            };

            const getBoundaryExtent = () => {
                if (this._activeWardFeature && this._activeWardFeature.getGeometry()) {
                    return this._activeWardFeature.getGeometry().getExtent();
                }
                const ext = createEmpty();
                if (this._wardBoundaryLayer?.getVisible() && this._wardBoundarySource?.getFeatures().length) {
                    extend(ext, this._wardBoundarySource.getExtent());
                }
                if (this._provinceBoundaryLayer?.getVisible() && this._provinceBoundarySource?.getFeatures().length) {
                    extend(ext, this._provinceBoundarySource.getExtent());
                }
                return ext;
            };

            // 1. Chỉ focus ranh giới khi đang lọc theo ranh giới
            if (preferBoundary || this.selectedAdminCode) {
                const boundaryExt = getBoundaryExtent();
                if (!isEmpty(boundaryExt)) {
                    view.fit(boundaryExt, fitOptions);
                    return;
                }
            }

            // 2. Gom extent của tất cả lớp dữ liệu đang bật (trừ lớp ranh giới)
            const dataExtent = createEmpty();
            let hasVisibleTileDataLayer = false;

            if (this._diaDiemLayer?.getVisible() && this._diaDiemSource?.getFeatures().length) {
                extend(dataExtent, this._diaDiemSource.getExtent());
            }
            if (this._featureLayer?.getVisible() && this._featureSource?.getFeatures().length) {
                extend(dataExtent, this._featureSource.getExtent());
            }
            if (this._vungDuaLayer?.getVisible() && Array.isArray(this._vungDuaExtent)) {
                extend(dataExtent, this._vungDuaExtent);
            }
            if (this._songKenhLayer?.getVisible()) {
                hasVisibleTileDataLayer = true;
            }

            if (!isEmpty(dataExtent)) {
                view.fit(dataExtent, fitOptions);
                return;
            }

            // 3. Nếu lớp tile dữ liệu (Vùng dừa / Sông kênh) đang bật hoặc không có lớp dữ liệu nào -> fallback ranh giới
            if (hasVisibleTileDataLayer || true) {
                const fallbackExt = getBoundaryExtent();
                if (!isEmpty(fallbackExt)) {
                    view.fit(fallbackExt, fitOptions);
                    return;
                }
            }

            // Fallback cuối: về tọa độ mặc định của bản đồ
            if (typeof mapBaseMixin.methods?.resetZoomCenter === 'function') {
                mapBaseMixin.methods.resetZoomCenter.call(this);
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
