<template>
    <div class="base-page">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">{{ t('system.auditLogs.title') }}</h1>
                <p class="base-page-subtitle">{{ t('system.auditLogs.subtitle') }}</p>
            </div>
        </div>

        <div class="base-card">
            <div class="base-filter-bar">
                <v-text-field v-model="filters.username" :label="t('system.auditLogs.username')" density="compact" variant="outlined" hide-details style="max-width: 200px" />
                <v-text-field v-model="filters.module" :label="t('system.auditLogs.module')" density="compact" variant="outlined" hide-details style="max-width: 180px" />
                <v-text-field v-model="filters.ip_address" :label="t('system.auditLogs.ipAddress')" density="compact" variant="outlined" hide-details style="max-width: 180px" />
                <v-btn color="primary" variant="tonal" @click="fetchLogs">{{ t('common.filter') }}</v-btn>
            </div>

            <v-data-table :headers="headers" :items="items" :loading="loading" item-value="id" density="comfortable">
                <template #item.status_code="{ item }">
                    <v-chip :color="item.status_code < 400 ? 'success' : 'error'" size="small">
                        {{ item.status_code || '-' }}
                    </v-chip>
                </template>
                <template #item.detail="{ item }">
                    <v-btn icon="mdi-eye-outline" size="small" variant="text" color="primary" @click="selected = item" />
                </template>
            </v-data-table>
        </div>

        <v-dialog :model-value="Boolean(selected)" max-width="760" @update:model-value="selected = null">
            <v-card v-if="selected" class="pa-4">
                <v-card-title class="text-subtitle-1 font-weight-bold">
                    {{ t('system.auditLogs.detailTitle', { id: selected.id }) }} ({{ selected.http_method }} {{ selected.module }})
                </v-card-title>
                <v-card-text>
                    <p><strong>{{ t('system.auditLogs.requestId') }}:</strong> {{ selected.request_id || '-' }}</p>
                    <p><strong>{{ t('system.auditLogs.url') }}:</strong> {{ selected.url || '-' }}</p>
                    <p><strong>{{ t('system.auditLogs.ipDuration') }}:</strong> {{ selected.ip_address }} — {{ selected.duration_ms ?? 0 }} ms</p>
                    <v-divider class="my-3" />
                    <div class="text-caption font-weight-bold mb-1">{{ t('system.auditLogs.newValues') }}:</div>
                    <pre class="pa-3 rounded bg-grey-lighten-4" style="max-height: 280px; overflow: auto; font-size: 12px">{{ JSON.stringify(selected.new_values, null, 2) }}</pre>
                </v-card-text>
                <v-card-actions class="justify-end">
                    <v-btn variant="text" @click="selected = null">{{ t('common.close') }}</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import api from '@/plugins/axios';

const { t } = useI18n();
const items = ref([]);
const loading = ref(false);
const selected = ref(null);
const filters = reactive({ username: '', module: '', ip_address: '' });

const headers = computed(() => [
    { title: t('system.auditLogs.time'), key: 'created_at', width: 170 },
    { title: t('system.auditLogs.username'), key: 'username', minWidth: 150 },
    { title: t('system.auditLogs.module'), key: 'module', minWidth: 150 },
    { title: t('system.auditLogs.method'), key: 'http_method', width: 110 },
    { title: t('common.status'), key: 'status_code', width: 120 },
    { title: t('system.auditLogs.ipAddress'), key: 'ip_address', width: 140 },
    { title: t('common.detail'), key: 'detail', sortable: false, align: 'end', width: 100 },
]);

async function fetchLogs() {
    loading.value = true;
    try {
        const { data } = await api.get('/audit-logs', { params: filters });
        items.value = data.data || [];
    } finally {
        loading.value = false;
    }
}

onMounted(fetchLogs);
</script>
