<template>
    <transition name="map-detail-slide">
        <v-card v-if="visible" rounded="lg" elevation="6" class="map-detail-dialog" :style="{ width: width }">
            <div class="map-detail-header">
                <div class="d-flex align-center ga-2 overflow-hidden">
                    <v-icon :icon="detail ? 'mdi-information-outline' : 'mdi-format-list-bulleted-square'" size="20" color="primary" />
                    <span class="text-subtitle-2 font-weight-bold text-truncate">
                        {{ detail ? 'Thông tin chi tiết' : title }}
                    </span>
                    <v-chip v-if="!detail && items.length > 0" size="x-small" color="primary" variant="tonal">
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
                <div v-if="detail" class="d-flex flex-column ga-3 pa-1 flex-grow-1">
                    <div class="pa-3 rounded-lg bg-grey-lighten-5 border">
                        <div class="text-subtitle-1 font-weight-bold lh-sm">{{ detail.title }}</div>
                        <div class="d-flex flex-wrap align-center ga-2 mt-2">
                            <v-chip
                                v-if="detail.subtitle"
                                size="small"
                                variant="flat"
                                :style="detail.badgeColor ? { backgroundColor: detail.badgeColor + '1F', color: detail.badgeColor } : undefined"
                                :color="detail.badgeColor ? undefined : 'primary'"
                            >
                                {{ detail.subtitle }}
                            </v-chip>
                            <span v-if="detail.coordText" class="text-caption text-medium-emphasis d-flex align-center ga-1">
                                <v-icon icon="mdi-crosshairs-gps" size="13" />
                                {{ detail.coordText }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="Array.isArray(detail.highlights) && detail.highlights.length > 0"
                        class="map-detail-metrics"
                    >
                        <div
                            v-for="(metric, mIdx) in detail.highlights"
                            :key="mIdx"
                            class="map-detail-metric-card"
                        >
                            <div class="d-flex align-center ga-1.5 text-caption text-medium-emphasis">
                                <v-icon v-if="metric.icon" :icon="metric.icon" size="15" color="primary" />
                                <span class="text-truncate">{{ metric.label }}</span>
                            </div>
                            <div class="text-subtitle-2 font-weight-bold text-high-emphasis mt-1">
                                {{ metric.value }}
                            </div>
                        </div>
                    </div>

                    <div v-if="detailImages.length > 0" class="rounded-lg border bg-white pa-2">
                        <div class="text-caption font-weight-medium text-medium-emphasis mb-2 d-flex align-center ga-1">
                            <v-icon icon="mdi-image-multiple-outline" size="14" color="primary" />
                            Hình ảnh ({{ detailImages.length }})
                        </div>
                        <div class="map-detail-gallery">
                            <div
                                v-for="(img, imgIdx) in detailImages"
                                :key="img.uuid || img.url || imgIdx"
                                class="map-detail-gallery-item"
                                @click="openLightbox(imgIdx)"
                            >
                                <ProgressiveImage
                                    :src="img.url"
                                    :thumb="img.thumb || ''"
                                    :alt="img.name || 'image'"
                                    fit="cover"
                                />
                            </div>
                        </div>
                    </div>

                    <div v-if="Array.isArray(detail.details) && detail.details.length > 0" class="rounded-lg border bg-white overflow-hidden">
                        <div
                            v-for="(row, idx) in detail.details"
                            :key="idx"
                            class="d-flex justify-space-between align-start ga-3 px-3 py-2"
                            :class="{ 'border-b': idx < detail.details.length - 1 }"
                        >
                            <span class="text-caption text-medium-emphasis flex-shrink-0">{{ row.label }}</span>
                            <span class="text-caption font-weight-medium text-right">{{ row.value }}</span>
                        </div>
                    </div>

                    <div v-else-if="detail.description" class="text-body-2 text-medium-emphasis px-1">
                        {{ detail.description }}
                    </div>

                    <div v-if="detail.editUrl" class="mt-auto pt-2">
                        <v-btn
                            :href="detail.editUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            color="primary"
                            variant="flat"
                            block
                            rounded="lg"
                            prepend-icon="mdi-open-in-new"
                        >
                            Xem & Cập nhật chi tiết
                        </v-btn>
                    </div>
                </div>

                <div v-else-if="!items || items.length === 0" class="text-center py-8 text-caption text-medium-emphasis">
                    Không có đối tượng nào để hiển thị.
                </div>

                <template v-else>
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
                </template>
            </div>
        </v-card>
    </transition>

    <v-dialog v-model="lightboxOpen" max-width="860">
        <v-card v-if="activeLightboxImage" rounded="lg">
            <div class="d-flex align-center justify-space-between px-4 py-2 border-b" style="background: #ffffff; color: #0f172a">
                <span class="text-body-2 font-weight-medium text-truncate" style="color: #0f172a">
                    {{ activeLightboxImage.name || `Ảnh ${lightboxIndex + 1}/${detailImages.length}` }}
                </span>
                <v-btn
                    icon="mdi-close"
                    size="small"
                    variant="tonal"
                    color="grey-darken-4"
                    style="color: #0f172a !important"
                    @click="lightboxOpen = false"
                />
            </div>
            <div class="position-relative d-flex align-center justify-center pa-3" style="min-height: 360px; max-height: 75vh;">
                <v-btn
                    v-if="detailImages.length > 1"
                    icon="mdi-chevron-left"
                    size="small"
                    variant="flat"
                    color="rgba(255,255,255,0.2)"
                    class="position-absolute text-white"
                    style="left: 12px; z-index: 2"
                    @click="stepLightbox(-1)"
                />
                <ProgressiveImage
                    :src="activeLightboxImage.url"
                    :thumb="activeLightboxImage.thumb || ''"
                    :alt="activeLightboxImage.name || 'image'"
                    fit="contain"
                    height="70vh"
                    rounded="6px"
                    style="background: #0f172a"
                />
                <v-btn
                    v-if="detailImages.length > 1"
                    icon="mdi-chevron-right"
                    size="small"
                    variant="flat"
                    color="rgba(255,255,255,0.2)"
                    class="position-absolute text-white"
                    style="right: 12px; z-index: 2"
                    @click="stepLightbox(1)"
                />
            </div>
        </v-card>
    </v-dialog>
</template>

<script>
import ProgressiveImage from '@/components/common/ProgressiveImage.vue';

export default {
    name: 'MapDetailDialog',
    components: {
        ProgressiveImage,
    },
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
        detail: {
            type: Object,
            default: null,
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
    data() {
        return {
            lightboxOpen: false,
            lightboxIndex: 0,
        };
    },
    computed: {
        detailImages() {
            if (!this.detail) return [];
            const list = [];
            if (Array.isArray(this.detail.images)) {
                this.detail.images.forEach((item) => {
                    if (typeof item === 'string' && item) {
                        list.push({ url: item, name: '' });
                    } else if (item && item.url) {
                        list.push(item);
                    }
                });
            }
            if (list.length === 0 && this.detail.image) {
                list.push({ url: this.detail.image, name: this.detail.title || '' });
            }
            return list;
        },
        activeLightboxImage() {
            return this.detailImages[this.lightboxIndex] || null;
        },
    },
    methods: {
        openLightbox(index) {
            this.lightboxIndex = index;
            this.lightboxOpen = true;
        },
        stepLightbox(delta) {
            const total = this.detailImages.length;
            if (total <= 1) return;
            this.lightboxIndex = (this.lightboxIndex + delta + total) % total;
        },
    },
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

.map-detail-gallery {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
}

.map-detail-gallery-item {
    aspect-ratio: 4 / 3;
    border-radius: 6px;
    overflow: hidden;
    cursor: pointer;
    border: 1px solid rgba(15, 23, 42, 0.1);
}

.map-detail-gallery-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.map-detail-metrics {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    flex: 0 0 auto;
}

.map-detail-metric-card {
    padding: 10px 12px;
    border-radius: 10px;
    border: 1px solid rgba(15, 23, 42, 0.08);
    background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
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
