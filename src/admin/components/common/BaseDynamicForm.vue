<template>
    <div class="base-page base-dynamic-form">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">{{ title }}</h1>
                <p v-if="subtitle" class="base-page-subtitle">{{ subtitle }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <slot name="header-actions" />
                <v-btn v-if="showCancel" variant="tonal" color="secondary" prepend-icon="mdi-close" :disabled="saving" @click="emit('cancel')">
                    {{ cancelText }}
                </v-btn>
                <v-btn v-if="!readonly" color="primary" :loading="saving" prepend-icon="mdi-content-save-outline" @click="handleSubmit">
                    {{ submitText }}
                </v-btn>
            </div>
        </div>

        <v-card rounded="lg" elevation="1">
            <v-tabs v-if="tabs.length > 1" v-model="activeTab" color="primary" class="border-b px-2">
                <v-tab v-for="(tab, idx) in tabs" :key="tab.key || idx" :value="tab.key || idx" :prepend-icon="tab.icon">
                    {{ tab.label }}
                </v-tab>
            </v-tabs>

            <v-form ref="formRef" @submit.prevent="handleSubmit">
                <v-window v-if="tabs.length > 1" v-model="activeTab">
                    <v-window-item v-for="(tab, idx) in tabs" :key="tab.key || idx" :value="tab.key || idx">
                        <div class="pa-6">
                            <slot :name="`tab-${tab.key || idx}`" :tab="tab" />
                        </div>
                    </v-window-item>
                </v-window>
                <div v-else class="pa-6">
                    <slot />
                </div>
            </v-form>
        </v-card>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    tabs: { type: Array, default: () => [] },
    saving: { type: Boolean, default: false },
    readonly: { type: Boolean, default: false },
    showBack: { type: Boolean, default: true },
    showCancel: { type: Boolean, default: true },
    submitText: { type: String, default: 'Lưu thông tin' },
    cancelText: { type: String, default: 'Hủy' },
});

const emit = defineEmits(['submit', 'cancel', 'back']);
const formRef = ref(null);
const activeTab = ref(props.tabs[0]?.key ?? 0);

watch(
    () => props.tabs,
    (list) => {
        if (list.length > 0 && (activeTab.value === undefined || activeTab.value === null)) {
            activeTab.value = list[0].key ?? 0;
        }
    }
);

async function handleSubmit() {
    if (formRef.value) {
        const { valid } = await formRef.value.validate();
        if (!valid) return;
    }
    emit('submit');
}

defineExpose({
    validate: () => formRef.value?.validate(),
    resetValidation: () => formRef.value?.resetValidation(),
});
</script>
