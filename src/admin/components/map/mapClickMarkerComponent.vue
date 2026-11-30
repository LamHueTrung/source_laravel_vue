<template>
    <div ref="containerEl" class="ol-marker-picker" :class="{ 'is-fullscreen': isFullscreen }">
        <div class="ol-map-wrapper">
            <div ref="mapEl" class="ol-map-canvas" :style="{ height: isFullscreen ? '100%' : height }" />

            <!-- Chuyển lớp nền nổi góc trên trái -->
            <div class="ol-basemap-switcher">
                <v-btn-toggle v-model="baseLayerKey" mandatory density="compact" color="primary" rounded="pill">
                    <v-btn value="vietmap" size="x-small">Bản đồ</v-btn>
                    <v-btn value="satellite" size="x-small">Vệ tinh</v-btn>
                </v-btn-toggle>
            </div>

            <!-- Thanh công cụ dọc nổi góc trên phải -->
            <div class="ol-floating-toolbar">
                <v-btn icon="mdi-plus" size="small" variant="text" color="primary" title="Phóng to" @click="zoomIn" />
                <v-btn icon="mdi-minus" size="small" variant="text" color="primary" title="Thu nhỏ" @click="zoomOut" />
                <v-divider class="my-1" />
                <v-btn
                    :icon="isFullscreen ? 'mdi-fullscreen-exit' : 'mdi-fullscreen'"
                    size="small"
                    variant="text"
                    color="grey-darken-2"
                    :title="isFullscreen ? 'Thu nhỏ màn hình' : 'Phóng to toàn màn hình (Zoom View)'"
                    @click="toggleFullscreen"
                />
            </div>

            <!-- Thanh nhập tọa độ gọn nổi góc dưới trái -->
            <div class="ol-coord-bar">
                <v-text-field
                    v-model="latInput"
                    type="number"
                    step="0.000001"
                    prefix="Lat:"
                    density="compact"
                    variant="outlined"
                    hide-details
                    bg-color="white"
                    style="width: 155px"
                    :readonly="readonly"
                    @keyup.enter="applyCoordinates"
                />
                <v-text-field
                    v-model="lngInput"
                    type="number"
                    step="0.000001"
                    prefix="Lng:"
                    density="compact"
                    variant="outlined"
                    hide-details
                    bg-color="white"
                    style="width: 160px"
                    :readonly="readonly"
                    @keyup.enter="applyCoordinates"
                />
                <v-btn
                    v-if="!readonly"
                    size="small"
                    color="primary"
                    icon="mdi-crosshairs-gps"
                    title="Định vị tới tọa độ"
                    @click="applyCoordinates"
                />
            </div>
        </div>
    </div>
</template>

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import 'ol/ol.css';
import Map from 'ol/Map';
import View from 'ol/View';
import Feature from 'ol/Feature';
import Point from 'ol/geom/Point';
import TileLayer from 'ol/layer/Tile';
import LayerGroup from 'ol/layer/Group';
import VectorLayer from 'ol/layer/Vector';
import XYZ from 'ol/source/XYZ';
import VectorSource from 'ol/source/Vector';
import Translate from 'ol/interaction/Translate';
import { fromLonLat, toLonLat } from 'ol/proj';
import { Circle as CircleStyle, Fill, Stroke, Style } from 'ol/style';

const VIETMAP_KEY = import.meta.env.VITE_VIETMAP_KEY || 'd1fd24478ac55f878be02779c7a4a0a968dab2c30076bd4d';

const props = defineProps({
    lat: { type: [Number, String], default: null },
    lng: { type: [Number, String], default: null },
    height: { type: String, default: '420px' },
    defaultCenter: { type: Array, default: () => [105.635, 10.455] },
    defaultZoom: { type: Number, default: 11 },
    readonly: { type: Boolean, default: false },
});

const emit = defineEmits(['update:lat', 'update:lng', 'change']);

const containerEl = ref(null);
const mapEl = ref(null);
const baseLayerKey = ref('vietmap');
const isFullscreen = ref(false);
const latInput = ref(props.lat ?? '');
const lngInput = ref(props.lng ?? '');

let map = null;
let vietmapLayer = null;
let satLayer = null;
let vectorSource = null;
let markerFeature = null;

const markerStyle = new Style({
    image: new CircleStyle({
        radius: 8,
        fill: new Fill({ color: '#DC2626' }),
        stroke: new Stroke({ color: '#FFFFFF', width: 2.5 }),
    }),
});

function setMarker(lng, lat, recenter = false, zoom = 14) {
    if (lng === null || lat === null || Number.isNaN(Number(lng)) || Number.isNaN(Number(lat))) return;
    const coord = fromLonLat([Number(lng), Number(lat)]);
    if (!markerFeature) {
        markerFeature = new Feature({ geometry: new Point(coord) });
        markerFeature.setStyle(markerStyle);
        vectorSource.addFeature(markerFeature);
    } else {
        markerFeature.getGeometry().setCoordinates(coord);
    }
    if (recenter && map) {
        map.getView().animate({ center: coord, zoom: Math.max(map.getView().getZoom() || 12, zoom), duration: 280 });
    }
}

function emitCoord(lng, lat) {
    const fixedLat = Number(Number(lat).toFixed(6));
    const fixedLng = Number(Number(lng).toFixed(6));
    latInput.value = fixedLat;
    lngInput.value = fixedLng;
    emit('update:lat', fixedLat);
    emit('update:lng', fixedLng);
    emit('change', { lat: fixedLat, lng: fixedLng });
}

function applyCoordinates() {
    const lat = Number(latInput.value);
    const lng = Number(lngInput.value);
    if (Number.isNaN(lat) || Number.isNaN(lng)) return;
    setMarker(lng, lat, true, 15);
    emitCoord(lng, lat);
}

function panTo(lng, lat, zoom = 15) {
    setMarker(lng, lat, true, zoom);
}

function zoomIn() {
    if (!map) return;
    const view = map.getView();
    view.animate({ zoom: (view.getZoom() || 11) + 1, duration: 200 });
}

function zoomOut() {
    if (!map) return;
    const view = map.getView();
    view.animate({ zoom: (view.getZoom() || 11) - 1, duration: 200 });
}

function toggleFullscreen() {
    isFullscreen.value = !isFullscreen.value;
    nextTick(() => {
        setTimeout(() => map?.updateSize(), 50);
    });
}

watch(baseLayerKey, (val) => {
    if (vietmapLayer) vietmapLayer.setVisible(val === 'vietmap');
    if (satLayer) satLayer.setVisible(val === 'satellite');
});

watch(
    () => [props.lat, props.lng],
    ([newLat, newLng]) => {
        if (newLat !== null && newLng !== null && newLat !== '' && newLng !== '') {
            latInput.value = newLat;
            lngInput.value = newLng;
            if (vectorSource) setMarker(newLng, newLat, false);
        }
    }
);

onMounted(() => {
    vietmapLayer = new TileLayer({
        source: new XYZ({
            url: `https://maps.vietmap.vn/api/tm/{z}/{x}/{y}@2x.png?apikey=${VIETMAP_KEY}`,
            crossOrigin: 'anonymous',
        }),
        visible: true,
    });
    satLayer = new LayerGroup({
        visible: false,
        layers: [
            new TileLayer({
                source: new XYZ({
                    url: 'https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',
                    crossOrigin: 'anonymous',
                }),
            }),
            new TileLayer({
                source: new XYZ({
                    url: `https://maps.vietmap.vn/api/hm/{z}/{x}/{y}@2x.png?apikey=${VIETMAP_KEY}`,
                    crossOrigin: 'anonymous',
                }),
            }),
        ],
    });

    vectorSource = new VectorSource();
    const vectorLayer = new VectorLayer({ source: vectorSource, zIndex: 10 });

    const initialCenter =
        props.lat && props.lng ? fromLonLat([Number(props.lng), Number(props.lat)]) : fromLonLat(props.defaultCenter);

    map = new Map({
        target: mapEl.value,
        controls: [],
        layers: [vietmapLayer, satLayer, vectorLayer],
        view: new View({ center: initialCenter, zoom: props.defaultZoom }),
    });

    if (props.lat && props.lng) {
        setMarker(props.lng, props.lat, false);
    }

    if (!props.readonly) {
        map.on('singleclick', (evt) => {
            const [lng, lat] = toLonLat(evt.coordinate);
            setMarker(lng, lat, false);
            emitCoord(lng, lat);
        });

        const translate = new Translate({ layers: [vectorLayer] });
        translate.on('translateend', (evt) => {
            const feat = evt.features.item(0);
            if (!feat) return;
            const [lng, lat] = toLonLat(feat.getGeometry().getCoordinates());
            emitCoord(lng, lat);
        });
        map.addInteraction(translate);
    }
});

onBeforeUnmount(() => {
    if (map) {
        map.setTarget(null);
        map = null;
    }
});

defineExpose({ panTo });
</script>

<style scoped>
.ol-marker-picker.is-fullscreen {
    position: fixed;
    inset: 0;
    z-index: 2500;
    background: #ffffff;
    padding: 12px;
}

.ol-marker-picker.is-fullscreen .ol-map-wrapper {
    height: 100%;
}

.ol-map-wrapper {
    position: relative;
}

.ol-map-canvas {
    width: 100%;
    border-radius: 10px;
    border: 1px solid #d5e0ee;
    overflow: hidden;
}

.ol-basemap-switcher {
    position: absolute;
    top: 12px;
    left: 12px;
    z-index: 20;
    background: rgba(255, 255, 255, 0.94);
    border-radius: 999px;
    padding: 2px;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.14);
}

.ol-floating-toolbar {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 20;
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 4px;
    background: rgba(255, 255, 255, 0.96);
    border-radius: 12px;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.16);
}

.ol-coord-bar {
    position: absolute;
    bottom: 12px;
    left: 12px;
    z-index: 20;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    padding: 6px 8px;
    background: rgba(255, 255, 255, 0.94);
    border-radius: 12px;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.15);
}
</style>
