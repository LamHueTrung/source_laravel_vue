<script setup>
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '@/stores/auth';

const props = defineProps({
    title: { type: String, required: true },
    moduleConfig: { type: Object, required: true },
    loading: { type: Boolean, default: false },
    errorMsg: { type: String, default: '' },
    successMsg: { type: String, default: '' },
    search: { type: String, default: '' },
    pagination: { type: Object, required: true },
    scrollMode: { type: Boolean, default: false },
});

const emit = defineEmits([
    'update:search',
    'search',
    'create',
    'export',
    'import',
    'page-change',
    'load-more',
]);

const { t } = useI18n();
const auth = useAuthStore();

function onTableScroll(e) {
    if (!props.scrollMode || props.loading) return;
    const el = e.target;
    if (el.scrollTop + el.clientHeight >= el.scrollHeight - 40) {
        emit('load-more');
    }
}
</script>

<template>
    <div>
        <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-4">
            <h1 class="text-h5 font-weight-bold">{{ title }}</h1>
            <div class="d-flex ga-2">
                <v-btn
                    v-if="moduleConfig.api.export && auth.can(moduleConfig.idAction.export)"
                    variant="outlined"
                    color="secondary"
                    prepend-icon="mdi-download"
                    @click="emit('export')"
                >
                    Export CSV
                </v-btn>
                <v-btn
                    v-if="moduleConfig.api.import && auth.can(moduleConfig.idAction.import)"
                    variant="outlined"
                    color="info"
                    prepend-icon="mdi-upload"
                    @click="emit('import')"
                >
                    Import
                </v-btn>
                <v-btn
                    v-if="auth.can(moduleConfig.idAction.create)"
                    color="primary"
                    prepend-icon="mdi-plus"
                    @click="emit('create')"
                >
                    {{ t('app.create') }}
                </v-btn>
            </div>
        </div>

        <v-alert v-if="errorMsg" type="error" variant="tonal" class="mb-3" closable>{{ errorMsg }}</v-alert>
        <v-alert v-if="successMsg" type="success" variant="tonal" class="mb-3" closable>{{ successMsg }}</v-alert>

        <v-card class="pa-4">
            <div class="d-flex flex-wrap align-center ga-3 mb-4">
                <v-text-field
                    :model-value="search"
                    :label="t('app.search')"
                    prepend-inner-icon="mdi-magnify"
                    style="max-width: 340px;"
                    clearable
                    @update:model-value="emit('update:search', $event)"
                    @keyup.enter="emit('search')"
                />
                <slot name="filters" />
                <v-btn color="primary" variant="tonal" prepend-icon="mdi-filter" @click="emit('search')">
                    Lọc
                </v-btn>
            </div>

            <v-progress-linear v-if="loading" indeterminate color="primary" class="mb-2" />

            <div :style="scrollMode ? 'max-height: 60vh; overflow-y: auto;' : ''" @scroll="onTableScroll">
                <slot name="table" />
            </div>

            <div v-if="!scrollMode && pagination.lastPage > 1" class="d-flex justify-space-between align-center mt-4">
                <span class="text-caption text-medium-emphasis">Tổng: {{ pagination.total }} bản ghi</span>
                <v-pagination
                    :model-value="pagination.page"
                    :length="pagination.lastPage"
                    density="compact"
                    @update:model-value="emit('page-change', $event)"
                />
            </div>

            <div v-if="scrollMode && pagination.page < pagination.lastPage" class="text-center mt-3">
                <v-btn variant="text" color="primary" :loading="loading" @click="emit('load-more')">
                    Tải thêm dữ liệu...
                </v-btn>
            </div>
        </v-card>
    </div>
</template>
