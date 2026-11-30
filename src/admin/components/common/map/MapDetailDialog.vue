<template>
    <transition name="map-detail-slide">
        <v-card v-if="visible" rounded="lg" elevation="6" class="map-detail-dialog" :style="{ width: width }">
            <div class="map-detail-header">
                <div class="d-flex align-center ga-2 overflow-hidden">
                    <v-icon icon="mdi-format-list-bulleted-square" size="20" color="primary" />
                    <span class="text-subtitle-2 font-weight-bold text-truncate">{{ title }}</span>
                    <v-chip v-if="items.length > 0" size="x-small" color="primary" variant="tonal">
                        {{ items.length }}
                    </v-chip>
                </div>
                <v-btn
                    icon="mdi-close"
                    size="x-small"
                    variant="text"
                    title="Đóng"
                    @click="$emit('update:visible', false); $emit('close')"
                />
            </div>

            <v-divider />

            <div class="map-detail-body">
                <div v-if="!items || items.length === 0" class="text-center py-8 text-caption text-medium-emphasis">
                    Không có đối tượng nào để hiển thị.
                </div>

                <div
                    v-for="(item, idx) in items"
                    :key="item.id ?? idx"
                    class="map-detail-item"
                    :class="{ 'is-active': activeId !== null && activeId === item.id }"
                    @click="$emit('select-item', item)"
                >
                    <v-img
                        v-if="item.image"
                        :src="item.image"
                        width="64"
                        height="64"
                        cover
                        rounded="md"
                        class="flex-shrink-0 bg-grey-lighten-3"
                    />
                    <div
                        v-else
                        class="map-detail-placeholder flex-shrink-0 d-flex align-center justify-center rounded"
                    >
                        <v-icon icon="mdi-map-marker-outline" color="primary" size="24" />
                    </div>

                    <div class="overflow-hidden flex-grow-1">
                        <div class="text-subtitle-2 font-weight-semibold text-truncate" :title="item.title">
                            {{ item.title }}
                        </div>
                        <div class="text-caption text-medium-emphasis map-detail-desc">
                            {{ item.description || 'Chưa có mô tả chi tiết.' }}
                        </div>
                    </div>
                </div>
            </div>
        </v-card>
    </transition>
</template>

<script>
export default {
    name: 'MapDetailDialog',
    props: {
        visible: {
            type: Boolean,
            default: false,
        },
        title: {
            type: String,
            default: 'Thông tin chi tiết',
        },
        items: {
            type: Array,
            default: () => [],
        },
        activeId: {
            type: [String, Number],
            default: null,
        },
        width: {
            type: String,
            default: '340px',
        },
    },
    emits: ['update:visible', 'select-item', 'close'],
};
</script>

<style scoped>
.map-detail-dialog {
    position: absolute;
    top: 12px;
    right: 60px;
    bottom: 14px;
    z-index: 22;
    display: flex;
    flex-direction: column;
    background: rgba(255, 255, 255, 0.98);
    border: 1px solid rgba(15, 23, 42, 0.08);
    overflow: hidden;
}

.map-detail-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
}

.map-detail-body {
    flex: 1;
    overflow-y: auto;
    padding: 10px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.map-detail-item {
    display: flex;
    gap: 10px;
    padding: 8px;
    border-radius: 8px;
    border: 1px solid rgba(15, 23, 42, 0.08);
    background: #fff;
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease;
}

.map-detail-item:hover {
    border-color: rgba(25, 118, 210, 0.45);
    background: rgba(25, 118, 210, 0.03);
}

.map-detail-item.is-active {
    border-color: #1976d2;
    background: rgba(25, 118, 210, 0.08);
}

.map-detail-placeholder {
    width: 64px;
    height: 64px;
    background: rgba(25, 118, 210, 0.08);
}

.map-detail-desc {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    line-height: 1.35;
    margin-top: 2px;
}

.map-detail-slide-enter-active,
.map-detail-slide-leave-active {
    transition: opacity 0.2s ease, transform 0.2s ease;
}

.map-detail-slide-enter-from,
.map-detail-slide-leave-to {
    opacity: 0;
    transform: translateX(16px);
}
</style>
