<template>
    <div class="map-menu-left-wrapper" :class="{ 'is-collapsed': !open }">
        <v-card v-show="open" rounded="lg" elevation="4" class="map-menu-left-card" :style="{ width: width }">
            <div class="map-menu-left-header">
                <div class="d-flex align-center ga-2 overflow-hidden">
                    <v-icon icon="mdi-map-search-outline" size="20" color="primary" />
                    <span class="text-subtitle-2 font-weight-bold text-truncate">{{ title }}</span>
                </div>
                <v-btn
                    icon="mdi-chevron-left"
                    size="x-small"
                    variant="text"
                    title="Thu gọn"
                    @click="toggleOpen(false)"
                />
            </div>

            <v-divider />

            <div class="map-menu-left-content">
                <slot />
            </div>
        </v-card>

        <v-btn
            v-if="!open"
            icon="mdi-menu"
            size="small"
            color="white"
            elevation="3"
            class="map-menu-left-toggle"
            title="Mở bảng điều khiển"
            @click="toggleOpen(true)"
        />
    </div>
</template>

<script>
export default {
    name: 'MapMenuLeft',
    props: {
        title: {
            type: String,
            default: 'Danh mục bản đồ',
        },
        width: {
            type: String,
            default: '300px',
        },
        modelValue: {
            type: Boolean,
            default: true,
        },
    },
    emits: ['update:modelValue'],
    computed: {
        open() {
            return this.modelValue;
        },
    },
    methods: {
        toggleOpen(val) {
            this.$emit('update:modelValue', val);
        },
    },
};
</script>

<style scoped>
.map-menu-left-wrapper {
    position: absolute;
    top: 12px;
    left: 12px;
    z-index: 21;
    max-height: calc(100% - 80px);
    display: flex;
    flex-direction: column;
}

.map-menu-left-card {
    background: rgba(255, 255, 255, 0.97);
    border: 1px solid rgba(15, 23, 42, 0.08);
    display: flex;
    flex-direction: column;
    max-height: 100%;
    overflow: hidden;
}

.map-menu-left-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
}

.map-menu-left-content {
    padding: 12px;
    overflow-y: auto;
    flex: 1;
}

.map-menu-left-toggle {
    border: 1px solid rgba(15, 23, 42, 0.1);
}
</style>
