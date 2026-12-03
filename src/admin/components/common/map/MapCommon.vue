<template>
    <div
        ref="containerEl"
        class="map-common-container"
        :class="{ 'is-fullscreen': isFullscreen }"
        :style="{ height: isFullscreen ? '100vh' : height }"
    >
        <!-- Canvas bản đồ OpenLayers -->
        <div ref="mapTargetEl" class="map-common-canvas" />

        <!-- Bộ lọc đơn vị hành chính -->
        <MapAdminFilter
            v-if="showAdminFilter"
            :units="adminUnits"
            :selected-code="selectedAdminCode"
            :loading="adminFilterLoading"
            @update:selected-code="$emit('update:selectedAdminCode', $event)"
            @change="$emit('admin-change', $event)"
        />

        <!-- Menu bên trái -->
        <MapMenuLeft
            v-if="showMenuLeft"
            :title="menuLeftTitle"
            :width="menuLeftWidth"
            :model-value="menuLeftOpen"
            @update:model-value="$emit('update:menuLeftOpen', $event)"
        >
            <slot name="menu-left" />
        </MapMenuLeft>

        <!-- Bộ điều khiển bản đồ (Zoom, Lớp dữ liệu: Hành chính Vietmap & Vệ tinh, Toàn màn hình) -->
        <MapControls
            v-if="showControls"
            :base-layer="baseLayer"
            :data-layers="dataLayers"
            :is-fullscreen="isFullscreen"
            @zoom-in="$emit('zoom-in')"
            @zoom-out="$emit('zoom-out')"
            @reset-center="$emit('reset-center')"
            @update:base-layer="$emit('update:baseLayer', $event)"
            @toggle-layer="$emit('toggle-layer', $event)"
            @toggle-fullscreen="$emit('toggle-fullscreen')"
        />

        <!-- Chú thích bản đồ -->
        <MapLegend
            v-if="showLegend"
            :title="legendTitle"
            :items="legendItems"
        />

        <!-- Dialog thông tin chi tiết bên phải -->
        <MapDetailDialog
            v-if="showDetailDialog"
            :visible="detailVisible"
            :title="detailTitle"
            :items="detailItems"
            :detail="detailObject"
            :active-id="activeFeatureId"
            @update:visible="$emit('update:detailVisible', $event)"
            @select-item="$emit('select-detail-item', $event)"
            @close="$emit('close-detail')"
        />

        <!-- Popup thông tin khi click Polygon / Polyline / Marker -->
        <MapPopup
            v-show="showPopup && Boolean(popupData)"
            ref="popupComp"
            :data="popupData"
            @close="$emit('close-popup')"
            @view-more="$emit('popup-view-more', $event)"
        />

        <!-- Slot bổ sung nếu cần -->
        <slot />
    </div>
</template>

<script>
import 'ol/ol.css';
import MapControls from './MapControls.vue';
import MapLegend from './MapLegend.vue';
import MapMenuLeft from './MapMenuLeft.vue';
import MapDetailDialog from './MapDetailDialog.vue';
import MapAdminFilter from './MapAdminFilter.vue';
import MapPopup from './MapPopup.vue';

export default {
    name: 'MapCommon',
    components: {
        MapControls,
        MapLegend,
        MapMenuLeft,
        MapDetailDialog,
        MapAdminFilter,
        MapPopup,
    },
    props: {
        height: {
            type: String,
            default: 'calc(100vh - 110px)',
        },
        baseLayer: {
            type: String,
            default: 'vietmap',
        },
        isFullscreen: {
            type: Boolean,
            default: false,
        },
        // Flags bật/tắt các component bổ trợ
        showControls: {
            type: Boolean,
            default: true,
        },
        showLegend: {
            type: Boolean,
            default: false,
        },
        showMenuLeft: {
            type: Boolean,
            default: false,
        },
        showDetailDialog: {
            type: Boolean,
            default: false,
        },
        showAdminFilter: {
            type: Boolean,
            default: false,
        },
        showPopup: {
            type: Boolean,
            default: true,
        },
        // Đối số truyền vào cho các component bổ trợ
        dataLayers: {
            type: Array,
            default: () => [],
        },
        legendTitle: {
            type: String,
            default: 'Chú thích',
        },
        legendItems: {
            type: Array,
            default: () => [],
        },
        menuLeftTitle: {
            type: String,
            default: 'Danh mục bản đồ',
        },
        menuLeftWidth: {
            type: String,
            default: '300px',
        },
        menuLeftOpen: {
            type: Boolean,
            default: true,
        },
        detailVisible: {
            type: Boolean,
            default: false,
        },
        detailTitle: {
            type: String,
            default: 'Danh sách đối tượng',
        },
        detailItems: {
            type: Array,
            default: () => [],
        },
        detailObject: {
            type: Object,
            default: null,
        },
        activeFeatureId: {
            type: [String, Number],
            default: null,
        },
        adminUnits: {
            type: Array,
            default: () => [],
        },
        selectedAdminCode: {
            type: [String, Number],
            default: null,
        },
        adminFilterLoading: {
            type: Boolean,
            default: false,
        },
        popupData: {
            type: Object,
            default: null,
        },
    },
    emits: [
        'zoom-in',
        'zoom-out',
        'reset-center',
        'update:baseLayer',
        'toggle-layer',
        'toggle-fullscreen',
        'update:menuLeftOpen',
        'update:detailVisible',
        'select-detail-item',
        'close-detail',
        'update:selectedAdminCode',
        'admin-change',
        'close-popup',
        'popup-view-more',
    ],
    methods: {
        getMapTarget() {
            return this.$refs.mapTargetEl;
        },
        getContainerEl() {
            return this.$refs.containerEl;
        },
        getPopupElement() {
            return this.$refs.popupComp ? this.$refs.popupComp.getElement() : null;
        },
    },
};
</script>

<style scoped>
.map-common-container {
    position: relative;
    width: 100%;
    min-height: 460px;
    border-radius: 0;
    overflow: hidden;
    background: #eef2f6;
    border: none;
}

.map-common-container.is-fullscreen {
    position: fixed;
    inset: 0;
    z-index: 2500;
    border-radius: 0;
    border: none;
}

.map-common-canvas {
    width: 100%;
    height: 100%;
}
</style>
