<template>
    <div class="tong-quan-ban-do-page">
        <MapCommon
            ref="mapCommon"
            height="calc(100vh - 64px)"
            :base-layer="baseLayer"
            :is-fullscreen="isFullscreen"
            :show-controls="true"
            :show-legend="true"
            :show-menu-left="false"
            :show-detail-dialog="true"
            :show-admin-filter="mapConfig.showAdminFilter"
            :show-popup="true"
            :data-layers="dataLayers"
            :legend-items="legendItems"
            menu-left-title="Tổng quan bản đồ"
            :menu-left-open="menuLeftOpen"
            :detail-visible="detailVisible"
            :detail-title="detailTitle"
            :detail-items="filteredDetailItems"
            :detail-object="detailObject"
            :active-feature-id="activeFeatureId"
            :admin-units="adminUnits"
            :selected-admin-code="selectedAdminCode"
            :admin-filter-loading="adminFilterLoading"
            :popup-data="popupData"
            @zoom-in="zoomIn"
            @zoom-out="zoomOut"
            @reset-center="resetZoomCenter"
            @update:base-layer="baseLayer = $event"
            @toggle-layer="handleToggleLayer"
            @toggle-fullscreen="toggleFullscreen"
            @update:menu-left-open="menuLeftOpen = $event"
            @update:detail-visible="detailVisible = $event"
            @select-detail-item="handleSelectDetailItem"
            @update:selected-admin-code="selectedAdminCode = $event"
            @admin-change="handleAdminFilterChange"
            @close-popup="closePopup"
            @popup-view-more="handlePopupViewMore"
        >
            <template #menu-left>
                <v-text-field
                    v-model="searchKeyword"
                    placeholder="Tìm đối tượng trên bản đồ..."
                    prepend-inner-icon="mdi-magnify"
                    density="compact"
                    variant="outlined"
                    hide-details
                    clearable
                    class="mb-3"
                />

                <div class="text-caption font-weight-bold text-uppercase text-medium-emphasis mb-1">
                    Lớp dữ liệu hiển thị
                </div>
                <div v-for="layer in dataLayers" :key="layer.key" class="d-flex align-center">
                    <v-checkbox
                        :model-value="layer.visible"
                        :label="layer.label"
                        density="compact"
                        color="primary"
                        hide-details
                        @update:model-value="handleToggleLayer({ key: layer.key, visible: Boolean($event) })"
                    />
                </div>

                <v-divider class="my-3" />

                <v-btn
                    block
                    size="small"
                    color="primary"
                    variant="tonal"
                    :prepend-icon="detailVisible ? 'mdi-eye-off-outline' : 'mdi-format-list-bulleted'"
                    @click="detailVisible = !detailVisible"
                >
                    {{ detailVisible ? 'Ẩn danh sách chi tiết' : `Xem danh sách (${filteredDetailItems.length})` }}
                </v-btn>
            </template>
        </MapCommon>
    </div>
</template>

<script>
import MapCommon from '@/components/common/map/MapCommon.vue';
import layerBase from './layerBase';

export default {
    name: 'TongQuanBanDoView',
    components: {
        MapCommon,
    },
    mixins: [layerBase],
};
</script>

<style scoped>
.tong-quan-ban-do-page {
    margin: -16px;
    width: calc(100% + 32px);
    height: calc(100vh - 64px);
}
</style>
