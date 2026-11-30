<template>
    <div class="secure-upload">
        <v-file-input
            v-model="selectedFile"
            :label="label || t('upload.selectFile')"
            :accept="accept"
            :loading="uploading"
            :error-messages="errorMessage"
            variant="outlined"
            density="comfortable"
            prepend-icon=""
            :prepend-inner-icon="mode === 'image' ? 'mdi-image-outline' : 'mdi-paperclip'"
            @update:model-value="handleUpload"
        />
        <div v-if="uploadedUrl && mode === 'image'" class="mt-2">
            <v-img :src="uploadedUrl" max-height="160" max-width="240" class="rounded border" cover />
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import api from '@/plugins/axios';

const { t } = useI18n();

const props = defineProps({
    mode: { type: String, default: 'file' },
    moduleCode: { type: String, default: 'general' },
    visibility: { type: String, default: 'private' },
    label: { type: String, default: '' },
});

const emit = defineEmits(['uploaded']);

const selectedFile = ref(null);
const uploading = ref(false);
const errorMessage = ref('');
const uploadedUrl = ref('');

const accept = computed(() =>
    props.mode === 'image'
        ? '.jpg,.jpeg,.png,.webp'
        : '.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.xml,.zip'
);

async function handleUpload(files) {
    const file = Array.isArray(files) ? files[0] : files;
    if (!file) return;

    errorMessage.value = '';
    uploading.value = true;
    try {
        const formData = new FormData();
        formData.append(props.mode === 'image' ? 'image' : 'file', file);
        formData.append('module_code', props.moduleCode);
        formData.append('visibility', props.visibility);

        const endpoint = props.mode === 'image' ? '/uploads/image' : '/uploads/file';
        const { data } = await api.post(endpoint, formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        uploadedUrl.value = data.url || '';
        emit('uploaded', data);
    } catch (err) {
        errorMessage.value = err.response?.data?.message || t('upload.failed');
    } finally {
        uploading.value = false;
    }
}
</script>
