<template>
    <div class="layout-file-image">
        <div class="d-flex align-center justify-space-between mb-2">
            <span class="text-subtitle-2 font-weight-bold">{{ label }}</span>
            <v-btn v-if="!readonly" size="small" color="primary" variant="tonal" prepend-icon="mdi-image-plus" :loading="uploading" @click="triggerInput">
                Tải ảnh lên
            </v-btn>
            <input ref="fileInput" type="file" accept="image/*" :multiple="multiple" class="d-none" @change="onFileSelected" />
        </div>

        <v-row dense>
            <v-col v-for="(img, idx) in modelValue" :key="idx" cols="6" sm="4" md="3">
                <v-card variant="outlined" rounded="lg" class="overflow-hidden position-relative">
                    <v-img :src="resolveUrl(img)" height="120" cover class="cursor-pointer" @click="openPreview(idx)" />
                    <v-btn
                        v-if="!readonly"
                        icon="mdi-close"
                        size="x-small"
                        color="error"
                        class="position-absolute"
                        style="top: 6px; right: 6px"
                        @click="removeImage(idx)"
                    />
                </v-card>
            </v-col>
            <v-col v-if="modelValue.length === 0" cols="12">
                <div class="text-caption text-medium-emphasis py-3 text-center border rounded-lg">
                    Chưa có hình ảnh nào.
                </div>
            </v-col>
        </v-row>

        <ImageLightboxModal v-model="lightboxOpen" :images="previewUrls" :initial-index="previewIndex" />
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import api from '@/plugins/axios';
import { showError } from '@/utils/swal';
import ImageLightboxModal from './ImageLightboxModal.vue';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    label: { type: String, default: 'Hình ảnh đính kèm' },
    uploadEndpoint: { type: String, default: '/uploads/image' },
    multiple: { type: Boolean, default: true },
    readonly: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);
const fileInput = ref(null);
const uploading = ref(false);
const lightboxOpen = ref(false);
const previewIndex = ref(0);

function resolveUrl(item) {
    return typeof item === 'string' ? item : item?.url || item?.path || '';
}

const previewUrls = computed(() => props.modelValue.map(resolveUrl).filter(Boolean));

function triggerInput() {
    fileInput.value?.click();
}

function openPreview(idx) {
    previewIndex.value = idx;
    lightboxOpen.value = true;
}

function removeImage(idx) {
    const next = [...props.modelValue];
    next.splice(idx, 1);
    emit('update:modelValue', next);
}

async function onFileSelected(evt) {
    const files = Array.from(evt.target.files || []);
    if (files.length === 0) return;

    uploading.value = true;
    try {
        const uploaded = [];
        for (const file of files) {
            const formData = new FormData();
            formData.append('image', file);
            const { data } = await api.post(props.uploadEndpoint, formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            uploaded.push(data.data || data);
        }
        emit('update:modelValue', props.multiple ? [...props.modelValue, ...uploaded] : uploaded.slice(0, 1));
    } catch (e) {
        showError('Tải ảnh thất bại', e.response?.data?.message || 'Không thể tải hình ảnh lên máy chủ.');
    } finally {
        uploading.value = false;
        evt.target.value = '';
    }
}
</script>
