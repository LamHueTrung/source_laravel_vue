<template>
    <div class="gwm-container">
        <div ref="mapContainer" class="gwm-canvas"></div>

        <!-- Floating CRUD Map Toolbar -->
        <div class="gwm-toolbar gwm-toolbar-left">
            <button
                v-for="tool in tools"
                :key="tool.key"
                type="button"
                class="gwm-tool-btn"
                :class="{ 'is-active': store.activeTool === tool.key }"
                :title="tool.label"
                @click="setTool(tool.key)"
            >
                <component :is="tool.icon" :size="14" />
                <span>{{ tool.label }}</span>
            </button>

            <div class="gwm-sep"></div>

            <button
                type="button"
                class="gwm-tool-btn is-danger"
                :disabled="!store.selectedFeatureId"
                title="Xóa đối tượng đang chọn"
                @click="deleteSelected"
            >
                <Trash2 :size="14" />
                <span>Xóa</span>
            </button>
        </div>

        <!-- Basemap Switcher -->
        <div class="gwm-toolbar gwm-toolbar-right">
            <button
                v-for="bm in basemaps"
                :key="bm.key"
                type="button"
                class="gwm-bm-btn"
                :class="{ 'is-active': store.basemap === bm.key }"
                @click="setBasemap(bm.key)"
            >
                {{ bm.label }}
            </button>
        </div>

        <!-- Coordinate Readout -->
        <div class="gwm-coord-badge">
            {{ cursorCoord }} · CRS: {{ store.activeProject?.crs || 'EPSG:4326' }}
        </div>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Map from 'ol/Map';
import View from 'ol/View';
import TileLayer from 'ol/layer/Tile';
import VectorLayer from 'ol/layer/Vector';
import VectorSource from 'ol/source/Vector';
import XYZ from 'ol/source/XYZ';
import OSM from 'ol/source/OSM';
import GeoJSON from 'ol/format/GeoJSON';
import { Draw, Modify, Select, Snap } from 'ol/interaction';
import { Fill, Stroke, Style } from 'ol/style';
import { fromLonLat, toLonLat } from 'ol/proj';
import { MousePointer2, Pentagon, Spline, Pencil, Trash2 } from 'lucide-vue-next';
import { useGeoWorkbenchStore } from '@/stores/geoWorkbench';

const store = useGeoWorkbenchStore();
const mapContainer = ref(null);
const cursorCoord = ref('105.63300, 10.46000');

let map = null;
let satelliteLayer = null;
let osmLayer = null;
let vectorSource = null;
let vectorLayer = null;
let activeInteraction = null;
let snapInteraction = null;
let selectInteraction = null;
const styleCache = new globalThis.Map();
const geojsonFormat = new GeoJSON();

const tools = [
    { key: 'select', label: 'Chọn', icon: MousePointer2 },
    { key: 'draw-polygon', label: 'Polygon', icon: Pentagon },
    { key: 'draw-line', label: 'Polyline', icon: Spline },
    { key: 'modify', label: 'Sửa đỉnh', icon: Pencil },
];

const basemaps = [
    { key: 'satellite', label: 'Vệ tinh' },
    { key: 'osm', label: 'OSM' },
    { key: 'none', label: 'Trống' },
];

function getCachedStyle(feature) {
    const color = feature.get('strokeColor') || '#0EA5E9';
    const isSelected = feature.getId() === store.selectedFeatureId;
    const key = `${color}_${isSelected ? 'sel' : 'norm'}`;
    if (!styleCache.has(key)) {
        styleCache.set(
            key,
            new Style({
                stroke: new Stroke({
                    color: isSelected ? '#7C3AED' : color,
                    width: isSelected ? 3.5 : 2,
                }),
                fill: new Fill({
                    color: isSelected ? 'rgba(124, 58, 237, 0.28)' : `${color}33`,
                }),
            })
        );
    }
    return styleCache.get(key);
}

function clearInteractions() {
    if (!map) return;
    if (activeInteraction) {
        map.removeInteraction(activeInteraction);
        activeInteraction = null;
    }
    if (snapInteraction) {
        map.removeInteraction(snapInteraction);
        snapInteraction = null;
    }
}

function setTool(toolKey) {
    store.activeTool = toolKey;
    clearInteractions();
    if (!map || !vectorSource) return;

    if (toolKey === 'draw-polygon' || toolKey === 'draw-line') {
        const type = toolKey === 'draw-polygon' ? 'Polygon' : 'LineString';
        activeInteraction = new Draw({ source: vectorSource, type });
        activeInteraction.on('drawend', async (evt) => {
            const firstLayer = store.layers[0];
            if (!firstLayer) return;
            const geomObj = geojsonFormat.writeGeometryObject(evt.feature.getGeometry(), {
                featureProjection: 'EPSG:3857',
                dataProjection: 'EPSG:4326',
            });
            await store.saveNewFeature(firstLayer.id, geomObj, `${type} mới`);
        });
        map.addInteraction(activeInteraction);
        snapInteraction = new Snap({ source: vectorSource });
        map.addInteraction(snapInteraction);
    } else if (toolKey === 'modify') {
        activeInteraction = new Modify({ source: vectorSource });
        activeInteraction.on('modifyend', async (evt) => {
            const modified = evt.features.getArray()[0];
            if (!modified || !modified.getId()) return;
            const geomObj = geojsonFormat.writeGeometryObject(modified.getGeometry(), {
                featureProjection: 'EPSG:3857',
                dataProjection: 'EPSG:4326',
            });
            await store.updateFeature(modified.getId(), {
                geometry_json: JSON.stringify(geomObj),
            });
        });
        map.addInteraction(activeInteraction);
        snapInteraction = new Snap({ source: vectorSource });
        map.addInteraction(snapInteraction);
    }
}

function setBasemap(key) {
    store.basemap = key;
    if (satelliteLayer) satelliteLayer.setVisible(key === 'satellite');
    if (osmLayer) osmLayer.setVisible(key === 'osm');
}

function syncFeaturesToSource() {
    if (!vectorSource) return;
    vectorSource.clear(true);
    const items = store.allFeatures.filter((f) => f.layer_visible !== false);

    for (const item of items) {
        try {
            const geom = typeof item.geometry_json === 'string' ? JSON.parse(item.geometry_json) : item.geometry_json;
            if (!geom || !geom.type) continue;
            const olFeature = geojsonFormat.readFeature(
                { type: 'Feature', id: item.id, geometry: geom, properties: item.properties_json || {} },
                { dataProjection: 'EPSG:4326', featureProjection: 'EPSG:3857' }
            );
            olFeature.setId(item.id);
            olFeature.set('strokeColor', item.layer_style?.stroke || '#0EA5E9');
            vectorSource.addFeature(olFeature);
        } catch {
            // Skip invalid geometry
        }
    }

    if (vectorSource.getFeatures().length > 0 && map) {
        const extent = vectorSource.getExtent();
        if (extent && Number.isFinite(extent[0])) {
            map.getView().fit(extent, { padding: [48, 48, 48, 48], maxZoom: 17, duration: 250 });
        }
    }
}

function zoomToFeature(featureId) {
    if (!vectorSource || !map) return;
    const feat = vectorSource.getFeatureById(featureId);
    if (!feat) return;
    store.selectedFeatureId = featureId;
    vectorLayer?.changed();
    map.getView().fit(feat.getGeometry().getExtent(), { padding: [60, 60, 60, 60], maxZoom: 18, duration: 250 });
}

async function deleteSelected() {
    if (!store.selectedFeatureId) return;
    await store.deleteFeature(store.selectedFeatureId);
}

defineExpose({ zoomToFeature });

onMounted(() => {
    satelliteLayer = new TileLayer({
        source: new XYZ({
            url: 'https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',
            crossOrigin: 'anonymous',
            maxZoom: 20,
        }),
        visible: store.basemap === 'satellite',
    });

    osmLayer = new TileLayer({
        source: new OSM(),
        visible: store.basemap === 'osm',
    });

    vectorSource = new VectorSource();
    vectorLayer = new VectorLayer({
        source: vectorSource,
        style: getCachedStyle,
    });

    map = new Map({
        target: mapContainer.value,
        layers: [satelliteLayer, osmLayer, vectorLayer],
        view: new View({
            center: fromLonLat([105.633, 10.46]),
            zoom: 12,
        }),
    });

    selectInteraction = new Select({ layers: [vectorLayer] });
    selectInteraction.on('select', (evt) => {
        const picked = evt.selected[0];
        store.selectedFeatureId = picked ? picked.getId() : null;
        vectorLayer.changed();
    });
    map.addInteraction(selectInteraction);

    map.on('pointermove', (evt) => {
        const [lng, lat] = toLonLat(evt.coordinate);
        cursorCoord.value = `${lng.toFixed(5)}, ${lat.toFixed(5)}`;
    });

    syncFeaturesToSource();
});

watch(
    () => store.allFeatures,
    () => syncFeaturesToSource(),
    { deep: false }
);

watch(
    () => store.selectedFeatureId,
    () => vectorLayer?.changed()
);

onBeforeUnmount(() => {
    clearInteractions();
    if (map) {
        map.setTarget(null);
        map = null;
    }
    vectorSource = null;
    vectorLayer = null;
});
</script>

<style scoped>
.gwm-container {
    position: relative;
    width: 100%;
    height: 100%;
    background: #0f172a;
    overflow: hidden;
}

.gwm-canvas {
    width: 100%;
    height: 100%;
}

.gwm-toolbar {
    position: absolute;
    top: 12px;
    z-index: 20;
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 4px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(8px);
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.14);
}

.gwm-toolbar-left {
    left: 12px;
}

.gwm-toolbar-right {
    right: 12px;
}

.gwm-tool-btn,
.gwm-bm-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 10px;
    border-radius: 7px;
    border: none;
    background: transparent;
    color: #334155;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}

.gwm-tool-btn:hover,
.gwm-bm-btn:hover {
    background: #f1f5f9;
}

.gwm-tool-btn.is-active {
    background: #2563eb;
    color: #ffffff;
}

.gwm-bm-btn.is-active {
    background: #0f172a;
    color: #ffffff;
}

.gwm-tool-btn.is-danger {
    color: #dc2626;
}

.gwm-tool-btn.is-danger:hover:not(:disabled) {
    background: #fef2f2;
}

.gwm-tool-btn:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}

.gwm-sep {
    width: 1px;
    height: 20px;
    background: #e2e8f0;
    margin: 0 2px;
}

.gwm-coord-badge {
    position: absolute;
    bottom: 12px;
    left: 12px;
    z-index: 20;
    padding: 4px 10px;
    border-radius: 7px;
    background: rgba(15, 23, 42, 0.82);
    color: #f8fafc;
    font-size: 11px;
    font-family: 'Fira Code', monospace;
    backdrop-filter: blur(4px);
}
</style>
