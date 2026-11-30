<template>
    <v-autocomplete
        :model-value="modelValue"
        :items="items"
        :item-title="itemTitle"
        :item-value="itemValue"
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
    modelValue: { type: [String, Number, Array, Object], default: null },
    items: { type: Array, default: () => [] },
    itemTitle: { type: String, default: 'title' },
    itemValue: { type: String, default: 'value' },
    label: { type: String, default: '' },
    required: { type: Boolean, default: false },
    rules: { type: Array, default: () => [] },
    errorMessages: { type: [String, Array], default: () => [] },
    density: { type: String, default: 'comfortable' },
    variant: { type: String, default: 'outlined' },
    clearable: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue']);

const computedRules = computed(() => {
    const list = [...props.rules];
    if (props.required) {
        list.unshift((v) => (v !== null && v !== undefined && v !== '') || t('common.required', 'Trường này bắt buộc chọn.'));
    }
    return list;
});
</script>
