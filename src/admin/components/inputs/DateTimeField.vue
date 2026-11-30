<template>
    <v-text-field
        :model-value="modelValue"
        type="datetime-local"
        :label="required ? `${label} *` : label"
        :density="density"
        :variant="variant"
        :clearable="clearable"
        prepend-inner-icon="mdi-calendar-clock-outline"
        v-bind="$attrs"
        @update:model-value="emit('update:modelValue', $event)"
    />
</template>

<script setup>
defineProps({
    modelValue: { type: String, default: '' },
    label: { type: String, default: '' },
    required: { type: Boolean, default: false },
    density: { type: String, default: 'comfortable' },
    variant: { type: String, default: 'outlined' },
    clearable: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue']);
</script>
