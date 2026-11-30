<template>
    <v-text-field
        :model-value="modelValue"
        :label="required ? `${label} *` : label"
        :rules="computedRules"
        :error-messages="errorMessages"
        :density="density"
        :variant="variant"
        :clearable="clearable"
        v-bind="$attrs"
        @update:model-value="emit('update:modelValue', $event)"
    />
</template>

<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    modelValue: { type: [String, Number], default: '' },
    label: { type: String, default: '' },
    required: { type: Boolean, default: false },
    rules: { type: Array, default: () => [] },
    errorMessages: { type: [String, Array], default: () => [] },
    density: { type: String, default: 'comfortable' },
    variant: { type: String, default: 'outlined' },
    clearable: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const computedRules = computed(() => {
    const list = [...props.rules];
    if (props.required) {
        list.unshift((v) => (v !== null && v !== undefined && String(v).trim() !== '') || t('common.required', 'Trường này bắt buộc nhập.'));
    }
    return list;
});
</script>
