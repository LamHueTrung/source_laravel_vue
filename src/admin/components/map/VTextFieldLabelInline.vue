<template>
    <div class="d-flex align-center ga-2">
        <label v-if="label" class="text-caption font-weight-medium text-medium-emphasis" :style="{ minWidth: labelWidth }">
            {{ label }}
        </label>
        <v-text-field
            :model-value="modelValue"
            :placeholder="placeholder"
            :type="type"
            :disabled="disabled"
            :readonly="readonly"
            :rules="rules"
            density="compact"
            variant="outlined"
            hide-details="auto"
            class="flex-grow-1"
            @update:model-value="emit('update:modelValue', $event)"
        />
    </div>
</template>

<script setup>
defineProps({
    modelValue: { type: [String, Number], default: '' },
    label: { type: String, default: '' },
    labelWidth: { type: String, default: '90px' },
    placeholder: { type: String, default: '' },
    type: { type: String, default: 'text' },
    disabled: { type: Boolean, default: false },
    readonly: { type: Boolean, default: false },
    rules: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue']);
</script>
