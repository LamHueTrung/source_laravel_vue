<template>
    <v-menu v-model="menu" :close-on-content-click="false" location="bottom start">
        <template #activator="{ props: menuProps }">
            <v-text-field
                v-bind="menuProps"
                :model-value="modelValue"
                :label="label"
                :placeholder="placeholder"
                :disabled="disabled"
                :rules="rules"
                :error-messages="errorMessages"
                :clearable="clearable"
                prepend-inner-icon="mdi-clock-outline"
                readonly
                variant="outlined"
                density="comfortable"
                @click:clear="emit('update:modelValue', '')"
            />
        </template>

        <v-card min-width="220" rounded="lg" class="pa-3">
            <div class="d-flex ga-2 justify-center">
                <ScrollWheelColumn v-model="hour" :items="hours" label="Giờ" />
                <ScrollWheelColumn v-model="minute" :items="minutes" label="Phút" />
            </div>
            <div class="d-flex justify-end ga-2 mt-3">
                <v-btn size="small" variant="text" @click="menu = false">Đóng</v-btn>
                <v-btn size="small" color="primary" @click="applyTime">Chọn</v-btn>
            </div>
        </v-card>
    </v-menu>
</template>

<script setup>
import { ref, watch } from 'vue';
import ScrollWheelColumn from './ScrollWheelColumn.vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    label: { type: String, default: 'Thời gian' },
    placeholder: { type: String, default: 'HH:mm' },
    disabled: { type: Boolean, default: false },
    clearable: { type: Boolean, default: true },
    rules: { type: Array, default: () => [] },
    errorMessages: { type: [String, Array], default: '' },
});

const emit = defineEmits(['update:modelValue']);
const menu = ref(false);
const hours = Array.from({ length: 24 }, (_, i) => i);
const minutes = Array.from({ length: 60 }, (_, i) => i);
const hour = ref(0);
const minute = ref(0);

watch(
    () => props.modelValue,
    (val) => {
        if (!val) return;
        const [h, m] = String(val).split(':');
        hour.value = Math.min(23, Math.max(0, Number(h) || 0));
        minute.value = Math.min(59, Math.max(0, Number(m) || 0));
    },
    { immediate: true }
);

function applyTime() {
    const formatted = `${String(hour.value).padStart(2, '0')}:${String(minute.value).padStart(2, '0')}`;
    emit('update:modelValue', formatted);
    menu.value = false;
}
</script>
