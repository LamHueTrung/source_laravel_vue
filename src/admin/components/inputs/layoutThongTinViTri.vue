<template>
    <v-card variant="outlined" rounded="lg" class="pa-3 location-card">
        <!-- Thanh tìm kiếm địa chỉ tự động -->
        <div class="d-flex flex-wrap align-center ga-2 mb-3">
            <div class="address-search-bar flex-grow-1">
                <v-text-field
                    v-model="addressInput"
                    placeholder="Gõ địa chỉ chi tiết để tìm kiếm tự động trên bản đồ..."
                    prepend-inner-icon="mdi-map-search-outline"
                    :loading="searching"
                    :readonly="readonly"
                    variant="outlined"
                    density="compact"
                    hide-details
                    clearable
                    @update:model-value="onAddressInput"
                    @keyup.enter="triggerSearchNow"
                />

                <!-- Dropdown gợi ý địa chỉ tự động khi gõ -->
                <v-list
                    v-if="searchResults.length > 0"
                    density="compact"
                    class="search-results-dropdown rounded-lg border elevation-4"
                >
                    <v-list-item
                        v-for="(item, idx) in searchResults"
                        :key="idx"
                        prepend-icon="mdi-map-marker-outline"
                        :title="item.display_name"
                        @click="selectSearchResult(item)"
                    />
                </v-list>
            </div>
        </div>

        <!-- Bản đồ thống nhất: hiển thị và chỉnh sửa đồng thời Điểm (Marker) & Vùng (Polygon) -->
        <editPolygon
            ref="unifiedMapRef"
            :model-value="geojson"
            :lat="lat"
            :lng="lng"
            :readonly="readonly"
            @update:model-value="emit('update:geojson', $event)"
            @update:lat="emit('update:lat', $event)"
            @update:lng="emit('update:lng', $event)"
        />
    </v-card>
</template>

<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import editPolygon from '@/components/map/editPolygon.vue';

const props = defineProps({
    title: { type: String, default: 'Thông tin vị trí & Bản đồ' },
    address: { type: String, default: '' },
    lat: { type: [Number, String], default: null },
    lng: { type: [Number, String], default: null },
    geojson: { type: [Object, Array, String], default: null },
    readonly: { type: Boolean, default: false },
});

const emit = defineEmits(['update:address', 'update:lat', 'update:lng', 'update:geojson']);

const addressInput = ref(props.address || '');
const searching = ref(false);
const searchResults = ref([]);
const unifiedMapRef = ref(null);

let debounceTimer = null;
let abortController = null;
let skipNextSearch = false;

watch(
    () => props.address,
    (val) => {
        if (val !== addressInput.value) {
            skipNextSearch = true;
            addressInput.value = val || '';
        }
    }
);

function onAddressInput(val) {
    const text = val || '';
    emit('update:address', text);

    if (skipNextSearch) {
        skipNextSearch = false;
        return;
    }

    if (debounceTimer) clearTimeout(debounceTimer);
    if (text.trim().length < 3) {
        searchResults.value = [];
        return;
    }

    debounceTimer = setTimeout(() => {
        searchAddress(text.trim(), false);
    }, 400);
}

function triggerSearchNow() {
    if (debounceTimer) clearTimeout(debounceTimer);
    const q = (addressInput.value || '').trim();
    if (q.length >= 2) {
        searchAddress(q, true);
    }
}

async function searchAddress(q, autoSelectFirst = false) {
    if (abortController) abortController.abort();
    abortController = new AbortController();

    searching.value = true;
    try {
        const url = `https://nominatim.openstreetmap.org/search?format=json&countrycodes=vn&limit=6&q=${encodeURIComponent(q)}`;
        const res = await fetch(url, {
            headers: { Accept: 'application/json' },
            signal: abortController.signal,
        });
        const data = await res.json();

        if (!Array.isArray(data) || data.length === 0) {
            searchResults.value = [];
            return;
        }

        if (autoSelectFirst && data.length === 1) {
            selectSearchResult(data[0]);
        } else {
            searchResults.value = data;
        }
    } catch {
        // Ignore aborted or network errors
    } finally {
        searching.value = false;
    }
}

function selectSearchResult(item) {
    const lat = Number(Number(item.lat).toFixed(6));
    const lng = Number(Number(item.lon).toFixed(6));
    searchResults.value = [];

    skipNextSearch = true;
    addressInput.value = item.display_name || addressInput.value;
    emit('update:address', addressInput.value);
    emit('update:lat', lat);
    emit('update:lng', lng);

    if (unifiedMapRef.value?.panTo) {
        unifiedMapRef.value.panTo(lng, lat, 15);
    }
}

onBeforeUnmount(() => {
    if (debounceTimer) clearTimeout(debounceTimer);
    if (abortController) abortController.abort();
});
</script>

<style scoped>
.location-card {
    border-color: #d5e0ee;
}

.address-search-bar {
    position: relative;
    min-width: 260px;
}

.search-results-dropdown {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    z-index: 50;
    max-height: 240px;
    overflow-y: auto;
    background: #ffffff;
}
</style>
