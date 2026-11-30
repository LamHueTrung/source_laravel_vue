<template>
    <div class="map-legend-box" :class="{ 'is-collapsed': collapsed }">
        <!-- Khi thu gọn: chỉ hiển thị nút icon gọn -->
        <v-btn
            v-if="collapsed"
            icon="mdi-map-legend"
            size="small"
            color="white"
            elevation="3"
            class="map-legend-icon-btn"
            :title="`Mở ${title.toLowerCase()}`"
            @click="collapsed = false"
        >
            <v-icon icon="mdi-map-legend" color="primary" size="20" />
        </v-btn>

        <!-- Khi mở rộng: hiển thị đầy đủ bảng chú thích -->
        <div v-else class="map-legend-card">
            <button type="button" class="map-legend-header" @click="collapsed = true">
                <div class="d-flex align-center ga-2">
                    <v-icon icon="mdi-map-legend" size="18" color="primary" />
                    <span class="text-caption font-weight-bold text-uppercase">{{ title }}</span>
                </div>
                <v-icon icon="mdi-chevron-down" size="18" class="map-legend-chevron" />
            </button>

            <div class="map-legend-body">
                <div v-if="!items || items.length === 0" class="text-caption text-medium-emphasis">
                    Chưa có chú thích
                </div>
                <div v-for="(item, idx) in items" :key="item.key || idx" class="map-legend-item">
                    <span
                        v-if="item.type === 'line'"
                        class="legend-symbol-line"
                        :style="{
                            borderTopColor: item.color || '#1976D2',
                            borderTopStyle: item.dashed ? 'dashed' : 'solid',
                        }"
                    />
                    <span
                        v-else-if="item.type === 'polygon'"
                        class="legend-symbol-polygon"
                        :style="{
                            backgroundColor: item.fillColor || 'rgba(21, 128, 61, 0.15)',
                            borderColor: item.color || '#15803D',
                        }"
                    />
                    <span
                        v-else
                        class="legend-symbol-point"
                        :style="{ backgroundColor: item.color || '#DC2626' }"
                    />
                    <span class="map-legend-label">{{ item.label }}</span>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: 'MapLegend',
    props: {
        title: {
            type: String,
            default: 'Chú thích',
        },
        items: {
            type: Array,
            default: () => [],
        },
        defaultCollapsed: {
            type: Boolean,
            default: false,
        },
    },
    data() {
        return {
            collapsed: this.defaultCollapsed,
        };
    },
};
</script>

<style scoped>
.map-legend-box {
    position: absolute;
    bottom: 14px;
    left: 14px;
    z-index: 20;
}

.map-legend-icon-btn {
    border: 1px solid rgba(15, 23, 42, 0.1);
    border-radius: 10px !important;
}

.map-legend-card {
    min-width: 190px;
    max-width: 250px;
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(15, 23, 42, 0.08);
    border-radius: 12px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.12);
    overflow: hidden;
}

.map-legend-header {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 9px 12px;
    background: transparent;
    border: none;
    cursor: pointer;
    user-select: none;
    color: #1e293b;
    transition: background-color 0.15s ease;
}

.map-legend-header:hover {
    background: rgba(25, 118, 210, 0.05);
}

.map-legend-chevron {
    color: #64748b;
}

.map-legend-body {
    padding: 8px 12px 11px;
    display: flex;
    flex-direction: column;
    gap: 7px;
    border-top: 1px solid rgba(15, 23, 42, 0.06);
}

.map-legend-item {
    display: flex;
    align-items: center;
    gap: 9px;
}

.map-legend-label {
    font-size: 12px;
    line-height: 1.3;
    color: #334155;
}

.legend-symbol-point {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 2px solid #fff;
    box-shadow: 0 0 0 1px rgba(15, 23, 42, 0.25);
    flex-shrink: 0;
}

.legend-symbol-line {
    width: 18px;
    height: 0;
    border-top-width: 3px;
    border-radius: 2px;
    flex-shrink: 0;
}

.legend-symbol-polygon {
    width: 16px;
    height: 12px;
    border-radius: 3px;
    border: 2px solid;
    flex-shrink: 0;
}
</style>
