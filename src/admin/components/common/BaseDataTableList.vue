<template>
    <div class="base-page base-data-table-list">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">{{ title }}</h1>
                <p v-if="subtitle" class="base-page-subtitle">{{ subtitle }}</p>
            </div>
            <div class="d-flex flex-wrap align-center ga-2">
                <slot name="toolbar-actions" />
                <v-btn
                    v-if="canImport && importApi"
                    variant="tonal"
                    color="secondary"
                    prepend-icon="mdi-file-import-outline"
                    @click="importDialog = true"
                >
                    Nhập Excel
                </v-btn>
                <v-btn
                    v-if="canExport && exportApi"
                    variant="tonal"
                    color="success"
                    prepend-icon="mdi-file-excel-outline"
                    :loading="exporting"
                    @click="handleExport"
                >
                    Xuất Excel
                </v-btn>
                <v-btn
                    v-if="canCreate"
                    color="primary"
                    prepend-icon="mdi-plus"
                    @click="emit('create')"
                >
                    {{ createText }}
                </v-btn>
            </div>
        </div>

        <v-card rounded="lg" elevation="1" class="pa-4 base-table-card">
            <div class="d-flex flex-wrap align-center ga-3 mb-4">
                <v-text-field
                    v-model="search"
                    :placeholder="searchPlaceholder"
                    prepend-inner-icon="mdi-magnify"
                    density="compact"
                    variant="outlined"
                    hide-details
                    clearable
                    style="min-width: 260px; max-width: 360px"
                    @keyup.enter="reload(1)"
                    @click:clear="reload(1)"
                />
                <slot name="filters" :reload="() => reload(1)" />
                <v-btn color="primary" variant="tonal" prepend-icon="mdi-magnify" @click="reload(1)">
                    Tìm kiếm
                </v-btn>
            </div>

            <v-data-table-server
                v-model:items-per-page="perPage"
                v-model:page="page"
                :headers="computedHeaders"
                :items="items"
                :items-length="total"
                :loading="loading"
                :fixed-header="fixedHeader"
                density="comfortable"
                class="base-scrollable-table"
                @update:options="fetchData"
            >
                <template v-for="(_, slotName) in $slots" :key="slotName" #[slotName]="slotProps">
                    <slot :name="slotName" v-bind="slotProps" />
                </template>

                <template #item._actions="{ item }">
                    <div class="d-flex justify-end ga-1">
                        <slot name="row-actions" :item="item" />
                        <v-btn
                            v-if="canUpdate"
                            icon="mdi-pencil"
                            size="small"
                            variant="text"
                            color="primary"
                            title="Chỉnh sửa"
                            @click="emit('edit', item)"
                        />
                        <v-btn
                            v-if="canDelete"
                            icon="mdi-delete"
                            size="small"
                            variant="text"
                            color="error"
                            title="Xóa"
                            @click="handleDelete(item)"
                        />
                    </div>
                </template>
            </v-data-table-server>
        </v-card>

        <ImportExcelDialogComponent
            v-model="importDialog"
            :template-url="templateUrl"
            :loading="importing"
            @submit="handleImport"
        />
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';
import { modal, showRequestError, showSuccess } from '@/utils/swal';
import ImportExcelDialogComponent from '@/components/inputs/ImportExcelDialogComponent.vue';

const props = defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    apiUrl: { type: String, required: true },
    deleteApiUrl: { type: String, default: '' },
    importApi: { type: String, default: '' },
    exportApi: { type: String, default: '' },
    templateUrl: { type: String, default: '' },
    headers: { type: Array, default: () => [] },
    extraParams: { type: Object, default: () => ({}) },
    module: { type: String, default: '' },
    permissions: { type: Object, default: () => ({}) },
    createText: { type: String, default: 'Thêm mới' },
    searchPlaceholder: { type: String, default: 'Tìm kiếm...' },
    showActionsColumn: { type: Boolean, default: true },
    actionsWidth: { type: [Number, String], default: 120 },
    fixedHeader: { type: Boolean, default: true },
});

const emit = defineEmits(['create', 'edit', 'deleted', 'loaded']);
const auth = useAuthStore();

const items = ref([]);
const total = ref(0);
const page = ref(1);
const perPage = ref(15);
const search = ref('');
const loading = ref(false);
const exporting = ref(false);
const importing = ref(false);
const importDialog = ref(false);

function resolvePerm(action) {
    if (props.permissions[action]) return props.permissions[action];
    if (props.module) return `${props.module}.${action}`;
    return '';
}

const canCreate = computed(() => {
    const code = resolvePerm('create');
    return !code || auth.hasPermission(code);
});
const canUpdate = computed(() => {
    const code = resolvePerm('update');
    return !code || auth.hasPermission(code);
});
const canDelete = computed(() => {
    const code = resolvePerm('delete');
    return !code || auth.hasPermission(code);
});
const canImport = computed(() => {
    const code = resolvePerm('import');
    return !code || auth.hasPermission(code);
});
const canExport = computed(() => {
    const code = resolvePerm('export');
    return !code || auth.hasPermission(code);
});

function toCssSize(val) {
    if (val === undefined || val === null || val === '') return undefined;
    return typeof val === 'number' ? `${val}px` : String(val);
}

function normalizeHeader(header) {
    const width = toCssSize(header.width);
    const minWidth = toCssSize(header.minWidth ?? header.min_width ?? header.width);
    const maxWidth = toCssSize(header.maxWidth ?? header.max_width);

    const sizeStyle = {};
    if (width) sizeStyle.width = width;
    if (minWidth) sizeStyle.minWidth = minWidth;
    if (maxWidth) sizeStyle.maxWidth = maxWidth;

    return {
        ...header,
        ...(width ? { width } : {}),
        ...(minWidth ? { minWidth } : {}),
        ...(maxWidth ? { maxWidth } : {}),
        headerProps: {
            ...(header.headerProps || {}),
            style: {
                ...sizeStyle,
                ...(header.headerProps?.style || {}),
            },
        },
        cellProps: {
            ...(header.cellProps || {}),
            style: {
                ...sizeStyle,
                ...(header.cellProps?.style || {}),
            },
        },
    };
}

const computedHeaders = computed(() => {
    const list = (props.headers || []).map(normalizeHeader);
    if (!props.showActionsColumn) return list;
    const hasActions = list.some((h) => h.key === '_actions');
    if (hasActions) return list;
    return [
        ...list,
        normalizeHeader({
            title: 'Thao tác',
            key: '_actions',
            sortable: false,
            align: 'end',
            width: props.actionsWidth,
        }),
    ];
});

async function fetchData() {
    loading.value = true;
    try {
        const params = {
            page: page.value,
            per_page: perPage.value,
            search: search.value || undefined,
            ...props.extraParams,
        };
        const { data } = await api.get(props.apiUrl, { params });
        items.value = data.data || [];
        total.value = data.total ?? items.value.length;
        emit('loaded', items.value);
    } catch (e) {
        showRequestError(e, 'Tải dữ liệu thất bại', 'Không thể tải danh sách dữ liệu.');
    } finally {
        loading.value = false;
    }
}

function reload(targetPage = null) {
    if (targetPage !== null) page.value = targetPage;
    fetchData();
}

async function handleDelete(item) {
    const res = await modal({
        icon: 'question',
        title: 'Xác nhận xóa',
        text: 'Bạn có chắc chắn muốn xóa bản ghi này?',
        showCancelButton: true,
    });
    if (!res.isConfirmed) return;

    const base = props.deleteApiUrl || props.apiUrl;
    try {
        await api.delete(`${base}/${item.id}`);
        await showSuccess('Thành công', 'Đã xóa bản ghi thành công.');
        emit('deleted', item);
        fetchData();
    } catch (e) {
        showRequestError(e, 'Xóa thất bại', 'Không thể xóa bản ghi này.');
    }
}

async function handleImport(file) {
    importing.value = true;
    try {
        const fd = new FormData();
        fd.append('file', file);
        await api.post(props.importApi, fd, { headers: { 'Content-Type': 'multipart/form-data' } });
        importDialog.value = false;
        await showSuccess('Thành công', 'Nhập dữ liệu Excel thành công.');
        reload(1);
    } catch (e) {
        showRequestError(e, 'Nhập Excel thất bại', 'Không thể nhập dữ liệu từ tệp Excel.');
    } finally {
        importing.value = false;
    }
}

async function handleExport() {
    exporting.value = true;
    try {
        const res = await api.get(props.exportApi, {
            params: { search: search.value || undefined, ...props.extraParams },
            responseType: 'blob',
        });
        const url = window.URL.createObjectURL(new Blob([res.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `export-${Date.now()}.xlsx`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
    } catch (e) {
        showRequestError(e, 'Xuất Excel thất bại', 'Không thể xuất dữ liệu Excel.');
    } finally {
        exporting.value = false;
    }
}

defineExpose({ reload, fetchData });
</script>

<style scoped>
.base-table-card {
    display: flex;
    flex-direction: column;
    min-height: calc(100vh - 200px);
}

.base-table-card :deep(.v-data-table) {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
}

.base-table-card :deep(.v-table__wrapper) {
    flex: 1 1 auto;
    min-height: 420px;
    overflow-x: auto !important;
    -webkit-overflow-scrolling: touch;
}

.base-table-card :deep(.base-scrollable-table table) {
    width: max-content;
    min-width: 100%;
    table-layout: auto;
}

.base-table-card :deep(.base-scrollable-table thead th) {
    white-space: nowrap;
}

@media (max-width: 767px) {
    .base-table-card {
        min-height: calc(100dvh - 240px);
    }

    .base-table-card :deep(.v-table__wrapper) {
        min-height: 280px;
    }
}
</style>
