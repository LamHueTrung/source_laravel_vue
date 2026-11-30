import { markRaw, onBeforeUnmount, shallowRef } from 'vue';
import 'ol/ol.css';
import Map from 'ol/Map';
import View from 'ol/View';
import TileLayer from 'ol/layer/Tile';
import VectorLayer from 'ol/layer/Vector';
import OSM from 'ol/source/OSM';
import VectorSource from 'ol/source/Vector';
import Feature from 'ol/Feature';
import Point from 'ol/geom/Point';
import { fromLonLat } from 'ol/proj';
import { Circle as CircleStyle, Fill, Stroke, Style } from 'ol/style';

const styleCache = new globalThis.Map();

function getCachedPointStyle(color) {
    if (!styleCache.has(color)) {
        styleCache.set(
            color,
            new Style({
                image: new CircleStyle({
                    radius: 7,
                    fill: new Fill({ color }),
                    stroke: new Stroke({ color: '#FFFFFF', width: 2 }),
                }),
            })
        );
    }
    return styleCache.get(color);
}

export function useOpenLayers(targetRef) {
    const mapInstance = shallowRef(null);
    const layers = {};

    function initMap({ center = [106.6297, 10.8231], zoom = 11, onFeatureClick } = {}) {
        if (!targetRef.value) return;
        destroyMap();

        const baseLayer = markRaw(new TileLayer({ source: new OSM() }));
        const layerDefs = [
            { key: 'co_so', color: '#1565C0' },
            { key: 'cong_trinh', color: '#2E7D32' },
            { key: 'kenh_rach', color: '#00838F' },
        ];

        const olLayers = [baseLayer];
        layerDefs.forEach(({ key, color }) => {
            const source = markRaw(new VectorSource());
            const layer = markRaw(
                new VectorLayer({
                    source,
                    style: getCachedPointStyle(color),
                })
            );
            layers[key] = { source, layer };
            olLayers.push(layer);
        });

        const map = new Map({
            target: targetRef.value,
            layers: olLayers,
            view: new View({
                center: fromLonLat(center),
                zoom,
            }),
        });

        if (onFeatureClick) {
            map.on('singleclick', (evt) => {
                const feature = map.forEachFeatureAtPixel(evt.pixel, (f) => f);
                onFeatureClick(feature ? feature.getProperties() : null);
            });
        }

        mapInstance.value = map;
    }

    function setLayerPoints(key, items, mapItem) {
        const entry = layers[key];
        if (!entry) return;
        entry.source.clear();

        const features = items
            .map((item) => {
                const { lat, lng, props } = mapItem(item);
                if (!lat || !lng) return null;
                const feature = new Feature({
                    geometry: new Point(fromLonLat([Number(lng), Number(lat)])),
                    ...props,
                });
                return feature;
            })
            .filter(Boolean);

        entry.source.addFeatures(features);
    }

    function toggleLayer(key, visible) {
        if (layers[key]) {
            layers[key].layer.setVisible(visible);
        }
    }

    function destroyMap() {
        if (mapInstance.value) {
            mapInstance.value.setTarget(null);
            mapInstance.value = null;
        }
    }

    onBeforeUnmount(destroyMap);

    return { mapInstance, initMap, setLayerPoints, toggleLayer, destroyMap };
}
