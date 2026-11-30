<template>
    <div ref="popupEl" class="map-ol-popup">
        <v-card v-if="data" rounded="lg" elevation="5" width="270" class="map-popup-card">
            <div class="map-popup-header">
                <span class="text-subtitle-2 font-weight-bold text-truncate">
                    {{ data.title || 'Thông tin đối tượng' }}
                </span>
                <v-btn icon="mdi-close" size="x-small" variant="text" @click="$emit('close')" />
            </div>

            <v-divider />

            <div class="map-popup-body">
                <v-img
                    v-if="data.image"
                    :src="data.image"
                    height="100"
                    cover
                    rounded="md"
                    class="mb-2 bg-grey-lighten-3"
                />
                <div v-if="data.subtitle" class="text-caption text-primary font-weight-medium mb-1">
                    {{ data.subtitle }}
                </div>
                <div class="text-caption text-medium-emphasis map-popup-desc">
                    {{ data.description || 'Không có mô tả.' }}
                </div>
                <div v-if="data.coordText" class="text-caption text-disabled mt-1">
                    <v-icon icon="mdi-crosshairs-gps" size="13" class="mr-1" />
                    {{ data.coordText }}
                </div>
            </div>

            <div v-if="!data.hideViewMore" class="map-popup-actions">
                <v-btn
                    size="x-small"
                    color="primary"
                    variant="tonal"
                    append-icon="mdi-arrow-right"
                    @click="$emit('view-more', data)"
                >
                    Xem thêm
                </v-btn>
            </div>
        </v-card>
    </div>
</template>

<script>
export default {
    name: 'MapPopup',
    props: {
        data: {
            type: Object,
            default: null,
        },
    },
    emits: ['close', 'view-more'],
    methods: {
        getElement() {
            return this.$refs.popupEl;
        },
    },
};
</script>

<style scoped>
.map-ol-popup {
    position: relative;
    pointer-events: auto;
}

.map-ol-popup::after {
    content: '';
    position: absolute;
    left: 50%;
    bottom: -7px;
    transform: translateX(-50%);
    width: 0;
    height: 0;
    border-left: 7px solid transparent;
    border-right: 7px solid transparent;
    border-top: 7px solid #ffffff;
    filter: drop-shadow(0 2px 2px rgba(15, 23, 42, 0.12));
}

.map-popup-card {
    background: rgba(255, 255, 255, 0.98);
    border: 1px solid rgba(15, 23, 42, 0.1);
}

.map-popup-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 10px;
}

.map-popup-body {
    padding: 8px 10px;
}

.map-popup-desc {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.4;
}

.map-popup-actions {
    display: flex;
    justify-content: flex-end;
    padding: 0 10px 8px;
}
</style>
