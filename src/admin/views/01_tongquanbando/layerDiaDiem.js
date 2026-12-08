import Feature from 'ol/Feature';
import Point from 'ol/geom/Point';
import GeoJSON from 'ol/format/GeoJSON';
import VectorLayer from 'ol/layer/Vector';
import VectorSource from 'ol/source/Vector';
import { fromLonLat, toLonLat } from 'ol/proj';
import { Circle as CircleStyle, Fill, Stroke, Style } from 'ol/style';
import api from '@/plugins/axios';

const LOAI_LABELS = {
    nha: 'Nhà ở / Công trình',
    vuon: 'Vườn / Đất canh tác',
    khu_vuc: 'Khu vực',
    su_kien: 'Sự kiện',
    dia_diem: 'Địa điểm',
    khac: 'Khác',
};

const styleCache = Object.create(null);

function getDiaDiemStyle(colorHex = '#2563EB') {
    const key = colorHex || '#2563EB';
    if (!styleCache[key]) {
        styleCache[key] = new Style({
            image: new CircleStyle({
                radius: 7,
                fill: new Fill({ color: key }),
                stroke: new Stroke({ color: '#FFFFFF', width: 2 }),
            }),
            stroke: new Stroke({ color: key, width: 2 }),
            fill: new Fill({ color: `${key}33` }),
        });
    }
    return styleCache[key];
}

export const DIA_DIEM_DATA_LAYERS = [
    { key: 'dia-diem-layer', label: 'Lớp địa điểm / khu vực', visible: false },
];

export const DIA_DIEM_LEGEND_ITEMS = [
    { key: 'dia-diem', label: 'Địa điểm / Khu vực GIS', type: 'polygon', color: '#2563EB', fillColor: 'rgba(37, 99, 235, 0.2)' },
];

export default {
    beforeUnmount() {
        this.cleanupDiaDiemListeners();
    },

    methods: {
        initDiaDiemLayers() {
            if (!this._olMap) return;

            this._diaDiemSource = new VectorSource();
            this._diaDiemLayer = new VectorLayer({
                source: this._diaDiemSource,
                style: (feature) => getDiaDiemStyle(feature.get('mau_sac')),
                visible: false,
                zIndex: 15,
            });
            this._diaDiemLoaded = false;
            this._olMap.addLayer(this._diaDiemLayer);

            this._onDiaDiemMapClick = (evt) => {
                if (!this._diaDiemLayer || !this._diaDiemLayer.getVisible()) return;

                let matched = null;
                this._olMap.forEachFeatureAtPixel(
                    evt.pixel,
                    (feature, layer) => {
                        if (layer === this._diaDiemLayer) {
                            matched = feature;
                            return true;
                        }
                        return false;
                    },
                    { hitTolerance: 6 }
                );

                if (!matched) return;

                const lonLat = toLonLat(evt.coordinate);
                const loaiText = LOAI_LABELS[matched.get('loai_dia_diem')] || 'Địa điểm';
                const area = matched.get('dien_tich_m2');
                const peri = matched.get('chu_vi_m');
                const diaChi = matched.get('dia_chi');

                const descParts = [];
                if (area) {
                    descParts.push(
                        area >= 10000
                            ? `Diện tích: ${(area / 10000).toFixed(2)} ha`
                            : `Diện tích: ${Math.round(area).toLocaleString()} m²`
                    );
                }
                if (peri) descParts.push(`Chu vi: ${Math.round(peri).toLocaleString()} m`);
                if (diaChi) descParts.push(diaChi);

                const details = [
                    { label: 'Loại địa điểm', value: loaiText },
                    ...(area ? [{ label: 'Diện tích', value: area >= 10000 ? `${(area / 10000).toFixed(2)} ha` : `${Math.round(area).toLocaleString()} m²` }] : []),
                    ...(peri ? [{ label: 'Chu vi', value: `${Math.round(peri).toLocaleString()} m` }] : []),
                    ...(diaChi ? [{ label: 'Địa chỉ', value: diaChi }] : []),
                ];

                const rawImages = Array.isArray(matched.get('hinh_anh')) ? matched.get('hinh_anh') : [];
                this.popupData = {
                    id: matched.get('record_id'),
                    title: matched.get('ten_dia_diem') || 'Địa điểm GIS',
                    subtitle: loaiText,
                    description: descParts.join(' • '),
                    coordText: `${lonLat[1].toFixed(5)}, ${lonLat[0].toFixed(5)}`,
                    image: rawImages[0]?.url || '',
                    images: rawImages,
                    details,
                    editUrl: `/dia-diem-gis/edit/${matched.get('record_id')}`,
                };

                if (this._popupOverlay) {
                    this._popupOverlay.setPosition(evt.coordinate);
                }
            };

            this._olMap.on('singleclick', this._onDiaDiemMapClick);
        },

        async loadDiaDiemLayer() {
            if (this._diaDiemLoaded || !this._diaDiemSource) return;

            const format = new GeoJSON();
            try {
                const { data } = await api.get('/dia-diem-gis/map-layer');
                const rows = data?.data || [];
                const features = [];

                rows.forEach((row) => {
                    const meta = {
                        record_id: row.id,
                        ten_dia_diem: row.ten_dia_diem,
                        loai_dia_diem: row.loai_dia_diem,
                        mau_sac: row.mau_sac || '#2563EB',
                        dien_tich_m2: row.dien_tich_m2,
                        chu_vi_m: row.chu_vi_m,
                        dia_chi: row.dia_chi,
                        hinh_anh: Array.isArray(row.hinh_anh) ? row.hinh_anh : [],
                    };

                    if (row.polygon) {
                        try {
                            const obj = typeof row.polygon === 'string' ? JSON.parse(row.polygon) : row.polygon;
                            const parsed = format.readFeatures(obj, {
                                dataProjection: 'EPSG:4326',
                                featureProjection: 'EPSG:3857',
                            });
                            parsed.forEach((f) => {
                                f.setProperties(meta);
                                features.push(f);
                            });
                        } catch {
                            // Bỏ qua GeoJSON lỗi
                        }
                    }

                    if (row.toado && String(row.toado).includes(',')) {
                        const [latStr, lngStr] = String(row.toado).split(',');
                        const lat = Number(latStr);
                        const lng = Number(lngStr);
                        if (Number.isFinite(lat) && Number.isFinite(lng)) {
                            const pt = new Feature({
                                geometry: new Point(fromLonLat([lng, lat])),
                                ...meta,
                            });
                            features.push(pt);
                        }
                    }
                });

                this._diaDiemSource.clear(true);
                if (features.length > 0) {
                    this._diaDiemSource.addFeatures(features);
                }
                this._diaDiemLoaded = true;
                if (this._diaDiemLayer?.getVisible() && typeof this.focusCenterData === 'function') {
                    this.focusCenterData();
                }
            } catch (error) {
                console.error('Lỗi tải lớp địa điểm GIS:', error);
            }
        },

        cleanupDiaDiemListeners() {
            if (this._olMap && this._onDiaDiemMapClick) {
                this._olMap.un('singleclick', this._onDiaDiemMapClick);
                this._onDiaDiemMapClick = null;
            }
        },

        toggleDiaDiemLayer(key, visible) {
            if (key === 'dia-diem-layer' && this._diaDiemLayer) {
                this._diaDiemLayer.setVisible(visible);
                if (visible) this.loadDiaDiemLayer();
                return true;
            }

            return false;
        },
    },
};
