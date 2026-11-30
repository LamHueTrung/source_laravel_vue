<template>
    <div class="icon-picker-field">
        <v-text-field
            :model-value="modelValue"
            :prepend-inner-icon="modelValue || 'mdi-view-grid-outline'"
            :placeholder="placeholder"
            :disabled="disabled"
            :readonly="readonly"
            variant="outlined"
            density="comfortable"
            hide-details="auto"
            @update:model-value="$emit('update:modelValue', $event)"
        >
            <template #append-inner>
                <v-btn
                    icon="mdi-apps"
                    size="small"
                    variant="text"
                    color="primary"
                    title="Chọn icon"
                    :disabled="disabled || readonly"
                    @click="openDialog"
                />
            </template>
        </v-text-field>

        <v-dialog v-model="dialogOpen" max-width="760" scrollable>
            <v-card rounded="lg">
                <v-card-title class="d-flex align-center justify-space-between px-5 py-3 border-b">
                    <div class="d-flex align-center ga-2">
                        <v-icon icon="mdi-apps" color="primary" />
                        <span class="text-subtitle-1 font-weight-bold">Chọn biểu tượng (MDI Icon)</span>
                        <v-chip size="x-small" color="primary" variant="tonal">
                            {{ filteredIcons.length }} / {{ COMMON_ICONS.length }}
                        </v-chip>
                    </div>
                    <v-btn icon="mdi-close" size="small" variant="text" @click="dialogOpen = false" />
                </v-card-title>

                <div class="px-5 pt-4 pb-2">
                    <v-text-field
                        v-model="search"
                        placeholder="Tìm icon theo tên (VD: map, user, chart, sprout, shield...)"
                        prepend-inner-icon="mdi-magnify"
                        variant="outlined"
                        density="compact"
                        hide-details
                        clearable
                        autofocus
                    />
                </div>

                <v-card-text class="px-5 py-3" style="max-height: 440px">
                    <div v-if="filteredIcons.length === 0" class="text-center py-10 text-medium-emphasis text-body-2">
                        Không tìm thấy icon phù hợp với "{{ search }}".
                    </div>

                    <div v-else class="icon-grid">
                        <button
                            v-for="iconName in filteredIcons"
                            :key="iconName"
                            type="button"
                            class="icon-grid-item"
                            :class="{ 'is-selected': modelValue === iconName }"
                            :title="iconName"
                            @click="selectIcon(iconName)"
                        >
                            <v-icon :icon="iconName" size="24" :color="modelValue === iconName ? 'primary' : 'grey-darken-3'" />
                            <span class="icon-grid-label">{{ iconName.replace('mdi-', '') }}</span>
                        </button>
                    </div>
                </v-card-text>

                <v-card-actions class="px-5 py-3 border-t justify-space-between">
                    <div class="d-flex align-center ga-2 text-caption text-medium-emphasis">
                        <span>Đang chọn:</span>
                        <v-chip v-if="modelValue" size="small" color="primary" variant="tonal" :prepend-icon="modelValue">
                            {{ modelValue }}
                        </v-chip>
                        <span v-else>Chưa chọn</span>
                    </div>
                    <v-btn variant="tonal" color="secondary" @click="dialogOpen = false">Đóng</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    placeholder: {
        type: String,
        default: 'mdi-view-grid-outline',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    readonly: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const dialogOpen = ref(false);
const search = ref('');

// ~240 icon MDI thông dụng (Hệ thống, Bản đồ GIS, Nông nghiệp, Quản trị, Dữ liệu, Báo cáo...)
const COMMON_ICONS = [
    // Điều hướng & Bố cục
    'mdi-view-dashboard', 'mdi-view-dashboard-outline', 'mdi-view-grid', 'mdi-view-grid-outline',
    'mdi-view-list', 'mdi-view-list-outline', 'mdi-view-module', 'mdi-view-module-outline',
    'mdi-home', 'mdi-home-outline', 'mdi-menu', 'mdi-apps', 'mdi-widgets', 'mdi-widgets-outline',
    'mdi-sitemap', 'mdi-sitemap-outline', 'mdi-layers', 'mdi-layers-outline',
    'mdi-folder', 'mdi-folder-outline', 'mdi-folder-open-outline', 'mdi-folder-cog-outline',
    'mdi-tab', 'mdi-dock-left', 'mdi-dock-right', 'mdi-window-maximize',

    // Bản đồ & GIS
    'mdi-map', 'mdi-map-outline', 'mdi-map-marker', 'mdi-map-marker-outline',
    'mdi-map-marker-radius', 'mdi-map-marker-radius-outline', 'mdi-map-marker-multiple',
    'mdi-map-marker-path', 'mdi-map-marker-check', 'mdi-map-search', 'mdi-map-search-outline',
    'mdi-map-legend', 'mdi-earth', 'mdi-globe-model', 'mdi-compass', 'mdi-compass-outline',
    'mdi-crosshairs-gps', 'mdi-navigation', 'mdi-navigation-outline', 'mdi-routes',
    'mdi-vector-polygon', 'mdi-vector-polyline', 'mdi-vector-point', 'mdi-vector-square',
    'mdi-satellite-variant', 'mdi-radar', 'mdi-pin', 'mdi-pin-outline',

    // Nông nghiệp, Môi trường & Sản xuất
    'mdi-sprout', 'mdi-sprout-outline', 'mdi-leaf', 'mdi-tree', 'mdi-tree-outline',
    'mdi-flower', 'mdi-flower-outline', 'mdi-barley', 'mdi-corn', 'mdi-fruit-citrus',
    'mdi-tractor', 'mdi-barn', 'mdi-greenhouse', 'mdi-water', 'mdi-water-outline',
    'mdi-water-pump', 'mdi-waves', 'mdi-weather-sunny', 'mdi-weather-cloudy',
    'mdi-weather-rainy', 'mdi-thermometer', 'mdi-factory', 'mdi-warehouse',
    'mdi-silo', 'mdi-fish', 'mdi-cow', 'mdi-bee',

    // Người dùng, Vai trò & Bảo mật
    'mdi-account', 'mdi-account-outline', 'mdi-account-group', 'mdi-account-group-outline',
    'mdi-account-multiple', 'mdi-account-multiple-outline', 'mdi-account-cog', 'mdi-account-cog-outline',
    'mdi-account-key', 'mdi-account-key-outline', 'mdi-account-check', 'mdi-account-check-outline',
    'mdi-account-plus', 'mdi-account-tie', 'mdi-badge-account', 'mdi-card-account-details',
    'mdi-shield', 'mdi-shield-outline', 'mdi-shield-account', 'mdi-shield-account-outline',
    'mdi-shield-check', 'mdi-shield-check-outline', 'mdi-shield-crown', 'mdi-shield-crown-outline',
    'mdi-shield-lock', 'mdi-shield-lock-outline', 'mdi-lock', 'mdi-lock-outline',
    'mdi-key', 'mdi-key-outline', 'mdi-fingerprint', 'mdi-two-factor-authentication',

    // Hệ thống, Cấu hình & Đồng bộ
    'mdi-cog', 'mdi-cog-outline', 'mdi-cogs', 'mdi-tune', 'mdi-tune-variant',
    'mdi-wrench', 'mdi-wrench-outline', 'mdi-hammer-wrench', 'mdi-tools',
    'mdi-sync', 'mdi-sync-circle', 'mdi-autorenew', 'mdi-refresh', 'mdi-update',
    'mdi-cloud-sync', 'mdi-cloud-sync-outline', 'mdi-cloud-upload-outline', 'mdi-cloud-download-outline',
    'mdi-database', 'mdi-database-outline', 'mdi-database-sync', 'mdi-database-cog',
    'mdi-server', 'mdi-server-network', 'mdi-api', 'mdi-webhook', 'mdi-lan',
    'mdi-connection', 'mdi-swap-horizontal', 'mdi-code-tags', 'mdi-code-json',

    // Dữ liệu, Bảng biểu & Báo cáo
    'mdi-chart-bar', 'mdi-chart-line', 'mdi-chart-pie', 'mdi-chart-donut',
    'mdi-chart-areaspline', 'mdi-chart-box', 'mdi-chart-box-outline', 'mdi-chart-timeline-variant',
    'mdi-poll', 'mdi-finance', 'mdi-trending-up', 'mdi-gauge', 'mdi-speedometer',
    'mdi-table', 'mdi-table-large', 'mdi-table-edit', 'mdi-table-search',
    'mdi-file-document', 'mdi-file-document-outline', 'mdi-file-document-multiple-outline',
    'mdi-file-chart', 'mdi-file-chart-outline', 'mdi-file-excel', 'mdi-file-pdf-box',
    'mdi-file-import', 'mdi-file-export', 'mdi-clipboard-text', 'mdi-clipboard-text-outline',
    'mdi-clipboard-check-outline', 'mdi-clipboard-list-outline', 'mdi-book-open-variant',
    'mdi-notebook-outline', 'mdi-newspaper-variant-outline', 'mdi-history',

    // Truy xuất nguồn gốc, QR & Thương mại
    'mdi-qrcode', 'mdi-qrcode-scan', 'mdi-barcode', 'mdi-barcode-scan',
    'mdi-package-variant', 'mdi-package-variant-closed', 'mdi-cube-outline', 'mdi-cube-scan',
    'mdi-truck', 'mdi-truck-outline', 'mdi-truck-delivery-outline', 'mdi-store', 'mdi-store-outline',
    'mdi-shopping', 'mdi-shopping-outline', 'mdi-cart', 'mdi-cart-outline',
    'mdi-tag', 'mdi-tag-outline', 'mdi-tag-multiple-outline', 'mdi-certificate', 'mdi-certificate-outline',
    'mdi-seal', 'mdi-check-decagram', 'mdi-check-decagram-outline', 'mdi-medal-outline',
    'mdi-domain', 'mdi-office-building', 'mdi-office-building-outline', 'mdi-city-variant-outline',

    // Giao tiếp, Thông báo & Thời gian
    'mdi-bell', 'mdi-bell-outline', 'mdi-bell-ring-outline', 'mdi-email', 'mdi-email-outline',
    'mdi-message', 'mdi-message-outline', 'mdi-chat', 'mdi-chat-outline', 'mdi-forum-outline',
    'mdi-phone', 'mdi-phone-outline', 'mdi-bullhorn-outline', 'mdi-calendar', 'mdi-calendar-month',
    'mdi-calendar-clock', 'mdi-clock-outline', 'mdi-timer-outline', 'mdi-alarm',

    // Hành động & Trạng thái
    'mdi-magnify', 'mdi-filter', 'mdi-filter-outline', 'mdi-sort', 'mdi-plus-circle-outline',
    'mdi-pencil', 'mdi-pencil-outline', 'mdi-delete', 'mdi-delete-outline', 'mdi-eye', 'mdi-eye-outline',
    'mdi-check-circle', 'mdi-check-circle-outline', 'mdi-alert', 'mdi-alert-circle-outline',
    'mdi-information', 'mdi-information-outline', 'mdi-help-circle-outline', 'mdi-star', 'mdi-star-outline',
    'mdi-heart', 'mdi-heart-outline', 'mdi-bookmark', 'mdi-bookmark-outline',
    'mdi-camera', 'mdi-camera-outline', 'mdi-image', 'mdi-image-outline', 'mdi-video-outline',
    'mdi-printer', 'mdi-download', 'mdi-upload', 'mdi-share-variant', 'mdi-link-variant',
    'mdi-lightning-bolt', 'mdi-flash', 'mdi-rocket-launch-outline', 'mdi-puzzle-outline',
];

const filteredIcons = computed(() => {
    const kw = (search.value || '').trim().toLowerCase();
    if (!kw) return COMMON_ICONS;
    return COMMON_ICONS.filter((name) => name.toLowerCase().includes(kw));
});

function openDialog() {
    search.value = '';
    dialogOpen.value = true;
}

function selectIcon(iconName) {
    emit('update:modelValue', iconName);
    dialogOpen.value = false;
}
</script>

<style scoped>
.icon-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(108px, 1fr));
    gap: 8px;
}

.icon-grid-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 6px;
    border: 1px solid rgba(15, 23, 42, 0.1);
    border-radius: 8px;
    background: #fff;
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease, transform 0.1s ease;
}

.icon-grid-item:hover {
    border-color: rgba(25, 118, 210, 0.5);
    background: rgba(25, 118, 210, 0.04);
    transform: translateY(-1px);
}

.icon-grid-item.is-selected {
    border-color: #1976d2;
    background: rgba(25, 118, 210, 0.1);
}

.icon-grid-label {
    font-size: 11px;
    line-height: 1.2;
    color: #475569;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
</style>
