<template>
    <div class="map-controls-floating">
        <div class="map-control-group">
            <v-btn
                icon="mdi-plus"
                size="small"
                variant="text"
                color="primary"
                title="Phóng to"
                @click="$emit('zoom-in')"
            />
            <v-divider />
            <v-btn
                icon="mdi-minus"
                size="small"
                variant="text"
                color="primary"
                title="Thu nhỏ"
                @click="$emit('zoom-out')"
            />
            <v-divider />
            <v-btn
                icon="mdi-crosshairs-gps"
                size="small"
                variant="text"
                color="grey-darken-2"
                title="Về tâm mặc định"
                @click="$emit('reset-center')"
            />
        </div>

        <div class="map-control-group">
            <v-menu
                v-model="layerMenuOpen"
                :close-on-content-click="false"
                location="left top"
                content-class="map-layer-menu-content"
            >
                <template #activator="{ props: menuProps }">
                    <v-btn
                        v-bind="menuProps"
                        icon="mdi-layers-outline"
                        size="small"
                        variant="text"
                        :color="layerMenuOpen ? 'primary' : 'grey-darken-2'"
                        title="Lớp dữ liệu"
                    />
                </template>
                <v-card
                    min-width="240"
                    max-width="280"
                    rounded="lg"
                    elevation="0"
                    class="pa-3 map-layer-menu-card"
                >
                    <div class="text-caption font-weight-bold text-uppercase text-medium-emphasis mb-2">
                        Lớp nền mặc định
                    </div>
                    <v-radio-group
                        :model-value="baseLayer"
                        density="compact"
                        hide-details
                        class="mb-2"
                        @update:model-value="$emit('update:baseLayer', $event)"
                    >
                        <v-radio label="Hành chính" value="vietmap" color="primary" />
                        <v-radio label="Vệ tinh" value="satellite" color="primary" />
                    </v-radio-group>

                    <template v-if="dataLayers && dataLayers.length > 0">
                        <v-divider class="my-2" />
                        <div class="text-caption font-weight-bold text-uppercase text-medium-emphasis mb-1">
                            Lớp dữ liệu
                        </div>
                        <div v-for="layer in dataLayers" :key="layer.key" class="d-flex align-center">
                            <v-checkbox
                                :model-value="layer.visible"
                                :label="layer.label"
                                density="compact"
                                color="primary"
                                hide-details
                                @update:model-value="$emit('toggle-layer', { key: layer.key, visible: Boolean($event) })"
                            />
                        </div>
                    </template>
                </v-card>
            </v-menu>

            <v-divider />
            <v-btn
                :icon="isFullscreen ? 'mdi-fullscreen-exit' : 'mdi-fullscreen'"
                size="small"
                variant="text"
                color="grey-darken-2"
                :title="isFullscreen ? 'Thoát toàn màn hình' : 'Toàn màn hình'"
                @click="$emit('toggle-fullscreen')"
            />
        </div>
    </div>
</template>

<script>
export default {
    name: 'MapControls',
    props: {
        baseLayer: {
            type: String,
            default: 'vietmap',
        },
        dataLayers: {
            type: Array,
            default: () => [],
        },
        isFullscreen: {
            type: Boolean,
            default: false,
        },
    },
    emits: ['zoom-in', 'zoom-out', 'reset-center', 'update:baseLayer', 'toggle-layer', 'toggle-fullscreen'],
    data() {
        return {
            layerMenuOpen: false,
        };
    },
};
</script>

<style scoped>
.map-controls-floating {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 20;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.map-control-group {
    display: flex;
    flex-direction: column;
    background: rgba(255, 255, 255, 0.96);
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.14);
    border: 1px solid rgba(15, 23, 42, 0.08);
    overflow: hidden;
}
</style>

<style>
.map-layer-menu-content > .map-layer-menu-card {
    background: rgba(255, 255, 255, 0.98) !important;
    border: 1px solid rgba(15, 23, 42, 0.08);
    box-shadow: 0 10px 28px -6px rgba(15, 23, 42, 0.18), 0 2px 8px rgba(15, 23, 42, 0.08) !important;
}
</style>
