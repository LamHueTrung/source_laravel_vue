<template>
    <div class="layout-file-uploader">
        <div class="d-flex align-center justify-space-between mb-2">
            <span class="text-subtitle-2 font-weight-bold">{{ label }}</span>
            <v-btn v-if="!readonly" size="small" color="primary" variant="tonal" prepend-icon="mdi-paperclip" :loading="uploading" @click="triggerInput">
                Đính kèm tệp
            </v-btn>
            <input ref="fileInput" type="file" :accept="accept" :multiple="multiple" class="d-none" @change="onFileSelected" />
        </div>

        <v-list v-if="modelValue.length > 0" density="compact" variant="outlined" rounded="lg">
            <v-list-item v-for="(file, idx) in modelValue" :key="idx" :title="getName(file)" :subtitle="file.size ? formatSize(file.size) : undefined">
                <template #prepend>
                    <v-icon icon="mdi-file-document-outline" color="primary" />
                </template>
                <template #append>
                    <v-btn v-if="getUrl(file)" icon="mdi-download" size="small" variant="text" :href="getUrl(file)" target="_blank" />
                    <v-btn v-if="!readonly" icon="mdi-delete-outline" size="small" variant="text" color="error" @click="removeFile(idx)" />
                </template>
            </v-list-item>
        </v-list>
        <div v-else class="text-caption text-medium-emphasis py-3 text-center border rounded-lg">
            Chưa có tệp đính kèm.
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import api from '@/plugins/axios';
import { showError } from '@/utils/swal';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    label: { type: String, default: 'Tài liệu đính kèm' },
    uploadEndpoint: { type: String, default: '/uploads/file' },
    accept: { type: String, default: '.pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg' },
    multiple: { type: Boolean, default: true },
    readonly: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);
const fileInput = ref(null);
const uploading = ref(false);

function getName(item) {
    return typeof item === 'string' ? item.split('/').pop() : item?.original_name || item?.name || item?.url || 'Tệp đính kèm';
}

function getUrl(item) {
    return typeof item === 'string' ? item : item?.url || item?.path || '';
}

function formatSize(bytes) {
    if (!bytes) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function triggerInput() {
    fileInput.value?.click();
}

function removeFile(idx) {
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
            formData.append('file', file);
            const { data } = await api.post(props.uploadEndpoint, formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            uploaded.push(data.data || data);
        }
        emit('update:modelValue', props.multiple ? [...props.modelValue, ...uploaded] : uploaded.slice(0, 1));
    } catch (e) {
        showError('Tải tệp thất bại', e.response?.data?.message || 'Không thể tải tệp lên máy chủ.');
    } finally {
        uploading.value = false;
        evt.target.value = '';
    }
}
</script>
