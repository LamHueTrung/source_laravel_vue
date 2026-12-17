import Map from 'ol/Map';
import View from 'ol/View';
import Overlay from 'ol/Overlay';
import Feature from 'ol/Feature';
import Point from 'ol/geom/Point';
import LineString from 'ol/geom/LineString';
import Polygon from 'ol/geom/Polygon';
import TileLayer from 'ol/layer/Tile';
import LayerGroup from 'ol/layer/Group';
import VectorLayer from 'ol/layer/Vector';
import XYZ from 'ol/source/XYZ';
import VectorSource from 'ol/source/Vector';
import GeoJSON from 'ol/format/GeoJSON';
import { createXYZ } from 'ol/tilegrid';
import { tile as tileStrategy } from 'ol/loadingstrategy';
import { fromLonLat, toLonLat } from 'ol/proj';
import { getCenter, isEmpty as isEmptyExtent } from 'ol/extent';
import { Circle as CircleStyle, Fill, Stroke, Style } from 'ol/style';
import { ApiService } from '@/services/api.service';

const VIETMAP_KEY = import.meta.env.VITE_VIETMAP_KEY || 'd1fd24478ac55f878be02779c7a4a0a968dab2c30076bd4d';

// Cache Style tĩnh để tránh khởi tạo lại trên từng feature (tối ưu hiệu năng)
const STYLES = {
    provinceBoundary: new Style({
        stroke: new Stroke({
            color: '#DC2626',
            width: 2.5,
        }),
    }),
    wardBoundary: new Style({
        stroke: new Stroke({
            color: '#EF4444',
            width: 1.2,
            lineDash: [4, 4],
        }),
    }),
    wardActive: new Style({
        stroke: new Stroke({
            color: '#B91C1C',
            width: 2.5,
        }),
    }),
    pointDefault: new Style({
        image: new CircleStyle({
            radius: 7,
            fill: new Fill({ color: '#DC2626' }),
            stroke: new Stroke({ color: '#FFFFFF', width: 2 }),
        }),
    }),
    pointActive: new Style({
        image: new CircleStyle({
            radius: 10,
            fill: new Fill({ color: '#F59E0B' }),
            stroke: new Stroke({ color: '#FFFFFF', width: 3 }),
        }),
    }),
    lineDefault: new Style({
        stroke: new Stroke({
            color: '#2563EB',
            width: 3,
        }),
    }),
    lineActive: new Style({
        stroke: new Stroke({
            color: '#F59E0B',
            width: 5,
        }),
    }),
    polygonDefault: new Style({
        stroke: new Stroke({
            color: '#7C3AED',
            width: 2,
        }),
        fill: new Fill({
            color: 'rgba(124, 58, 237, 0.18)',
        }),
    }),
    polygonActive: new Style({
        stroke: new Stroke({
            color: '#F59E0B',
            width: 3,
        }),
        fill: new Fill({
            color: 'rgba(245, 158, 11, 0.28)',
        }),
    }),
    hidden: new Style({}),
};

export default {
    data() {
        return {
            // Cấu hình mặc định — component con có thể ghi đè qua mapConfig
            mapConfig: {
                province: 'Vĩnh Long',
                defaultCenter: [105.9722, 10.2537], // Vĩnh Long
                defaultZoom: 10.5,
                minZoom: 6,
                maxZoom: 19,
                tileSize: [256, 256],
                simplifyTolerance: 25, // mét (EPSG:3857) để tối ưu render polygon lớn
                showAdminFilter: false,
            },
            baseLayer: 'vietmap',
            isFullscreen: false,
            adminUnits: [],
            selectedAdminCode: null,
            adminFilterLoading: false,
            popupData: null,
            activeFeatureId: null,
        };
    },

    watch: {
        baseLayer(val) {
            this.switchBaseLayer(val);
        },
    },

    beforeUnmount() {
        this.destroyBaseMap();
    },

    methods: {
        /**
         * Khởi tạo bản đồ OpenLayers trên ref MapCommon (hoặc element truyền vào).
         */
        initBaseMap(customConfig = {}) {
            const cfg = { ...this.mapConfig, ...customConfig };
            this.mapConfig = cfg;

            const mapCommon = this.$refs.mapCommon;
            const targetEl = mapCommon ? mapCommon.getMapTarget() : this.$el;
            const containerEl = mapCommon ? mapCommon.getContainerEl() : this.$el;
            const popupEl = mapCommon ? mapCommon.getPopupElement() : null;

            if (!targetEl) return;

            const tileGrid256 = createXYZ({
                tileSize: cfg.tileSize || [256, 256],
                maxZoom: cfg.maxZoom || 19,
            });

            // 1. Lớp nền hành chính (chỉ dùng Vietmap)
            this._vietmapLayer = new TileLayer({
                source: new XYZ({
                    url: `https://maps.vietmap.vn/api/tm/{z}/{x}/{y}@2x.png?apikey=${VIETMAP_KEY}`,
                    tileGrid: tileGrid256,
                    crossOrigin: 'anonymous',
                }),
                visible: this.baseLayer === 'vietmap',
                zIndex: 0,
            });

            // 2. Lớp nền vệ tinh (Google Satellite + nhãn Vietmap Hybrid)
            this._satelliteLayer = new LayerGroup({
                visible: this.baseLayer === 'satellite',
                zIndex: 0,
                layers: [
                    new TileLayer({
                        source: new XYZ({
                            url: 'https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',
                            tileGrid: tileGrid256,
                            crossOrigin: 'anonymous',
                        }),
                    }),
                    new TileLayer({
                        source: new XYZ({
                            url: `https://maps.vietmap.vn/api/hm/{z}/{x}/{y}@2x.png?apikey=${VIETMAP_KEY}`,
                            tileGrid: tileGrid256,
                            crossOrigin: 'anonymous',
                        }),
                    }),
                ],
            });

            // 3. Lớp ranh giới tỉnh & phường xã (áp dụng chiến lược tile bbox 256x256)
            this._provinceBoundarySource = new VectorSource({
                strategy: tileStrategy(tileGrid256),
            });
            this._provinceBoundaryLayer = new VectorLayer({
                source: this._provinceBoundarySource,
                style: STYLES.provinceBoundary,
                zIndex: 5,
                renderBuffer: 256,
            });

            this._wardBoundarySource = new VectorSource({
                strategy: tileStrategy(tileGrid256),
            });
            this._wardBoundaryLayer = new VectorLayer({
                source: this._wardBoundarySource,
                style: STYLES.wardBoundary,
                zIndex: 6,
                renderBuffer: 256,
            });

            // 4. Lớp đối tượng tương tác (Marker / Polyline / Polygon)
            this._featureSource = new VectorSource({
                strategy: tileStrategy(tileGrid256),
            });
            this._featureLayer = new VectorLayer({
                source: this._featureSource,
                style: (feature) => this.resolveFeatureStyle(feature, false),
                zIndex: 10,
                renderBuffer: 256,
            });

            this._activeFeature = null;
            this._activeWardFeature = null;
            this._wardFeatureMap = Object.create(null);

            const initialCenter = fromLonLat(cfg.defaultCenter);

            this._olMap = new Map({
                target: targetEl,
                controls: [],
                layers: [
                    this._vietmapLayer,
                    this._satelliteLayer,
                    this._provinceBoundaryLayer,
                    this._wardBoundaryLayer,
                    this._featureLayer,
                ],
                view: new View({
                    center: initialCenter,
                    zoom: cfg.defaultZoom,
                    minZoom: cfg.minZoom,
                    maxZoom: cfg.maxZoom,
                }),
            });

            // Overlay Popup
            if (popupEl) {
                this._popupOverlay = new Overlay({
                    element: popupEl,
                    autoPan: false,
                    positioning: 'bottom-center',
                    offset: [0, -12],
                    stopEvent: true,
                });
                this._olMap.addOverlay(this._popupOverlay);
            }

            // Sự kiện click trên Polygon / Polyline / Marker
            this._singleClickKey = this._olMap.on('singleclick', (evt) => {
                this.handleMapSingleClick(evt);
            });

            // Đổi con trỏ chuột khi rê vào đối tượng tương tác
            this._pointerMoveKey = this._olMap.on('pointermove', (evt) => {
                if (evt.dragging) return;
                const hit = this._olMap.hasFeatureAtPixel(evt.pixel, {
                    layerFilter: (layer) => layer === this._featureLayer,
                });
                this._olMap.getTargetElement().style.cursor = hit ? 'pointer' : '';
            });

            // Tự động điều chỉnh view center khi khung hình thay đổi (ResizeObserver)
            this.setupResizeObserver(containerEl);

            // Tải ranh giới tỉnh & phường xã từ DB
            if (cfg.province) {
                this.loadProvinceBoundaries(cfg.province);
            }
        },

        setupResizeObserver(containerEl) {
            if (!containerEl || typeof ResizeObserver === 'undefined') return;
            let timer = null;
            let lastWidth = containerEl.clientWidth;
            let lastHeight = containerEl.clientHeight;

            this._resizeObserver = new ResizeObserver(() => {
                if (timer) clearTimeout(timer);
                timer = setTimeout(() => {
                    if (!this._olMap || !containerEl) return;
                    const w = containerEl.clientWidth;
                    const h = containerEl.clientHeight;
                    if (w <= 0 || h <= 0) return;
                    this._olMap.updateSize();

                    // Chỉ tự động căn chỉnh lại zoom center khi kích thước khung hình thực sự thay đổi
                    if (w !== lastWidth || h !== lastHeight) {
                        lastWidth = w;
                        lastHeight = h;
                        if (this.selectedAdminCode && this._activeWardFeature) {
                            this.fitExtentCentered(this._activeWardFeature.getGeometry().getExtent(), {
                                padding: [50, 50, 50, 50],
                                duration: 200,
                                maxZoom: 14,
                            });
                        } else if (this._provinceExtent) {
                            this.fitExtentCentered(this._provinceExtent, {
                                padding: [40, 40, 40, 40],
                                duration: 200,
                                maxZoom: 12,
                            });
                        }
                    }
                }, 150);
            });
            this._resizeObserver.observe(containerEl);
        },

        switchBaseLayer(key) {
            if (this._vietmapLayer) this._vietmapLayer.setVisible(key === 'vietmap');
            if (this._satelliteLayer) this._satelliteLayer.setVisible(key === 'satellite');
        },

        zoomIn() {
            if (!this._olMap) return;
            const view = this._olMap.getView();
            view.animate({ zoom: (view.getZoom() || this.mapConfig.defaultZoom) + 1, duration: 200 });
        },

        zoomOut() {
            if (!this._olMap) return;
            const view = this._olMap.getView();
            view.animate({ zoom: (view.getZoom() || this.mapConfig.defaultZoom) - 1, duration: 200 });
        },

        fitExtentCentered(extent, options = {}) {
            if (!this._olMap || !extent || isEmptyExtent(extent)) return;
            this._olMap.updateSize();
            const size = this._olMap.getSize();
            if (!size || size[0] <= 0 || size[1] <= 0) return;
            this._olMap.getView().fit(extent, {
                size,
                padding: options.padding || [50, 50, 50, 50],
                duration: options.duration ?? 350,
                maxZoom: options.maxZoom ?? 14,
            });
        },

        resetZoomCenter() {
            if (!this._olMap) return;
            this._olMap.updateSize();
            const view = this._olMap.getView();
            if (this._provinceExtent && !isEmptyExtent(this._provinceExtent)) {
                this.fitExtentCentered(this._provinceExtent, { padding: [40, 40, 40, 40], duration: 350, maxZoom: 12 });
                return;
            }
            view.animate({
                center: fromLonLat(this.mapConfig.defaultCenter),
                zoom: this.mapConfig.defaultZoom,
                duration: 350,
            });
        },

        toggleFullscreen() {
            this.isFullscreen = !this.isFullscreen;
            this.$nextTick(() => {
                setTimeout(() => {
                    if (this._olMap) this._olMap.updateSize();
                }, 80);
            });
        },

        /**
         * Truy vấn bảng province để vẽ ranh giới tỉnh & phường xã (tối ưu simplify + cache style).
         */
        async loadProvinceBoundaries(province) {
            this.adminFilterLoading = true;
            try {
                const res = await ApiService.get('/don-vi-hanh-chinh/boundaries', {
                    province,
                    include_children: 1,
                    with_polygon: 1,
                });
                const payload = res?.data || {};
                const provinceRow = payload.province || null;
                const children = Array.isArray(payload.children) ? payload.children : [];

                this.adminUnits = children.map((c) => ({
                    id: c.id,
                    ProvinceCode: c.ProvinceCode,
                    ProvinceName: c.ProvinceName,
                    toado: c.toado,
                }));

                this._provinceBoundarySource.clear();
                this._wardBoundarySource.clear();
                this._wardFeatureMap = Object.create(null);

                // Vẽ ranh giới tỉnh
                if (provinceRow && provinceRow.polygon) {
                    const provFeatures = this.parsePolygonToFeatures(provinceRow.polygon, {
                        type: 'province',
                        code: provinceRow.ProvinceCode,
                        name: provinceRow.ProvinceName,
                    });
                    if (provFeatures.length > 0) {
                        this._provinceBoundarySource.addFeatures(provFeatures);
                        const extent = this._provinceBoundarySource.getExtent();
                        if (!isEmptyExtent(extent)) {
                            this._provinceExtent = extent;
                            this.fitExtentCentered(extent, { padding: [40, 40, 40, 40], duration: 300, maxZoom: 12 });
                        }
                    }
                } else if (provinceRow && provinceRow.toado) {
                    const coord = this.parseToado(provinceRow.toado);
                    if (coord) {
                        this._olMap.getView().animate({
                            center: fromLonLat(coord),
                            zoom: this.mapConfig.defaultZoom,
                            duration: 300,
                        });
                    }
                }

                // Vẽ ranh giới phường/xã theo batch nhẹ qua requestAnimationFrame để không chặn UI
                if (children.length > 0) {
                    this.addWardBoundariesAsync(children);
                }
            } catch (error) {
                console.error('[mapBaseMixin] Không thể tải ranh giới tỉnh/phường xã:', error);
            } finally {
                this.adminFilterLoading = false;
            }
        },

        addWardBoundariesAsync(children) {
            const batchSize = 20;
            let index = 0;

            const processBatch = () => {
                if (!this._wardBoundarySource) return;
                const end = Math.min(index + batchSize, children.length);
                const batchFeatures = [];

                for (let i = index; i < end; i++) {
                    const item = children[i];
                    if (!item.polygon) continue;
                    const feats = this.parsePolygonToFeatures(item.polygon, {
                        type: 'ward',
                        code: item.ProvinceCode,
                        name: item.ProvinceName,
                        toado: item.toado,
                    });
                    if (feats.length > 0) {
                        this._wardFeatureMap[item.ProvinceCode] = feats[0];
                        batchFeatures.push(...feats);
                    }
                }

                if (batchFeatures.length > 0) {
                    this._wardBoundarySource.addFeatures(batchFeatures);
                }

                index = end;
                if (index < children.length) {
                    requestAnimationFrame(processBatch);
                } else if (!this.selectedAdminCode && this.mapConfig?.defaultAdminName) {
                    const kw = String(this.mapConfig.defaultAdminName).toLowerCase();
                    const matched = this.adminUnits.find((u) =>
                        String(u.ProvinceName || '').toLowerCase().includes(kw)
                    );
                    if (matched) {
                        this.handleAdminFilterChange(matched.ProvinceCode);
                    }
                }
            };

            requestAnimationFrame(processBatch);
        },

        /**
         * Parse cột polygon (hỗ trợ GeoJSON hoặc mảng tọa độ) và simplify để tránh đơ trình duyệt.
         */
        parsePolygonToFeatures(rawPolygon, meta = {}) {
            if (!rawPolygon) return [];
            try {
                const parsed = typeof rawPolygon === 'string' ? JSON.parse(rawPolygon) : rawPolygon;
                if (!parsed) return [];

                const format = new GeoJSON();
                let features = [];

                if (parsed.type === 'FeatureCollection' || parsed.type === 'Feature' || parsed.type === 'Polygon' || parsed.type === 'MultiPolygon') {
                    features = format.readFeatures(parsed, {
                        dataProjection: 'EPSG:4326',
                        featureProjection: 'EPSG:3857',
                    });
                } else if (Array.isArray(parsed) && parsed.length > 0) {
                    const rings = Array.isArray(parsed[0][0]) ? parsed : [parsed];
                    const geom = new Polygon(rings).transform('EPSG:4326', 'EPSG:3857');
                    features = [new Feature({ geometry: geom })];
                }

                const tolerance = this.mapConfig.simplifyTolerance || 25;
                features.forEach((f) => {
                    const geom = f.getGeometry();
                    if (geom && typeof geom.simplify === 'function' && tolerance > 0) {
                        f.setGeometry(geom.simplify(tolerance));
                    }
                    f.setProperties(meta);
                });

                return features;
            } catch {
                return [];
            }
        },

        parseToado(toado) {
            if (!toado) return null;
            if (Array.isArray(toado) && toado.length >= 2) {
                return [Number(toado[0]), Number(toado[1])];
            }
            const parts = String(toado)
                .replace(/[\[\]\s]/g, '')
                .split(',')
                .map(Number);
            if (parts.length >= 2 && !Number.isNaN(parts[0]) && !Number.isNaN(parts[1])) {
                // Nếu phần tử đầu là vĩ độ (~8..24), đảo sang [lng, lat]
                return parts[0] < 30 ? [parts[1], parts[0]] : [parts[0], parts[1]];
            }
            return null;
        },

        /**
         * Khi chọn phường/xã từ bộ lọc ĐVHC:
         * - Chỉ hiển thị ranh giới tỉnh (nếu layer chưa bị tắt) và ranh giới phường/xã được chọn.
         * - Highlight & zoom center vào phường/xã đó.
         */
        handleAdminFilterChange(code) {
            this.selectedAdminCode = code;
            this.closePopup();

            const allWards = this._wardBoundarySource ? this._wardBoundarySource.getFeatures() : [];

            if (!code) {
                this._activeWardFeature = null;
                allWards.forEach((f) => f.setStyle(undefined));
                this.resetZoomCenter();
                return;
            }

            const wardFeature = this._wardFeatureMap ? this._wardFeatureMap[code] : null;
            this._activeWardFeature = wardFeature || null;

            // Ẩn toàn bộ phường/xã khác, chỉ hiển thị phường/xã đang chọn
            allWards.forEach((f) => {
                if (wardFeature && f === wardFeature) {
                    f.setStyle(STYLES.wardActive);
                } else {
                    f.setStyle(STYLES.hidden);
                }
            });

            if (wardFeature) {
                const extent = wardFeature.getGeometry().getExtent();
                if (!isEmptyExtent(extent)) {
                    this.fitExtentCentered(extent, { padding: [50, 50, 50, 50], duration: 400, maxZoom: 14 });
                    return;
                }
            }

            const unit = this.adminUnits.find((u) => u.ProvinceCode === code);
            if (unit && unit.toado) {
                const coord = this.parseToado(unit.toado);
                if (coord) {
                    this._olMap.getView().animate({
                        center: fromLonLat(coord),
                        zoom: 13.5,
                        duration: 400,
                    });
                }
            }
        },

        /**
         * Kiểm tra tọa độ click có nằm trong vùng polygon tỉnh (hoặc phường/xã khi đang filter) không.
         */
        isCoordinateInsideActiveBoundary(coordinate) {
            if (!coordinate) return false;

            // Nếu đang lọc theo phường/xã -> chỉ cho phép click trong ranh giới phường/xã đó
            if (this.selectedAdminCode && this._activeWardFeature) {
                const geom = this._activeWardFeature.getGeometry();
                return Boolean(geom && geom.intersectsCoordinate(coordinate));
            }

            // Nếu không lọc phường/xã -> chỉ cho phép click trong ranh giới tỉnh
            const provFeatures = this._provinceBoundarySource ? this._provinceBoundarySource.getFeatures() : [];
            if (provFeatures.length > 0) {
                return provFeatures.some((f) => {
                    const geom = f.getGeometry();
                    return Boolean(geom && geom.intersectsCoordinate(coordinate));
                });
            }

            return true;
        },

        /**
         * Xử lý click trên Polygon / Polyline / Marker:
         * - Chặn click ngoài vùng ranh giới tỉnh (hoặc phường/xã khi đang filter).
         * - Nếu trong vùng mà không có dữ liệu -> hiển thị popup "Không có dữ liệu".
         */
        handleMapSingleClick(evt) {
            if (!this.isCoordinateInsideActiveBoundary(evt.coordinate)) {
                this.closePopup();
                return;
            }

            let clickedFeature = null;
            this._olMap.forEachFeatureAtPixel(
                evt.pixel,
                (feature) => {
                    clickedFeature = feature;
                    return true;
                },
                { layerFilter: (layer) => layer === this._featureLayer }
            );

            if (!clickedFeature) {
                if (this._activeFeature) {
                    this._activeFeature.setStyle(undefined);
                    this._activeFeature = null;
                }
                this.activeFeatureId = null;

                const lonLat = toLonLat(evt.coordinate);
                this.popupData = {
                    title: 'Thông tin vị trí',
                    description: 'Không có dữ liệu',
                    coordText: `${lonLat[1].toFixed(5)}, ${lonLat[0].toFixed(5)}`,
                    hideViewMore: true,
                };
                if (this._popupOverlay) {
                    this._popupOverlay.setPosition(evt.coordinate);
                }
                this._olMap.getView().animate({
                    center: evt.coordinate,
                    duration: 250,
                });
                return;
            }

            this.activateFeature(clickedFeature, evt.coordinate);
        },

        activateFeature(feature, clickCoord = null) {
            if (!feature || !this._olMap) return;

            // Reset feature active cũ
            if (this._activeFeature && this._activeFeature !== feature) {
                this._activeFeature.setStyle(undefined);
            }

            this._activeFeature = feature;
            feature.setStyle(this.resolveFeatureStyle(feature, true));

            const props = feature.getProperties();
            this.activeFeatureId = props.id ?? null;

            const geom = feature.getGeometry();
            const geomType = geom ? geom.getType() : 'Point';
            let popupCoord = clickCoord;

            if (geomType === 'Point') {
                const coord = geom.getCoordinates();
                popupCoord = coord;
                this._olMap.getView().animate({
                    center: coord,
                    zoom: Math.max(this._olMap.getView().getZoom() || 12, 14),
                    duration: 320,
                });
            } else if (geom) {
                const extent = geom.getExtent();
                if (!isEmptyExtent(extent)) {
                    popupCoord = popupCoord || getCenter(extent);
                    this._olMap.getView().fit(extent, {
                        padding: [80, 80, 80, 80],
                        duration: 350,
                        maxZoom: 15,
                    });
                }
            }

            const lonLat = popupCoord ? toLonLat(popupCoord) : null;
            this.popupData = {
                id: props.id ?? null,
                title: props.title || props.name || 'Đối tượng bản đồ',
                subtitle: props.subtitle || geomType,
                image: props.image || null,
                description: props.description || '',
                coordText: lonLat ? `${lonLat[1].toFixed(5)}, ${lonLat[0].toFixed(5)}` : '',
                raw: props,
            };

            if (this._popupOverlay && popupCoord) {
                this._popupOverlay.setPosition(popupCoord);
            }
        },

        resolveFeatureStyle(feature, isActive = false) {
            const geomType = feature.getGeometry()?.getType() || 'Point';
            if (geomType === 'Point' || geomType === 'MultiPoint') {
                return isActive ? STYLES.pointActive : STYLES.pointDefault;
            }
            if (geomType === 'LineString' || geomType === 'MultiLineString') {
                return isActive ? STYLES.lineActive : STYLES.lineDefault;
            }
            return isActive ? STYLES.polygonActive : STYLES.polygonDefault;
        },

        closePopup() {
            this.popupData = null;
            this.activeFeatureId = null;
            if (this._popupOverlay) {
                this._popupOverlay.setPosition(undefined);
            }
            if (this._activeFeature) {
                this._activeFeature.setStyle(undefined);
                this._activeFeature = null;
            }
        },

        /**
         * Helper thêm đối tượng (Point / Polyline / Polygon) vào lớp tương tác.
         */
        addInteractiveFeatures(items = []) {
            if (!this._featureSource) return;
            const features = [];

            items.forEach((item) => {
                let geom = null;
                if (item.geometryType === 'Polyline' && Array.isArray(item.coordinates)) {
                    geom = new LineString(item.coordinates.map((c) => fromLonLat(c)));
                } else if (item.geometryType === 'Polygon' && Array.isArray(item.coordinates)) {
                    geom = new Polygon(item.coordinates.map((ring) => ring.map((c) => fromLonLat(c))));
                } else if (Array.isArray(item.coordinates)) {
                    geom = new Point(fromLonLat(item.coordinates));
                }

                if (geom) {
                    const feature = new Feature({
                        geometry: geom,
                        id: item.id,
                        title: item.title,
                        subtitle: item.subtitle,
                        image: item.image,
                        description: item.description,
                        layerKey: item.layerKey,
                    });
                    features.push(feature);
                }
            });

            if (features.length > 0) {
                this._featureSource.addFeatures(features);
            }
        },

        destroyBaseMap() {
            if (this._resizeObserver) {
                this._resizeObserver.disconnect();
                this._resizeObserver = null;
            }
            if (this._olMap) {
                this._olMap.setTarget(null);
                this._olMap = null;
            }
            this._provinceBoundarySource = null;
            this._wardBoundarySource = null;
            this._featureSource = null;
            this._popupOverlay = null;
            this._activeFeature = null;
            this._activeWardFeature = null;
        },
    },
};
