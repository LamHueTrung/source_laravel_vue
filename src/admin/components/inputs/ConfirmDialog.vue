<template>
    <v-dialog :model-value="modelValue" max-width="440" @update:model-value="emit('update:modelValue', $event)">
        <v-card class="pa-2">
            <v-card-title class="text-subtitle-1 font-weight-bold">{{ title }}</v-card-title>
            <v-card-text class="text-body-2">{{ message }}</v-card-text>
            <v-card-actions class="justify-end">
                <v-btn variant="text" @click="emit('update:modelValue', false)">{{ t('common.cancel') }}</v-btn>
                <v-btn :color="confirmColor" :loading="loading" @click="emit('confirm')">{{ confirmText || t('common.delete') }}</v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>

<script setup>
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, default: '' },
    message: { type: String, default: '' },
    confirmText: { type: String, default: '' },
    confirmColor: { type: String, default: 'error' },
    loading: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'confirm']);
</script>
