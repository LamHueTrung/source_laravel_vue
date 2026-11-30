<template>
    <v-dialog :model-value="modelValue" max-width="520" persistent @update:model-value="emit('update:modelValue', $event)">
        <v-card rounded="lg">
            <v-card-title class="d-flex align-center justify-space-between pa-4 border-b">
                <span class="text-subtitle-1 font-weight-bold">{{ title }}</span>
                <v-btn icon="mdi-close" size="small" variant="text" @click="close" />
            </v-card-title>

            <v-card-text class="pa-4">
                <v-alert v-if="templateUrl" type="info" variant="tonal" density="compact" class="mb-4">
                    <div class="d-flex align-center justify-space-between">
                        <span>Tải file Excel mẫu trước khi nhập dữ liệu.</span>
                        <v-btn size="x-small" color="primary" variant="flat" prepend-icon="mdi-download" :href="templateUrl" target="_blank">
                            Tải mẫu
                        </v-btn>
                    </div>
                </v-alert>

                <v-file-input
                    v-model="selectedFile"
                    label="Chọn tệp Excel (.xlsx, .xls, .csv)"
                    accept=".xlsx,.xls,.csv"
                    prepend-icon="mdi-file-excel-outline"
                    variant="outlined"
                    density="comfortable"
                    show-size
                />
            </v-card-text>

            <v-divider />

            <v-card-actions class="justify-end pa-4">
                <v-btn variant="text" :disabled="loading" @click="close">Hủy</v-btn>
                <v-btn color="primary" :loading="loading" :disabled="!fileObj" prepend-icon="mdi-upload" @click="handleSubmit">
                    Nhập dữ liệu
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>

<script setup>
import { computed, ref } from 'vue';

defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: 'Nhập dữ liệu từ Excel' },
    templateUrl: { type: String, default: '' },
    loading: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'submit']);
const selectedFile = ref(null);

const fileObj = computed(() => (Array.isArray(selectedFile.value) ? selectedFile.value[0] : selectedFile.value));

function close() {
    selectedFile.value = null;
    emit('update:modelValue', false);
}

function handleSubmit() {
    if (!fileObj.value) return;
    emit('submit', fileObj.value);
}
</script>
