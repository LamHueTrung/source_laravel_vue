<template>
    <div class="dynamic-form-section">
        <div v-if="title" class="d-flex align-center ga-2 mb-3">
            <v-icon v-if="icon" :icon="icon" size="18" color="primary" />
            <span class="text-subtitle-1 font-weight-bold">{{ title }}</span>
        </div>

        <v-row class="app-form-grid">
            <template v-for="field in visibleFields" :key="field.model">
                <v-col :cols="field.cols || 12" :md="field.md || 6">
                    <div class="app-field-group">
                        <label v-if="!['switch', 'checkbox'].includes(field.type)" class="app-field-label">
                            {{ field.label }}
                            <span v-if="field.required" class="required-star">*</span>
                        </label>
                    <!-- Text / Number / Email / Password -->
                    <v-text-field
                        v-if="['text', 'number', 'email', 'password'].includes(field.type || 'text')"
                        :model-value="modelValue[field.model]"
                        :type="field.type || 'text'"
                        :placeholder="field.placeholder || `Nhập ${field.label?.toLowerCase() || ''}`"
                        :disabled="isDisabled(field)"
                        :readonly="readonly || field.readonly"
                        :rules="buildRules(field)"
                        :error-messages="errors[field.model]"
                        variant="outlined"
                        density="comfortable"
                        hide-details="auto"
                        @update:model-value="updateField(field.model, field.type === 'number' && $event !== '' ? Number($event) : $event)"
                    />

                    <!-- Textarea -->
                    <v-textarea
                        v-else-if="field.type === 'textarea'"
                        :model-value="modelValue[field.model]"
                        :rows="field.rows || 3"
                        :placeholder="field.placeholder"
                        :disabled="isDisabled(field)"
                        :readonly="readonly || field.readonly"
                        :rules="buildRules(field)"
                        :error-messages="errors[field.model]"
                        variant="outlined"
                        density="comfortable"
                        hide-details="auto"
                        @update:model-value="updateField(field.model, $event)"
                    />

                    <!-- Select -->
                    <v-select
                        v-else-if="field.type === 'select'"
                        :model-value="modelValue[field.model]"
                        :items="resolveOptions(field)"
                        :item-title="field.itemTitle || 'name'"
                        :item-value="field.itemValue || 'id'"
                        :placeholder="field.placeholder || `Chọn ${field.label?.toLowerCase() || ''}`"
                        :multiple="Boolean(field.multiple)"
                        :chips="Boolean(field.multiple)"
                        :clearable="field.clearable !== false"
                        :disabled="isDisabled(field)"
                        :readonly="readonly || field.readonly"
                        :rules="buildRules(field)"
                        :error-messages="errors[field.model]"
                        variant="outlined"
                        density="comfortable"
                        hide-details="auto"
                        @update:model-value="updateField(field.model, $event)"
                    />

                    <!-- Autocomplete -->
                    <v-autocomplete
                        v-else-if="field.type === 'autocomplete'"
                        :model-value="modelValue[field.model]"
                        :items="resolveOptions(field)"
                        :item-title="field.itemTitle || 'name'"
                        :item-value="field.itemValue || 'id'"
                        :placeholder="field.placeholder || `Tìm và chọn ${field.label?.toLowerCase() || ''}`"
                        :multiple="Boolean(field.multiple)"
                        :chips="Boolean(field.multiple)"
                        :clearable="field.clearable !== false"
                        :disabled="isDisabled(field)"
                        :readonly="readonly || field.readonly"
                        :rules="buildRules(field)"
                        :error-messages="errors[field.model]"
                        variant="outlined"
                        density="comfortable"
                        hide-details="auto"
                        @update:model-value="updateField(field.model, $event)"
                    />

                    <!-- Date / DateTime / Time -->
                    <DateField
                        v-else-if="field.type === 'date'"
                        :model-value="modelValue[field.model]"
                        :disabled="isDisabled(field)"
                        @update:model-value="updateField(field.model, $event)"
                    />
                    <DateTimeField
                        v-else-if="field.type === 'datetime'"
                        :model-value="modelValue[field.model]"
                        :disabled="isDisabled(field)"
                        @update:model-value="updateField(field.model, $event)"
                    />
                    <TimeField
                        v-else-if="field.type === 'time'"
                        :model-value="modelValue[field.model]"
                        :disabled="isDisabled(field)"
                        @update:model-value="updateField(field.model, $event)"
                    />

                    <!-- Switch / Checkbox -->
                    <v-switch
                        v-else-if="field.type === 'switch'"
                        :model-value="Boolean(modelValue[field.model])"
                        :label="field.label"
                        :disabled="isDisabled(field)"
                        color="primary"
                        hide-details
                        @update:model-value="updateField(field.model, Boolean($event))"
                    />
                    <v-checkbox
                        v-else-if="field.type === 'checkbox'"
                        :model-value="Boolean(modelValue[field.model])"
                        :label="field.label"
                        :disabled="isDisabled(field)"
                        color="primary"
                        hide-details
                        @update:model-value="updateField(field.model, Boolean($event))"
                    />

                    <!-- Custom slot fallback -->
                    <slot v-else :name="`field-${field.model}`" :field="field" :value="modelValue[field.model]" :update="(v) => updateField(field.model, v)" />
                    </div>
                </v-col>
            </template>
        </v-row>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import DateField from '@/components/inputs/DateField.vue';
import DateTimeField from '@/components/inputs/DateTimeField.vue';
import TimeField from '@/components/inputs/TimeField.vue';
import { useWardScope } from '@/utils/wardScope';

const props = defineProps({
    title: { type: String, default: '' },
    icon: { type: String, default: '' },
    fields: { type: Array, default: () => [] },
    modelValue: { type: Object, required: true },
    errors: { type: Object, default: () => ({}) },
    readonly: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'field-change']);
const { filterWardOptions, isFieldLockedByScope } = useWardScope();

const visibleFields = computed(() => props.fields.filter((f) => !f.hidden));

function buildLabel(field) {
    return field.required ? `${field.label} *` : field.label;
}

function isDisabled(field) {
    return Boolean(props.readonly || field.disabled || isFieldLockedByScope(field));
}

function resolveOptions(field) {
    const items = typeof field.items === 'function' ? field.items(props.modelValue) : field.items || [];
    return filterWardOptions(field, items);
}

function buildRules(field) {
    const rules = Array.isArray(field.rules) ? [...field.rules] : [];
    if (field.required) {
        rules.unshift((v) => (v !== null && v !== undefined && String(v).trim() !== '') || `Vui lòng nhập ${field.label}`);
    }
    return rules;
}

function updateField(key, value) {
    const next = { ...props.modelValue, [key]: value };
    emit('update:modelValue', next);
    emit('field-change', { key, value, model: next });
}
</script>
