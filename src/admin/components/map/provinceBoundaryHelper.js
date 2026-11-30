import VectorLayer from 'ol/layer/Vector';
import VectorSource from 'ol/source/Vector';
import GeoJSON from 'ol/format/GeoJSON';
import { Stroke, Style } from 'ol/style';

const cachedBoundaryStyle = new Style({
    stroke: new Stroke({
        color: '#15803D',
        width: 2,
        lineDash: [6, 4],
    }),
});

/**
 * Tạo lớp VectorLayer ranh giới tỉnh/thành từ GeoJSON (không phụ thuộc cứng dữ liệu HCM).
 */
export function createProvinceBoundaryLayer(geojson = null, options = {}) {
    const source = new VectorSource();

    if (geojson) {
        const format = new GeoJSON();
        const features = format.readFeatures(geojson, {
            dataProjection: options.dataProjection || 'EPSG:4326',
            featureProjection: options.featureProjection || 'EPSG:3857',
        });
        source.addFeatures(features);
    }

    return new VectorLayer({
        source,
        style: options.style || cachedBoundaryStyle,
        zIndex: options.zIndex ?? 5,
        properties: { name: options.name || 'province-boundary' },
    });
}
