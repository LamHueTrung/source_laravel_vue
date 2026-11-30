<template>
    <v-menu v-model="menu" :close-on-content-click="false" location="bottom start">
        <template #activator="{ props: menuProps }">
            <v-text-field
                v-bind="menuProps"
                :model-value="modelValue"
                :label="label"
                :disabled="disabled"
                :clearable="clearable"
                :rules="rules"
                prepend-inner-icon="mdi-calendar-blank-outline"
                readonly
                variant="outlined"
                density="comfortable"
                @click:clear="emit('update:modelValue', null)"
            />
        </template>

        <v-card width="280" rounded="lg" class="pa-3">
            <div class="d-flex align-center justify-space-between mb-2">
                <v-btn icon="mdi-chevron-left" size="small" variant="text" @click="startYear -= 12" />
                <span class="text-subtitle-2 font-weight-bold">{{ startYear }} — {{ startYear + 11 }}</span>
                <v-btn icon="mdi-chevron-right" size="small" variant="text" @click="startYear += 12" />
            </div>
            <v-divider class="mb-2" />
            <div class="year-grid">
                <v-btn
                    v-for="y in years"
                    :key="y"
                    size="small"
                    :color="Number(modelValue) === y ? 'primary' : undefined"
                    :variant="Number(modelValue) === y ? 'flat' : 'text'"
                    @click="selectYear(y)"
                >
                    {{ y }}
                </v-btn>
            </div>
        </v-card>
    </v-menu>
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    modelValue: { type: [Number, String], default: null },
    label: { type: String, default: 'Chọn năm' },
    disabled: { type: Boolean, default: false },
    clearable: { type: Boolean, default: true },
    rules: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue']);
const menu = ref(false);
const currentYear = new Date().getFullYear();
const startYear = ref(currentYear - 6);
const years = computed(() => Array.from({ length: 12 }, (_, i) => startYear.value + i));

function selectYear(year) {
    emit('update:modelValue', year);
    menu.value = false;
}
</script>

<style scoped>
.year-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
}
</style>
