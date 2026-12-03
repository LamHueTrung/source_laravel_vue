<template>
    <v-card variant="outlined" class="rounded-lg pa-3 mb-4 bg-grey-lighten-5">
        <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-3">
            <div class="d-flex align-center ga-2">
                <v-icon color="primary" size="20">mdi-ruler-square-compass</v-icon>
                <span class="text-subtitle-2 font-weight-bold">Công cụ GPS & Đo đạc GIS</span>
            </div>
            <div class="d-flex flex-wrap ga-2">
                <v-btn
                    size="small"
                    color="primary"
                    variant="tonal"
                    prepend-icon="mdi-crosshairs-gps"
                    :loading="locating"
                    :disabled="readonly"
                    @click="locateByGps"
                >
                    Định vị GPS của tôi
                </v-btn>
                <v-btn
                    size="small"
                    color="success"
                    variant="tonal"
                    prepend-icon="mdi-calculator-variant-outline"
                    @click="recalculateFromGeoJson"
                >
                    Tính lại diện tích / chu vi
                </v-btn>
            </div>
        </div>

        <v-row dense>
            <v-col cols="12" sm="4">
                <div class="pa-2 rounded bg-white border">
                    <div class="text-caption text-medium-emphasis">Diện tích Polygon</div>
                    <div class="text-body-1 font-weight-bold text-success">
                        {{ formattedArea }}
                    </div>
                </div>
            </v-col>
            <v-col cols="12" sm="4">
                <div class="pa-2 rounded bg-white border">
                    <div class="text-caption text-medium-emphasis">Chu vi / Chiều dài</div>
                    <div class="text-body-1 font-weight-bold text-primary">
                        {{ formattedPerimeter }}
                    </div>
                </div>
            </v-col>
            <v-col cols="12" sm="4">
                <div class="pa-2 rounded bg-white border">
                    <div class="text-caption text-medium-emphasis">Khoảng cách từ GPS hiện tại</div>
                    <div class="text-body-1 font-weight-bold text-info">
                        {{ formattedDistanceFromGps }}
                    </div>
                </div>
            </v-col>
        </v-row>

        <div v-if="gpsMessage" class="text-caption mt-2" :class="gpsError ? 'text-error' : 'text-medium-emphasis'">
            {{ gpsMessage }}
        </div>
    </v-card>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import GeoJSON from 'ol/format/GeoJSON';
import { getArea, getDistance, getLength } from 'ol/sphere';

const props = defineProps({
    lat: { type: [Number, String, null], default: null },
    lng: { type: [Number, String, null], default: null },
    geojson: { type: [String, Object, null], default: null },
    areaM2: { type: [Number, String, null], default: null },
    perimeterM: { type: [Number, String, null], default: null },
    readonly: { type: Boolean, default: false },
});

const emit = defineEmits(['update:lat', 'update:lng', 'update:areaM2', 'update:perimeterM']);

const locating = ref(false);
const gpsCoord = ref(null);
const gpsMessage = ref('');
const gpsError = ref(false);
const geoJsonFormat = new GeoJSON();

const formattedArea = computed(() => {
    const val = Number(props.areaM2);
    if (!Number.isFinite(val) || val <= 0) return 'Chưa có Polygon';
    const ha = val / 10000;
    if (ha >= 1) {
        return `${ha.toFixed(2)} ha (${Math.round(val).toLocaleString()} m²)`;
    }
    return `${Math.round(val).toLocaleString()} m²`;
});

const formattedPerimeter = computed(() => {
    const val = Number(props.perimeterM);
    if (!Number.isFinite(val) || val <= 0) return '—';
    if (val >= 1000) {
        return `${(val / 1000).toFixed(2)} km (${Math.round(val).toLocaleString()} m)`;
    }
    return `${Math.round(val).toLocaleString()} m`;
});

const formattedDistanceFromGps = computed(() => {
    if (!gpsCoord.value) return 'Bấm Định vị GPS để đo';
    const lat = Number(props.lat);
    const lng = Number(props.lng);
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return 'Chưa có tọa độ địa điểm';

    const dist = getDistance([gpsCoord.value.lng, gpsCoord.value.lat], [lng, lat]);
    if (dist >= 1000) {
        return `${(dist / 1000).toFixed(2)} km`;
    }
    return `${Math.round(dist)} m`;
});

const recalculateFromGeoJson = () => {
    if (!props.geojson) {
        emit('update:areaM2', null);
        emit('update:perimeterM', null);
        return;
    }

    try {
        const obj = typeof props.geojson === 'string' ? JSON.parse(props.geojson) : props.geojson;
        const features = geoJsonFormat.readFeatures(obj, {
            dataProjection: 'EPSG:4326',
            featureProjection: 'EPSG:3857',
        });

        let totalArea = 0;
        let totalLength = 0;

        features.forEach((f) => {
            const geom = f.getGeometry();
            if (!geom) return;
            const type = geom.getType();
            if (type === 'Polygon' || type === 'MultiPolygon') {
                totalArea += getArea(geom, { projection: 'EPSG:3857' });
                totalLength += getLength(geom, { projection: 'EPSG:3857' });
            } else if (type === 'LineString' || type === 'MultiLineString') {
                totalLength += getLength(geom, { projection: 'EPSG:3857' });
            }
        });

        emit('update:areaM2', totalArea > 0 ? Number(totalArea.toFixed(2)) : null);
        emit('update:perimeterM', totalLength > 0 ? Number(totalLength.toFixed(2)) : null);
    } catch {
        // Bỏ qua nếu GeoJSON chưa hoàn chỉnh
    }
};

const locateByGps = () => {
    if (!navigator.geolocation) {
        gpsError.value = true;
        gpsMessage.value = 'Trình duyệt không hỗ trợ định vị GPS.';
        return;
    }

    locating.value = true;
    gpsError.value = false;
    gpsMessage.value = 'Đang lấy tọa độ GPS từ thiết bị...';

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            locating.value = false;
            const lat = Number(pos.coords.latitude.toFixed(6));
            const lng = Number(pos.coords.longitude.toFixed(6));
            const acc = Math.round(pos.coords.accuracy || 0);

            gpsCoord.value = { lat, lng };
            emit('update:lat', lat);
            emit('update:lng', lng);
            gpsMessage.value = `Đã định vị GPS: ${lat}, ${lng} (độ chính xác ±${acc} m).`;
        },
        (err) => {
            locating.value = false;
            gpsError.value = true;
            gpsMessage.value =
                err.code === 1
                    ? 'Trình duyệt từ chối quyền GPS (lưu ý: GPS cần HTTPS hoặc localhost).'
                    : 'Không thể lấy tọa độ GPS lúc này.';
        },
        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
    );
};

watch(
    () => props.geojson,
    () => {
        recalculateFromGeoJson();
    }
);
</script>
