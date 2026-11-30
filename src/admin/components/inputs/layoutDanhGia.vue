<template>
    <v-card variant="outlined" rounded="lg" class="pa-4">
        <div class="d-flex align-center justify-space-between mb-3">
            <span class="text-subtitle-2 font-weight-bold">{{ title }}</span>
            <v-chip size="small" color="primary" variant="tonal">{{ items.length }} đánh giá</v-chip>
        </div>

        <div v-if="!readonly" class="mb-4">
            <div class="d-flex align-center ga-2 mb-2">
                <span class="text-caption text-medium-emphasis">Mức đánh giá:</span>
                <v-rating v-model="draft.rating" color="amber-darken-2" density="compact" hover />
            </div>
            <v-textarea v-model="draft.content" label="Nội dung đánh giá / nhận xét" rows="2" variant="outlined" density="comfortable" hide-details class="mb-2" />
            <div class="d-flex justify-end">
                <v-btn size="small" color="primary" :disabled="!draft.content.trim()" prepend-icon="mdi-send" @click="submitReview">
                    Gửi đánh giá
                </v-btn>
            </div>
        </div>

        <v-divider v-if="items.length > 0" class="mb-3" />

        <div v-if="items.length === 0" class="text-caption text-medium-emphasis text-center py-4">
            Chưa có đánh giá nào.
        </div>
        <div v-else class="d-flex flex-column ga-3">
            <div v-for="(rev, idx) in items" :key="rev.id || idx" class="pa-3 rounded-lg bg-grey-lighten-5">
                <div class="d-flex align-center justify-space-between mb-1">
                    <span class="text-body-2 font-weight-bold">{{ rev.author || 'Người dùng' }}</span>
                    <v-rating :model-value="rev.rating || 5" color="amber-darken-2" size="x-small" density="compact" readonly />
                </div>
                <p class="text-body-2 mb-0">{{ rev.content }}</p>
            </div>
        </div>
    </v-card>
</template>

<script setup>
import { reactive } from 'vue';

defineProps({
    title: { type: String, default: 'Đánh giá & Nhận xét' },
    items: { type: Array, default: () => [] },
    readonly: { type: Boolean, default: false },
});

const emit = defineEmits(['submit']);
const draft = reactive({ rating: 5, content: '' });

function submitReview() {
    if (!draft.content.trim()) return;
    emit('submit', { rating: draft.rating, content: draft.content.trim() });
    draft.content = '';
    draft.rating = 5;
}
</script>
