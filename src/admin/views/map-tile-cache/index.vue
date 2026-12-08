<template>
    <div class="d-flex flex-column ga-4">
        <v-row dense>
            <v-col cols="12" md="4">
                <v-card class="rounded-lg elevation-1 pa-4">
                    <div class="text-caption text-medium-emphasis">Tổng số lớp bản đồ</div>
                    <div class="text-h5 font-weight-bold text-primary mt-1">{{ summary.total_layers }}</div>
                </v-card>
            </v-col>
            <v-col cols="12" md="4">
                <v-card class="rounded-lg elevation-1 pa-4">
                    <div class="text-caption text-medium-emphasis">Tổng số tile PNG đã cache</div>
                    <div class="text-h5 font-weight-bold text-success mt-1">{{ summary.total_tiles.toLocaleString() }}</div>
                </v-card>
            </v-col>
            <v-col cols="12" md="4">
                <v-card class="rounded-lg elevation-1 pa-4">
                    <div class="text-caption text-medium-emphasis">Tổng dung lượng ổ đĩa</div>
                    <div class="text-h5 font-weight-bold text-info mt-1">{{ summary.total_size_human }}</div>
                </v-card>
            </v-col>
        </v-row>

        <v-card class="rounded-lg elevation-1 pa-4">
            <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
                <div>
                    <h2 class="text-h6 font-weight-bold">Quản lý Cache Tile bản đồ</h2>
                    <div class="text-body-2 text-medium-emphasis">
                        Sinh trước (Pre-cache) và quản lý dung lượng ảnh tile PNG 256×256 cho các lớp bản đồ trong hệ thống
                    </div>
                </div>
                <div class="d-flex ga-2">
                    <v-btn
                        variant="tonal"
                        color="primary"
                        prepend-icon="mdi-refresh"
                        :loading="loading"
                        @click="loadData"
                    >
                        Làm mới
                    </v-btn>
                    <v-btn
                        v-if="auth.hasPermission('map_tile_cache.delete')"
                        variant="tonal"
                        color="error"
                        prepend-icon="mdi-delete-sweep-outline"
                        @click="handleClearCache('all', 'tất cả các lớp bản đồ')"
                    >
                        Xóa toàn bộ cache
                    </v-btn>
                </div>
            </div>

            <v-data-table
                :headers="headers"
                :items="layers"
                :loading="loading"
                hide-default-footer
                density="comfortable"
                class="border rounded"
            >
                <template #item.key="{ item }">
                    <code class="text-primary">{{ item.key }}</code>
                </template>

                <template #item.zoom_range="{ item }">
                    <v-chip size="small" variant="tonal" color="info">
                        Z{{ item.default_min_zoom }} → Z{{ item.default_max_zoom }}
                    </v-chip>
                </template>

                <template #item.tile_count="{ item }">
                    <strong>{{ item.tile_count.toLocaleString() }}</strong>
                </template>

                <template #item.last_updated="{ item }">
                    <div v-if="getLayerStatus(item.key)?.status === 'running'" class="py-1" style="min-width: 190px">
                        <div class="d-flex justify-space-between text-caption mb-1">
                            <span class="text-primary font-weight-medium">Đang sinh nền...</span>
                            <strong>{{ getLayerStatus(item.key)?.percent || 0 }}%</strong>
                        </div>
                        <v-progress-linear
                            :model-value="getLayerStatus(item.key)?.percent || 0"
                            color="primary"
                            height="6"
                            rounded
                            striped
                        />
                        <div class="text-caption text-medium-emphasis mt-1 text-truncate" :title="getLayerStatus(item.key)?.message">
                            {{ getLayerStatus(item.key)?.processed || 0 }} / {{ getLayerStatus(item.key)?.total || 0 }} tile
                        </div>
                    </div>
                    <span v-else>{{ item.last_updated || 'Chưa có cache' }}</span>
                </template>

                <template #item.actions="{ item }">
                    <div class="d-flex justify-end ga-1">
                        <v-btn
                            v-if="auth.hasPermission('map_tile_cache.update') && getLayerStatus(item.key)?.status === 'running'"
                            size="small"
                            color="warning"
                            variant="tonal"
                            prepend-icon="mdi-stop-circle-outline"
                            @click="handleCancelPrecache(item.key)"
                        >
                            Hủy
                        </v-btn>
                        <v-btn
                            v-else-if="auth.hasPermission('map_tile_cache.update')"
                            size="small"
                            color="primary"
                            variant="tonal"
                            prepend-icon="mdi-cached"
                            @click="openPrecacheDialog(item)"
                        >
                            Sinh cache
                        </v-btn>
                        <v-btn
                            v-if="auth.hasPermission('map_tile_cache.delete')"
                            icon="mdi-delete-outline"
                            size="small"
                            variant="text"
                            color="error"
                            title="Xóa cache lớp này"
                            @click="handleClearCache(item.key, item.label)"
                        />
                    </div>
                </template>
            </v-data-table>
        </v-card>

        <v-dialog v-model="precacheDialog" max-width="480" persistent>
            <v-card class="rounded-lg pa-2">
                <v-card-title class="text-h6 font-weight-bold">
                    Sinh cache trước: {{ activeLayer?.label }}
                </v-card-title>
                <v-card-text>
                    <v-row dense>
                        <v-col cols="12">
                            <v-text-field
                                v-model="precacheForm.province_code"
                                label="Mã tỉnh (ProvinceCode)"
                                variant="outlined"
                                density="compact"
                                hint="Mặc định 86 (Vĩnh Long)"
                                persistent-hint
                            />
                        </v-col>
                        <v-col cols="6" class="mt-2">
                            <v-text-field
                                v-model.number="precacheForm.min_zoom"
                                type="number"
                                label="Min Zoom"
                                variant="outlined"
                                density="compact"
                                min="0"
                                max="16"
                            />
                        </v-col>
                        <v-col cols="6" class="mt-2">
                            <v-text-field
                                v-model.number="precacheForm.max_zoom"
                                type="number"
                                label="Max Zoom"
                                variant="outlined"
                                density="compact"
                                min="0"
                                max="16"
                            />
                        </v-col>
                        <v-col cols="12">
                            <v-checkbox
                                v-model="precacheForm.clear"
                                label="Xóa cache cũ trước khi sinh lại"
                                color="primary"
                                density="compact"
                                hide-details
                            />
                        </v-col>
                    </v-row>
                </v-card-text>
                <v-card-actions class="justify-end ga-2 pa-4 pt-0">
                    <v-btn variant="text" :disabled="precaching" @click="precacheDialog = false">
                        Hủy
                    </v-btn>
                    <v-btn color="primary" :loading="precaching" @click="submitPrecache">
                        Bắt đầu sinh cache
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';
import { modal, showRequestError, showSuccess } from '@/utils/swal';

const auth = useAuthStore();
const loading = ref(false);
const precaching = ref(false);
const precacheDialog = ref(false);
const activeLayer = ref(null);
const layers = ref([]);
const precacheStatuses = ref({});
let pollTimer = null;

const summary = reactive({
    total_layers: 0,
    total_tiles: 0,
    total_size_human: '0 B',
});

const precacheForm = reactive({
    province_code: '86',
    min_zoom: 8,
    max_zoom: 13,
    clear: true,
});

const headers = [
    { title: 'Tên lớp bản đồ', key: 'label' },
    { title: 'Mã lớp', key: 'key', width: 170 },
    { title: 'Zoom mặc định', key: 'zoom_range', width: 140 },
    { title: 'Số tile đã cache', key: 'tile_count', width: 150 },
    { title: 'Dung lượng', key: 'size_human', width: 120 },
    { title: 'Cập nhật lần cuối', key: 'last_updated', width: 180 },
    { title: 'Thao tác', key: 'actions', sortable: false, align: 'end', width: 170 },
];

const getLayerStatus = (layerKey) => precacheStatuses.value?.[layerKey] || null;

const stopPolling = () => {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};

const hasAnyRunning = (statusMap) =>
    Object.values(statusMap || {}).some((s) => s && s.status === 'running');

const pollStatuses = async () => {
    try {
        const wasRunning = hasAnyRunning(precacheStatuses.value);
        const { data } = await api.get('/map-tile-cache/status');
        const nextMap = data?.data || {};
        precacheStatuses.value = nextMap;

        const stillRunning = hasAnyRunning(nextMap);
        if (!stillRunning) {
            stopPolling();
            if (wasRunning) {
                loadData();
            }
        }
    } catch {
        // Bỏ qua lỗi mạng tạm thời khi polling
    }
};

const ensurePolling = () => {
    if (pollTimer) return;
    if (hasAnyRunning(precacheStatuses.value)) {
        pollTimer = setInterval(pollStatuses, 2000);
    }
};

const loadData = async () => {
    loading.value = true;
    try {
        const { data } = await api.get('/map-tile-cache');
        const res = data.data || {};
        layers.value = res.layers || [];
        summary.total_layers = res.summary?.total_layers || 0;
        summary.total_tiles = res.summary?.total_tiles || 0;
        summary.total_size_human = res.summary?.total_size_human || '0 B';

        const nextStatuses = {};
        for (const l of layers.value) {
            if (l.precache_status) {
                nextStatuses[l.key] = l.precache_status;
            }
        }
        precacheStatuses.value = nextStatuses;
        ensurePolling();
    } catch (error) {
        showRequestError(error, 'Không thể tải thông tin cache bản đồ.');
    } finally {
        loading.value = false;
    }
};

const handleCancelPrecache = async (layerKey) => {
    try {
        const { data } = await api.post('/map-tile-cache/cancel', { layer: layerKey });
        showSuccess(data.message || 'Đã gửi yêu cầu hủy.');
        await pollStatuses();
    } catch (error) {
        showRequestError(error, 'Không thể hủy tiến trình sinh cache.');
    }
};

onBeforeUnmount(stopPolling);

const openPrecacheDialog = (layer) => {
    activeLayer.value = layer;
    precacheForm.min_zoom = layer.default_min_zoom ?? 8;
    precacheForm.max_zoom = Math.min(layer.default_max_zoom ?? 13, 13);
    precacheForm.clear = true;
    precacheDialog.value = true;
};

const submitPrecache = async () => {
    if (!activeLayer.value) return;
    precaching.value = true;
    try {
        const { data } = await api.post('/map-tile-cache/precache', {
            layer: activeLayer.value.key,
            province_code: precacheForm.province_code,
            min_zoom: precacheForm.min_zoom,
            max_zoom: precacheForm.max_zoom,
            clear: precacheForm.clear,
        });
        precacheDialog.value = false;
        showSuccess(data.message || 'Đã khởi chạy sinh cache tile chạy nền.');
        if (data?.data?.layer) {
            precacheStatuses.value = {
                ...precacheStatuses.value,
                [data.data.layer]: data.data,
            };
            ensurePolling();
        } else {
            loadData();
        }
    } catch (error) {
        showRequestError(error, 'Không thể sinh cache tile.');
    } finally {
        precaching.value = false;
    }
};

const handleClearCache = async (layerKey, label) => {
    const res = await modal({
        icon: 'question',
        title: 'Xác nhận xóa cache',
        text: `Bạn có chắc muốn xóa toàn bộ tile cache của ${label}?`,
        confirmButtonText: 'Xóa cache',
    });
    if (!res?.isConfirmed) return;

    try {
        const { data } = await api.delete(`/map-tile-cache/${layerKey}`);
        showSuccess(data.message || 'Đã xóa cache thành công.');
        loadData();
    } catch (error) {
        showRequestError(error, 'Không thể xóa cache.');
    }
};

onMounted(() => {
    loadData();
});
</script>
