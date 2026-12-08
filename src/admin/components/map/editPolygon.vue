<template>
    <Teleport to="body" :disabled="!isFullscreen">
        <div class="ol-polygon-editor" :class="{ 'is-fullscreen': isFullscreen }">
        <!-- Bố cục 2 cột: Bản đồ (trái) + Danh sách tọa độ CRUD (phải) -->
        <v-row dense class="fill-height">
            <v-col cols="12" :md="showVertexList ? 8 : 12">
                <div class="ol-map-wrapper" :style="{ height: isFullscreen ? 'calc(100vh - 24px)' : height }">
                    <div ref="mapEl" class="ol-map-canvas" style="height: 100%" />

                    <!-- Chuyển lớp nền nổi góc trên trái -->
                    <div class="ol-basemap-switcher">
                        <v-btn-toggle v-model="baseLayerKey" mandatory density="compact" color="primary" rounded="pill">
                            <v-btn value="vietmap" size="x-small">Bản đồ</v-btn>
                            <v-btn value="satellite" size="x-small">Vệ tinh</v-btn>
                        </v-btn-toggle>
                    </div>

                    <!-- Badge diện tích & số đỉnh nổi góc dưới trái -->
                    <div v-if="vertices.length > 0" class="ol-stats-badge">
                        <v-chip size="x-small" color="primary" variant="flat" prepend-icon="mdi-map-marker-path">
                            {{ vertices.length }} đỉnh
                        </v-chip>
                        <v-chip v-if="areaHa > 0" size="x-small" color="success" variant="flat" prepend-icon="mdi-texture-box">
                            {{ areaHa.toFixed(2) }} ha
                        </v-chip>
                    </div>

                    <!-- Thanh công cụ dọc nổi bên phải bản đồ -->
                    <div class="ol-floating-toolbar">
                        <v-btn icon="mdi-plus" size="small" variant="text" color="primary" title="Phóng to" @click="zoomIn" />
                        <v-btn icon="mdi-minus" size="small" variant="text" color="primary" title="Thu nhỏ" @click="zoomOut" />
                        <v-btn
                            :icon="isFullscreen ? 'mdi-fullscreen-exit' : 'mdi-fullscreen'"
                            size="small"
                            variant="text"
                            color="grey-darken-2"
                            :title="isFullscreen ? 'Thu nhỏ màn hình' : 'Phóng to toàn màn hình (Zoom View)'"
                            @click="toggleFullscreen"
                        />
                        <v-divider class="my-1" />
                        <v-btn
                            v-if="!readonly"
                            icon="mdi-map-marker-plus"
                            size="small"
                            :variant="activeTool === 'point' ? 'flat' : 'text'"
                            :color="activeTool === 'point' ? 'error' : 'grey-darken-2'"
                            title="Chọn/đặt điểm tọa độ (Click trên bản đồ)"
                            @click="setTool('point')"
                        />
                        <v-btn
                            v-if="!readonly"
                            icon="mdi-vector-polygon-variant"
                            size="small"
                            :variant="activeTool === 'draw' ? 'flat' : 'text'"
                            :color="activeTool === 'draw' ? 'primary' : 'grey-darken-2'"
                            title="Vẽ vùng (Polygon)"
                            @click="setTool('draw')"
                        />
                        <v-btn
                            v-if="!readonly"
                            icon="mdi-pencil"
                            size="small"
                            :variant="activeTool === 'modify' ? 'flat' : 'text'"
                            :color="activeTool === 'modify' ? 'primary' : 'grey-darken-2'"
                            title="Chỉnh sửa đỉnh vùng"
                            @click="setTool('modify')"
                        />
                        <v-btn
                            v-if="!readonly"
                            icon="mdi-crosshairs-gps"
                            size="small"
                            variant="text"
                            color="success"
                            title="Lấy tâm vùng làm điểm tọa độ"
                            :disabled="vertices.length === 0"
                            @click="setPointFromPolygonCenter"
                        />
                        <v-btn
                            v-if="!readonly"
                            icon="mdi-undo-variant"
                            size="small"
                            variant="text"
                            color="grey-darken-2"
                            title="Hoàn tác đỉnh vừa vẽ"
                            :disabled="activeTool !== 'draw'"
                            @click="undoLastPoint"
                        />
                        <v-btn
                            v-if="!readonly"
                            icon="mdi-delete-outline"
                            size="small"
                            variant="text"
                            color="error"
                            title="Xóa toàn bộ vùng"
                            :disabled="vertices.length === 0"
                            @click="clearPolygons"
                        />
                    </div>
                </div>
            </v-col>

            <!-- Panel Danh sách tọa độ & CRUD từng đỉnh -->
            <v-col v-if="showVertexList" cols="12" md="4">
                <v-card
                    variant="outlined"
                    rounded="lg"
                    class="vertex-panel d-flex flex-column"
                    :style="{ height: isFullscreen ? 'calc(100vh - 24px)' : height }"
                >
                    <!-- Khối Điểm tọa độ (Marker) tích hợp chung -->
                    <div class="px-3 py-2 border-b bg-blue-lighten-5">
                        <div class="d-flex align-center justify-space-between mb-2">
                            <span class="text-caption font-weight-bold text-primary d-flex align-center ga-1">
                                <v-icon icon="mdi-map-marker" size="15" color="error" />
                                Điểm tọa độ (Marker)
                            </span>
                            <div v-if="!readonly" class="d-flex align-center ga-1">
                                <v-btn
                                    v-if="vertices.length > 0"
                                    size="x-small"
                                    color="success"
                                    variant="text"
                                    icon="mdi-crosshairs-gps"
                                    title="Lấy tâm vùng làm điểm"
                                    @click="setPointFromPolygonCenter"
                                />
                                <v-btn
                                    v-if="pointLatInput !== '' || pointLngInput !== ''"
                                    size="x-small"
                                    color="error"
                                    variant="text"
                                    icon="mdi-close"
                                    title="Xóa điểm tọa độ"
                                    @click="clearPoint"
                                />
                            </div>
                        </div>
                        <div class="d-flex align-center ga-1">
                            <v-text-field
                                v-model="pointLngInput"
                                type="number"
                                step="0.000001"
                                placeholder="Kinh độ (Lng)"
                                density="compact"
                                variant="outlined"
                                bg-color="white"
                                hide-details
                                :readonly="readonly"
                                @keyup.enter="applyPointInputs"
                                @blur="applyPointInputs"
                            />
                            <v-text-field
                                v-model="pointLatInput"
                                type="number"
                                step="0.000001"
                                placeholder="Vĩ độ (Lat)"
                                density="compact"
                                variant="outlined"
                                bg-color="white"
                                hide-details
                                :readonly="readonly"
                                @keyup.enter="applyPointInputs"
                                @blur="applyPointInputs"
                            />
                        </div>
                    </div>

                    <div class="d-flex align-center justify-space-between px-3 py-2 border-b bg-grey-lighten-5 ga-1">
                        <span class="text-body-2 font-weight-bold">Ranh giới vùng ({{ vertices.length }} đỉnh)</span>
                        <div v-if="!readonly" class="d-flex align-center ga-1">
                            <v-btn
                                size="x-small"
                                color="secondary"
                                variant="tonal"
                                prepend-icon="mdi-code-brackets"
                                title="Nhập mảng 2 chiều"
                                @click="openArrayDialog"
                            >
                                Mảng 2D
                            </v-btn>
                            <v-btn
                                size="x-small"
                                color="primary"
                                variant="tonal"
                                prepend-icon="mdi-plus"
                                @click="addVertex"
                            >
                                Thêm
                            </v-btn>
                        </div>
                    </div>

                    <div class="vertex-list-scroll flex-grow-1 overflow-y-auto pa-2">
                        <div v-if="vertices.length === 0" class="text-center text-caption text-medium-emphasis py-8">
                            Chưa có tọa độ.<br />Bấm nút vẽ trên bản đồ, thêm đỉnh hoặc nhập mảng 2 chiều.
                        </div>

                        <div
                            v-for="(pt, idx) in visibleVertices"
                            :key="idx"
                            class="vertex-item d-flex align-center ga-1 mb-1"
                        >
                            <span class="vertex-index text-caption font-weight-bold text-medium-emphasis">
                                {{ idx + 1 }}
                            </span>
                            <input
                                :value="pt[0]"
                                type="number"
                                step="0.000001"
                                placeholder="Kinh độ (Lng)"
                                class="vertex-native-input"
                                :readonly="readonly"
                                @change="updateVertex(idx, 0, $event.target.value)"
                            />
                            <input
                                :value="pt[1]"
                                type="number"
                                step="0.000001"
                                placeholder="Vĩ độ (Lat)"
                                class="vertex-native-input"
                                :readonly="readonly"
                                @change="updateVertex(idx, 1, $event.target.value)"
                            />
                            <v-btn
                                v-if="!readonly"
                                icon="mdi-delete-outline"
                                size="x-small"
                                variant="text"
                                color="error"
                                title="Xóa đỉnh"
                                @click="removeVertex(idx)"
                            />
                        </div>

                        <div v-if="vertices.length > visibleLimit" class="text-center pt-2 pb-1">
                            <v-btn
                                size="x-small"
                                variant="tonal"
                                color="primary"
                                @click="visibleLimit += 50"
                            >
                                Xem thêm ({{ vertices.length - visibleLimit }} đỉnh còn lại)
                            </v-btn>
                        </div>
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <!-- Dialog Nhập tọa độ bằng mảng 2 chiều -->
        <v-dialog v-model="arrayDialog" max-width="640">
            <v-card rounded="lg">
                <v-card-title class="d-flex align-center justify-space-between px-5 py-3 border-b">
                    <span class="text-subtitle-1 font-weight-bold">Nhập tọa độ bằng mảng 2 chiều</span>
                    <v-btn icon="mdi-close" size="small" variant="text" @click="arrayDialog = false" />
                </v-card-title>
                <v-card-text class="pa-5">
                    <div class="text-caption text-medium-emphasis mb-2">
                        Dán mảng tọa độ <code>[[lng, lat], [lng, lat], ...]</code> (tối thiểu 3 điểm) hoặc GeoJSON Polygon:
                    </div>
                    <v-textarea
                        v-model="arrayInputText"
                        rows="7"
                        variant="outlined"
                        density="comfortable"
                        placeholder="[[105.625, 10.465], [105.645, 10.465], [105.645, 10.445], [105.625, 10.445]]"
                        :error-messages="arrayError"
                    />
                </v-card-text>
                <v-card-actions class="px-5 pb-4 justify-end ga-2">
                    <v-btn variant="tonal" color="secondary" prepend-icon="mdi-close" @click="arrayDialog = false">
                        Hủy
                    </v-btn>
                    <v-btn variant="elevated" color="primary" prepend-icon="mdi-check" @click="applyArrayInput">
                        Áp dụng lên bản đồ
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
    </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import 'ol/ol.css';
import Map from 'ol/Map';
import View from 'ol/View';
import Feature from 'ol/Feature';
import Point from 'ol/geom/Point';
import Polygon from 'ol/geom/Polygon';
import TileLayer from 'ol/layer/Tile';
import LayerGroup from 'ol/layer/Group';
import VectorLayer from 'ol/layer/Vector';
import XYZ from 'ol/source/XYZ';
import VectorSource from 'ol/source/Vector';
import Draw from 'ol/interaction/Draw';
import Modify from 'ol/interaction/Modify';
import Snap from 'ol/interaction/Snap';
import Translate from 'ol/interaction/Translate';
import GeoJSON from 'ol/format/GeoJSON';
import { getCenter, isEmpty as isEmptyExtent } from 'ol/extent';
import { fromLonLat, toLonLat } from 'ol/proj';
import { getArea } from 'ol/sphere';
import { Circle as CircleStyle, Fill, Stroke, Style } from 'ol/style';

const VIETMAP_KEY = import.meta.env.VITE_VIETMAP_KEY || 'd1fd24478ac55f878be02779c7a4a0a968dab2c30076bd4d';

const props = defineProps({
    modelValue: { type: [Object, Array, String], default: null },
    lat: { type: [Number, String], default: null },
    lng: { type: [Number, String], default: null },
    height: { type: String, default: '460px' },
    defaultCenter: { type: Array, default: () => [105.9722, 10.2537] },
    defaultZoom: { type: Number, default: 11 },
    readonly: { type: Boolean, default: false },
    showVertexList: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue', 'update:lat', 'update:lng', 'area-change']);

const mapEl = ref(null);
const baseLayerKey = ref('vietmap');
const isFullscreen = ref(false);
const activeTool = ref('point'); // 'point' | 'draw' | 'modify'
const areaHa = ref(0);
const vertices = shallowRef([]); // [[lng, lat], ...] — dùng shallowRef tránh deep proxy lag
const visibleLimit = ref(50);
const visibleVertices = computed(() => vertices.value.slice(0, visibleLimit.value));
const pointLatInput = ref(props.lat ?? '');
const pointLngInput = ref(props.lng ?? '');
const arrayDialog = ref(false);
const arrayInputText = ref('');
const arrayError = ref('');

let map = null;
let vietmapLayer = null;
let satLayer = null;
let vectorSource = null;
let markerSource = null;
let markerFeature = null;
let drawInteraction = null;
let modifyInteraction = null;
let snapInteraction = null;
let resizeObserver = null;
let pendingFocus = false;
const geojsonFormat = new GeoJSON();

const polygonStyle = new Style({
    fill: new Fill({ color: 'rgba(29, 95, 232, 0.20)' }),
    stroke: new Stroke({ color: '#1D5FE8', width: 2.5 }),
});

const markerStyle = new Style({
    image: new CircleStyle({
        radius: 8,
        fill: new Fill({ color: '#DC2626' }),
        stroke: new Stroke({ color: '#FFFFFF', width: 2.5 }),
    }),
});

function extractVerticesFromSource() {
    if (!vectorSource) return [];
    const features = vectorSource.getFeatures();
    if (!features.length) return [];
    const geom = features[0].getGeometry();
    if (!geom) return [];

    const geomType = geom.getType();
    const coords = geom.getCoordinates?.();
    if (!Array.isArray(coords) || !coords.length) return [];

    let ring = [];
    if (geomType === 'MultiPolygon') {
        // Lấy vòng ngoài của polygon lớn nhất (nhiều đỉnh nhất) trong MultiPolygon
        let bestRing = [];
        for (const poly of coords) {
            if (Array.isArray(poly?.[0]) && poly[0].length > bestRing.length) {
                bestRing = poly[0];
            }
        }
        ring = bestRing;
    } else if (geomType === 'Polygon') {
        ring = Array.isArray(coords[0]) ? coords[0] : [];
    } else if (geomType === 'LineString') {
        ring = coords;
    } else if (geomType === 'MultiLineString') {
        ring = Array.isArray(coords[0]) ? coords[0] : [];
    } else {
        ring = Array.isArray(coords[0]?.[0]) ? coords[0] : coords;
    }

    const list = [];
    for (const c of ring) {
        if (!Array.isArray(c) || c.length < 2 || Number.isNaN(Number(c[0])) || Number.isNaN(Number(c[1]))) {
            continue;
        }
        const [lng, lat] = toLonLat(c);
        if (!Number.isNaN(lng) && !Number.isNaN(lat)) {
            list.push([Number(lng.toFixed(6)), Number(lat.toFixed(6))]);
        }
    }

    // Bỏ điểm khép vòng cuối cùng nếu trùng điểm đầu
    if (list.length > 1) {
        const first = list[0];
        const last = list[list.length - 1];
        if (first[0] === last[0] && first[1] === last[1]) {
            list.pop();
        }
    }
    return list;
}

function focusToData() {
    if (!map) return;
    map.updateSize();
    const size = map.getSize();
    if (!size || size[0] <= 0 || size[1] <= 0) {
        pendingFocus = true;
        return;
    }
    pendingFocus = false;

    if (vectorSource && vectorSource.getFeatures().length > 0) {
        const extent = vectorSource.getExtent();
        if (extent && !isEmptyExtent(extent)) {
            map.getView().fit(extent, { size, padding: [48, 48, 48, 48], maxZoom: 15, duration: 280 });
            return;
        }
    }
    if (
        props.lat !== null &&
        props.lng !== null &&
        props.lat !== '' &&
        props.lng !== '' &&
        !Number.isNaN(Number(props.lat)) &&
        !Number.isNaN(Number(props.lng))
    ) {
        map.getView().animate({
            center: fromLonLat([Number(props.lng), Number(props.lat)]),
            zoom: 14,
            duration: 280,
        });
    }
}

function syncOutput(updateVertices = true) {
    if (!vectorSource) return;
    const features = vectorSource.getFeatures();
    let totalSqm = 0;
    for (const f of features) {
        const geom = f.getGeometry();
        if (geom) totalSqm += getArea(geom);
    }
    areaHa.value = totalSqm / 10000;
    emit('area-change', areaHa.value);

    if (updateVertices) {
        vertices.value = extractVerticesFromSource();
    }

    const geojsonObj = geojsonFormat.writeFeaturesObject(features, {
        dataProjection: 'EPSG:4326',
        featureProjection: 'EPSG:3857',
    });
    emit('update:modelValue', geojsonObj);
}

function rebuildPolygonFromVertices(fit = false) {
    if (!vectorSource) return;
    vectorSource.clear();
    const valid = vertices.value.filter(
        (p) => Array.isArray(p) && p.length === 2 && !Number.isNaN(Number(p[0])) && !Number.isNaN(Number(p[1]))
    );
    if (valid.length >= 3) {
        const ring = valid.map((p) => fromLonLat([Number(p[0]), Number(p[1])]));
        ring.push(ring[0]); // khép vòng
        const feat = new Feature({ geometry: new Polygon([ring]) });
        vectorSource.addFeature(feat);
        if (fit && map) {
            map.getView().fit(vectorSource.getExtent(), { padding: [40, 40, 40, 40], maxZoom: 16, duration: 300 });
        }
    }
    syncOutput(false);
}

function addVertex() {
    const center = map ? toLonLat(map.getView().getCenter()) : props.defaultCenter;
    vertices.value = [
        ...vertices.value,
        [Number(center[0].toFixed(6)), Number(center[1].toFixed(6))],
    ];
    rebuildPolygonFromVertices(false);
}

function updateVertex(idx, axis, val) {
    const num = Number(val);
    if (Number.isNaN(num)) return;
    const next = vertices.value.map((p, i) => (i === idx ? [axis === 0 ? num : p[0], axis === 1 ? num : p[1]] : p));
    vertices.value = next;
    rebuildPolygonFromVertices(false);
}

function removeVertex(idx) {
    vertices.value = vertices.value.filter((_, i) => i !== idx);
    rebuildPolygonFromVertices(false);
}

function openArrayDialog() {
    arrayError.value = '';
    arrayInputText.value = vertices.value.length > 0 ? JSON.stringify(vertices.value, null, 2) : '';
    arrayDialog.value = true;
}

function applyArrayInput() {
    arrayError.value = '';
    try {
        const parsed = JSON.parse(arrayInputText.value);
        if (Array.isArray(parsed)) {
            // Mảng 2 chiều [[lng, lat], ...] hoặc 3 chiều [[[lng, lat], ...]]
            const ring = Array.isArray(parsed[0]?.[0]) ? parsed[0] : parsed;
            if (ring.length < 3) {
                arrayError.value = 'Cần tối thiểu 3 điểm tọa độ [lng, lat] để tạo vùng.';
                return;
            }
            const cleaned = ring.map((p) => [Number(p[0]), Number(p[1])]);
            if (cleaned.some((p) => Number.isNaN(p[0]) || Number.isNaN(p[1]))) {
                arrayError.value = 'Định dạng tọa độ không hợp lệ. Mỗi phần tử phải là [kinh_độ, vĩ_độ].';
                return;
            }
            vertices.value = cleaned;
            rebuildPolygonFromVertices(true);
            arrayDialog.value = false;
            return;
        }
        if (parsed && typeof parsed === 'object' && parsed.type) {
            loadGeoJson(parsed, true);
            syncOutput(true);
            arrayDialog.value = false;
            return;
        }
        arrayError.value = 'Dữ liệu phải là mảng 2 chiều [[lng, lat], ...] hoặc GeoJSON hợp lệ.';
    } catch {
        arrayError.value = 'Chuỗi JSON không hợp lệ. Vui lòng kiểm tra lại dấu ngoặc.';
    }
}

function loadGeoJson(val, fit = true) {
    if (!vectorSource) return;
    vectorSource.clear();
    if (!val) {
        vertices.value = [];
        areaHa.value = 0;
        return;
    }
    try {
        const obj = typeof val === 'string' ? JSON.parse(val) : val;
        if (Array.isArray(obj)) {
            const ring = Array.isArray(obj[0]?.[0]) ? obj[0] : obj;
            vertices.value = ring.map((p) => [Number(p[0]), Number(p[1])]);
            rebuildPolygonFromVertices(fit);
            return;
        }
        const features = geojsonFormat.readFeatures(obj, {
            dataProjection: 'EPSG:4326',
            featureProjection: 'EPSG:3857',
        });
        vectorSource.addFeatures(features);
        vertices.value = extractVerticesFromSource();
        if (features.length > 0 && map && fit) {
            map.getView().fit(vectorSource.getExtent(), { padding: [40, 40, 40, 40], maxZoom: 16 });
        }
        let totalSqm = 0;
        for (const f of features) {
            const geom = f.getGeometry();
            if (geom) totalSqm += getArea(geom);
        }
        areaHa.value = totalSqm / 10000;
    } catch {
        // Ignore invalid input
    }
}

function setTool(tool) {
    if (!map || !vectorSource || props.readonly) return;
    if (drawInteraction) {
        map.removeInteraction(drawInteraction);
        drawInteraction = null;
    }
    if (tool === 'draw' && activeTool.value !== 'draw') {
        drawInteraction = new Draw({ source: vectorSource, type: 'Polygon' });
        drawInteraction.on('drawstart', () => {
            vectorSource.clear();
        });
        drawInteraction.on('drawend', () => {
            setTimeout(() => {
                syncOutput(true);
                setTool('modify');
            }, 0);
        });
        map.addInteraction(drawInteraction);
        activeTool.value = 'draw';
        if (modifyInteraction) modifyInteraction.setActive(false);
        if (snapInteraction) snapInteraction.setActive(false);
    } else if (tool === 'point') {
        activeTool.value = 'point';
        if (modifyInteraction) modifyInteraction.setActive(false);
        if (snapInteraction) snapInteraction.setActive(false);
    } else {
        activeTool.value = 'modify';
        if (modifyInteraction) modifyInteraction.setActive(true);
        if (snapInteraction) snapInteraction.setActive(true);
    }
}

function setMarker(lng, lat, recenter = false, zoom = 14) {
    if (!markerSource) return;
    if (lng === null || lat === null || lng === '' || lat === '' || Number.isNaN(Number(lng)) || Number.isNaN(Number(lat))) {
        return;
    }
    const coord = fromLonLat([Number(lng), Number(lat)]);
    if (!markerFeature) {
        markerFeature = new Feature({ geometry: new Point(coord) });
        markerFeature.setStyle(markerStyle);
        markerSource.addFeature(markerFeature);
    } else {
        markerFeature.getGeometry().setCoordinates(coord);
    }
    if (recenter && map) {
        map.getView().animate({ center: coord, zoom: Math.max(map.getView().getZoom() || 12, zoom), duration: 280 });
    }
}

function emitPoint(lng, lat) {
    const fixedLat = Number(Number(lat).toFixed(6));
    const fixedLng = Number(Number(lng).toFixed(6));
    pointLatInput.value = fixedLat;
    pointLngInput.value = fixedLng;
    emit('update:lat', fixedLat);
    emit('update:lng', fixedLng);
}

function applyPointInputs() {
    if (pointLatInput.value === '' || pointLngInput.value === '') return;
    const lat = Number(pointLatInput.value);
    const lng = Number(pointLngInput.value);
    if (Number.isNaN(lat) || Number.isNaN(lng)) return;
    setMarker(lng, lat, true, 14);
    emitPoint(lng, lat);
}

function clearPoint() {
    pointLatInput.value = '';
    pointLngInput.value = '';
    if (markerSource) markerSource.clear();
    markerFeature = null;
    emit('update:lat', null);
    emit('update:lng', null);
}

function setPointFromPolygonCenter() {
    if (!vectorSource) return;
    const extent = vectorSource.getExtent();
    if (!extent || isEmptyExtent(extent)) return;
    const center = getCenter(extent);
    const [lng, lat] = toLonLat(center);
    setMarker(lng, lat, true, 13);
    emitPoint(lng, lat);
}

function undoLastPoint() {
    if (drawInteraction) {
        drawInteraction.removeLastPoint();
    }
}

function clearPolygons() {
    if (!vectorSource) return;
    vectorSource.clear();
    vertices.value = [];
    syncOutput(false);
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
    document.body.style.overflow = isFullscreen.value ? 'hidden' : '';
    nextTick(() => {
        setTimeout(() => map?.updateSize(), 80);
    });
}

function panTo(lng, lat, zoom = 14) {
    if (!map) return;
    setMarker(lng, lat, false);
    map.getView().animate({ center: fromLonLat([Number(lng), Number(lat)]), zoom, duration: 350 });
}

watch(
    () => [props.lat, props.lng],
    ([newLat, newLng]) => {
        pointLatInput.value = newLat ?? '';
        pointLngInput.value = newLng ?? '';
        if (newLat !== null && newLng !== null && newLat !== '' && newLng !== '') {
            const hasPoly = vectorSource && vectorSource.getFeatures().length > 0;
            setMarker(newLng, newLat, !hasPoly, 14);
        } else if (markerSource) {
            markerSource.clear();
            markerFeature = null;
        }
    }
);

watch(baseLayerKey, (val) => {
    if (vietmapLayer) vietmapLayer.setVisible(val === 'vietmap');
    if (satLayer) satLayer.setVisible(val === 'satellite');
});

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
    const vectorLayer = new VectorLayer({ source: vectorSource, style: polygonStyle, zIndex: 10 });

    markerSource = new VectorSource();
    const markerLayer = new VectorLayer({ source: markerSource, zIndex: 15 });

    const initialCenter =
        props.lat && props.lng ? fromLonLat([Number(props.lng), Number(props.lat)]) : fromLonLat(props.defaultCenter);

    map = new Map({
        target: mapEl.value,
        controls: [],
        layers: [vietmapLayer, satLayer, vectorLayer, markerLayer],
        view: new View({ center: initialCenter, zoom: props.defaultZoom }),
    });

    if (props.lat && props.lng) {
        setMarker(props.lng, props.lat, false);
    }

    if (!props.readonly) {
        map.on('singleclick', (evt) => {
            if (activeTool.value !== 'point') return;
            const [lng, lat] = toLonLat(evt.coordinate);
            setMarker(lng, lat, false);
            emitPoint(lng, lat);
        });

        const translateMarker = new Translate({ layers: [markerLayer] });
        translateMarker.on('translateend', (evt) => {
            const feat = evt.features.item(0);
            if (!feat) return;
            const [lng, lat] = toLonLat(feat.getGeometry().getCoordinates());
            emitPoint(lng, lat);
        });
        map.addInteraction(translateMarker);

        modifyInteraction = new Modify({ source: vectorSource });
        modifyInteraction.setActive(false); // Chỉ bật khi chọn công cụ 'modify' để tránh lag pointermove
        modifyInteraction.on('modifyend', () => syncOutput(true));
        map.addInteraction(modifyInteraction);
        snapInteraction = new Snap({ source: vectorSource });
        snapInteraction.setActive(false);
        map.addInteraction(snapInteraction);
    }

    if (props.modelValue) {
        loadGeoJson(props.modelValue, true);
    }
    focusToData();

    if (mapEl.value && typeof ResizeObserver !== 'undefined') {
        resizeObserver = new ResizeObserver((entries) => {
            const rect = entries[0]?.contentRect;
            if (!map || !rect || rect.width <= 0 || rect.height <= 0) return;
            map.updateSize();
            if (pendingFocus) {
                focusToData();
            }
        });
        resizeObserver.observe(mapEl.value);
    }
});

onBeforeUnmount(() => {
    if (resizeObserver) {
        resizeObserver.disconnect();
        resizeObserver = null;
    }
    if (map) {
        map.setTarget(null);
        map = null;
    }
});

defineExpose({ loadGeoJson, clearPolygons, panTo });
</script>

<style scoped>
.ol-polygon-editor.is-fullscreen {
    position: fixed;
    inset: 0;
    z-index: 2500;
    background: #ffffff;
    padding: 12px;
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

.ol-stats-badge {
    position: absolute;
    bottom: 12px;
    left: 12px;
    z-index: 20;
    display: flex;
    gap: 6px;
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

.vertex-panel {
    border-color: #d5e0ee;
}

.vertex-index {
    min-width: 22px;
    text-align: center;
}
.vertex-native-input {
    width: 100%;
    min-width: 0;
    height: 30px;
    padding: 0 8px;
    font-size: 12px;
    border: 1px solid rgba(15, 23, 42, 0.22);
    border-radius: 6px;
    background: #fff;
    outline: none;
    transition: border-color 0.15s ease;
}

.vertex-native-input:focus {
    border-color: #1976d2;
}

.vertex-native-input[readonly] {
    background: #f8fafc;
    color: #64748b;
}
</style>
