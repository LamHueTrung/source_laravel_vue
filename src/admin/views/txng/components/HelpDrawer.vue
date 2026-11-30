<template>
    <v-navigation-drawer
        :model-value="modelValue"
        location="right"
        temporary
        width="400"
        color="white"
        @update:model-value="$emit('update:modelValue', $event)"
    >
        <div class="pa-4 d-flex align-center justify-space-between border-b" style="border-color: #D1E7D8 !important;">
            <div class="d-flex align-center ga-2">
                <v-icon icon="mdi-help-circle" color="primary" />
                <span class="text-subtitle-1 font-weight-bold text-primary">Trợ giúp nhanh</span>
            </div>
            <v-btn icon="mdi-close" size="small" variant="text" @click="$emit('update:modelValue', false)" />
        </div>

        <div v-if="chapter" class="pa-4">
            <div class="text-subtitle-1 font-weight-bold mb-1">{{ chapter.title }}</div>
            <div class="text-caption text-medium-emphasis mb-4">{{ chapter.summary }}</div>

            <v-list density="compact" class="pa-0 mb-4">
                <v-list-item v-for="(step, idx) in chapter.steps" :key="idx" class="px-0 mb-2">
                    <template #prepend>
                        <v-avatar color="surface-variant" size="24" class="mr-2">
                            <span class="text-caption font-weight-bold text-primary">{{ idx + 1 }}</span>
                        </v-avatar>
                    </template>
                    <div class="text-body-2">{{ step }}</div>
                </v-list-item>
            </v-list>

            <pre v-if="chapter.codeSample" class="pa-3 rounded-lg bg-surface-variant text-caption overflow-auto mb-4" style="font-family: 'Fira Code', monospace;">{{ chapter.codeSample }}</pre>

            <v-btn color="primary" variant="tonal" block to="/user-guide" append-icon="mdi-open-in-new" @click="$emit('update:modelValue', false)">
                Mở toàn bộ Hướng dẫn sử dụng
            </v-btn>
        </div>
    </v-navigation-drawer>
</template>

<script setup>
import { computed } from 'vue';
import { GUIDE_CHAPTERS } from '../guideContent';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    topic: { type: String, default: 'overview' },
});
defineEmits(['update:modelValue']);

const chapter = computed(() => GUIDE_CHAPTERS.find((c) => c.id === props.topic) || GUIDE_CHAPTERS[0]);
</script>
