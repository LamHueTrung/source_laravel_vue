<template>
    <v-menu v-model="menu" :close-on-content-click="false" location="bottom start">
        <template #activator="{ props: menuProps }">
            <div v-bind="menuProps" class="grid-date-trigger d-flex align-center justify-space-between px-2 py-1">
                <span :class="{ 'text-medium-emphasis': !displayDate }">{{ displayDate || placeholder }}</span>
                <v-icon icon="mdi-calendar-outline" size="16" color="primary" />
            </div>
        </template>
        <v-date-picker v-model="pickerValue" color="primary" @update:model-value="onSelect" />
    </v-menu>
</template>

<script setup>
import { computed, ref } from 'vue';
import dayjs from 'dayjs';

const props = defineProps({
    modelValue: { type: [String, Date], default: null },
    placeholder: { type: String, default: 'dd/mm/yyyy' },
});

const emit = defineEmits(['update:modelValue']);
const menu = ref(false);
const pickerValue = ref(props.modelValue ? new Date(props.modelValue) : null);

const displayDate = computed(() => {
    if (!props.modelValue) return '';
    const d = dayjs(props.modelValue);
    return d.isValid() ? d.format('DD/MM/YYYY') : String(props.modelValue);
});

function onSelect(val) {
    if (val) {
        emit('update:modelValue', dayjs(val).format('YYYY-MM-DD'));
    }
    menu.value = false;
}
</script>

<style scoped>
.grid-date-trigger {
    cursor: pointer;
    border: 1px solid rgba(0, 0, 0, 0.14);
    border-radius: 6px;
    min-height: 32px;
    font-size: 0.85rem;
}
</style>
