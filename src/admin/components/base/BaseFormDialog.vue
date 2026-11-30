<script setup>
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

defineProps({
    modelValue: { type: Boolean, default: false },
    title: { type: String, required: true },
    loading: { type: Boolean, default: false },
    maxWidth: { type: [Number, String], default: 640 },
});

const emit = defineEmits(['update:modelValue', 'submit']);
const { t } = useI18n();
const formRef = ref(null);

async function handleSubmit() {
    const { valid } = await formRef.value.validate();
    if (!valid) return;
    emit('submit');
}
</script>

<template>
    <v-dialog :model-value="modelValue" :max-width="maxWidth" persistent @update:model-value="emit('update:modelValue', $event)">
        <v-card class="pa-4">
            <v-card-title class="text-h6 font-weight-bold">{{ title }}</v-card-title>
            <v-card-text>
                <v-form ref="formRef" @submit.prevent="handleSubmit">
                    <slot />
                </v-form>
            </v-card-text>
            <v-card-actions class="justify-end ga-2">
                <v-btn variant="text" :disabled="loading" @click="emit('update:modelValue', false)">
                    {{ t('app.cancel') }}
                </v-btn>
                <v-btn color="primary" :loading="loading" @click="handleSubmit">
                    {{ t('app.save') }}
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>
