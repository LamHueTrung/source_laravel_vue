<template>
    <div class="base-page dvhc-page">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">Quản lý đơn vị hành chính</h1>
                <p class="base-page-subtitle">Cây phân cấp đơn vị hành chính, mã địa giới và dữ liệu bản đồ GIS</p>
            </div>
            <div class="d-flex flex-wrap align-center ga-2">
                <v-btn
                    v-if="canCreate"
                    color="primary"
                    prepend-icon="mdi-plus"
                    @click="goToCreate()"
                >
                    Thêm mới
                </v-btn>
            </div>
        </div>

        <v-card rounded="lg" elevation="1" class="pa-4 dvhc-card">
            <!-- Thanh tìm kiếm & lọc -->
            <div class="d-flex flex-wrap align-center ga-3 mb-4">
                <v-text-field
                    v-model="keyword"
                    placeholder="Tìm theo tên, mã ĐVHC hoặc mô tả..."
                    prepend-inner-icon="mdi-magnify"
                    density="compact"
                    variant="outlined"
                    hide-details
                    clearable
                    style="min-width: 260px; max-width: 360px"
                    @keyup.enter="handleSearch"
                    @click:clear="handleClearSearch"
                />

                <v-autocomplete
                    v-model="selectedRoot"
                    :items="parentOptions"
                    item-title="displayName"
                    item-value="ProvinceCode"
                    placeholder="Tất cả đơn vị cấp trên"
                    density="compact"
                    variant="outlined"
                    hide-details
                    clearable
                    style="min-width: 240px; max-width: 320px"
                    @update:model-value="handleSearch"
                />

                <v-btn
                    color="primary"
                    variant="tonal"
                    prepend-icon="mdi-magnify"
                    :loading="loading"
                    @click="handleSearch"
                >
                    Tìm kiếm
                </v-btn>

                <div class="ml-auto d-flex align-center ga-2">
                    <v-btn size="small" variant="text" color="primary" prepend-icon="mdi-unfold-more-horizontal" @click="expandAll">
                        Mở rộng
                    </v-btn>
                    <v-btn size="small" variant="text" color="secondary" prepend-icon="mdi-unfold-less-horizontal" @click="collapseAll">
                        Thu gọn
                    </v-btn>
                    <v-chip color="primary" variant="tonal" size="small">
                        Tổng: {{ flatVisibleRows.length }} đơn vị
                    </v-chip>
                </div>
            </div>

            <!-- Bảng cây phân cấp (height 100% + scroll loading) -->
            <div ref="tableWrapperRef" class="dvhc-table-wrapper" @scroll.passive="onTableScroll">
                <v-table density="comfortable" fixed-header class="dvhc-tree-table">
                    <thead>
                        <tr>
                            <th>TÊN ĐƠN VỊ HÀNH CHÍNH</th>
                            <th style="width: 140px">MÃ ĐVHC</th>
                            <th style="width: 220px">TÊN TIẾNG ANH</th>
                            <th style="width: 150px" class="text-center">DỮ LIỆU GIS</th>
                            <th style="width: 140px" class="text-end">THAO TÁC</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="loading && flatVisibleRows.length === 0">
                            <td colspan="5" class="text-center py-8">
                                <v-progress-circular indeterminate color="primary" size="28" />
                                <div class="text-caption text-medium-emphasis mt-2">Đang tải cây đơn vị hành chính...</div>
                            </td>
                        </tr>

                        <tr v-else-if="flatVisibleRows.length === 0">
                            <td colspan="5" class="text-center py-10 text-medium-emphasis">
                                Chưa có dữ liệu đơn vị hành chính.
                            </td>
                        </tr>

                        <tr v-for="row in flatVisibleRows" :key="row.ProvinceCode" class="dvhc-row">
                            <td>
                                <div
                                    class="d-flex align-center"
                                    :style="{ paddingLeft: `${(row.depth - 1) * 24}px` }"
                                >
                                    <v-btn
                                        v-if="row.children && row.children.length > 0"
                                        :icon="expandedCodes.has(row.ProvinceCode) ? 'mdi-chevron-down' : 'mdi-chevron-right'"
                                        size="x-small"
                                        variant="text"
                                        class="mr-1 dvhc-toggle-btn"
                                        @click="toggleExpand(row.ProvinceCode)"
                                    />
                                    <span v-else class="dvhc-leaf-spacer mr-1" />

                                    <v-icon
                                        size="18"
                                        class="mr-2"
                                        :color="row.depth === 1 ? 'primary' : row.depth === 2 ? 'info' : 'secondary'"
                                    >
                                        {{ row.depth === 1 ? 'mdi-city-variant-outline' : row.depth === 2 ? 'mdi-domain' : 'mdi-map-marker-outline' }}
                                    </v-icon>

                                    <div>
                                        <span :class="row.depth === 1 ? 'font-weight-bold' : 'font-weight-medium'">
                                            {{ row.ProvinceName }}
                                        </span>
                                        <span v-if="row.children_count > 0" class="text-caption text-medium-emphasis ml-1">
                                            ({{ row.children_count }})
                                        </span>
                                        <div v-if="row.Description" class="text-caption text-medium-emphasis">
                                            {{ row.Description }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <code class="dvhc-code">{{ row.ProvinceCode }}</code>
                            </td>

                            <td class="text-body-2 text-medium-emphasis">
                                {{ row.ProvinceName_en || '—' }}
                            </td>

                            <td class="text-center">
                                <v-chip
                                    v-if="row.has_polygon"
                                    size="small"
                                    color="success"
                                    variant="tonal"
                                    prepend-icon="mdi-vector-polygon"
                                >
                                    Có GIS
                                </v-chip>
                                <v-chip
                                    v-else
                                    size="small"
                                    color="secondary"
                                    variant="tonal"
                                >
                                    Chưa có
                                </v-chip>
                            </td>

                            <td class="text-end">
                                <div class="d-flex justify-end ga-1">
                                    <v-btn
                                        v-if="canCreate"
                                        icon="mdi-plus"
                                        size="small"
                                        variant="text"
                                        color="success"
                                        title="Thêm đơn vị con"
                                        @click="goToCreate(row.ProvinceCode)"
                                    />
                                    <v-btn
                                        v-if="canUpdate"
                                        icon="mdi-pencil"
                                        size="small"
                                        variant="text"
                                        color="primary"
                                        title="Chỉnh sửa"
                                        @click="goToEdit(row)"
                                    />
                                    <v-btn
                                        v-if="canDelete"
                                        icon="mdi-delete"
                                        size="small"
                                        variant="text"
                                        color="error"
                                        title="Xóa"
                                        @click="handleDelete(row)"
                                    />
                                </div>
                            </td>
                        </tr>
                        <tr v-if="loadingMore">
                            <td colspan="5" class="text-center py-4">
                                <v-progress-circular indeterminate color="primary" size="22" class="mr-2" />
                                <span class="text-caption text-medium-emphasis">Đang tải thêm dữ liệu...</span>
                            </td>
                        </tr>
                    </tbody>
                </v-table>
            </div>
        </v-card>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';
import { modal, showRequestError, showSuccess } from '@/utils/swal';

const router = useRouter();
const auth = useAuthStore();

const canCreate = computed(() => auth.hasPermission('don_vi_hanh_chinh.create'));
const canUpdate = computed(() => auth.hasPermission('don_vi_hanh_chinh.update'));
const canDelete = computed(() => auth.hasPermission('don_vi_hanh_chinh.delete'));

const loading = ref(false);
const loadingMore = ref(false);
const tableWrapperRef = ref(null);
const keyword = ref('');
const selectedRoot = ref(null);
const parentList = ref([]);
const treeItems = ref([]);
const expandedCodes = ref(new Set());
const pagination = ref({ total: 0, page: 1, pagelimit: 50, has_more: false, total_pages: 0 });

const parentOptions = computed(() =>
    parentList.value.map((p) => ({
        ProvinceCode: p.ProvinceCode,
        displayName: `${p.ProvinceName} (${p.ProvinceCode})`,
    }))
);

const flatVisibleRows = computed(() => {
    const result = [];
    const walk = (nodes, depth = 1) => {
        for (const node of nodes || []) {
            result.push({ ...node, depth });
            if (node.children?.length && expandedCodes.value.has(node.ProvinceCode)) {
                walk(node.children, depth + 1);
            }
        }
    };
    walk(treeItems.value, 1);
    return result;
});

function toggleExpand(code) {
    const next = new Set(expandedCodes.value);
    if (next.has(code)) next.delete(code);
    else next.add(code);
    expandedCodes.value = next;
}

function expandAll() {
    const next = new Set();
    const walk = (nodes) => {
        for (const n of nodes || []) {
            if (n.children?.length) {
                next.add(n.ProvinceCode);
                walk(n.children);
            }
        }
    };
    walk(treeItems.value);
    expandedCodes.value = next;
}

function collapseAll() {
    expandedCodes.value = new Set();
}

async function fetchParents() {
    try {
        const { data } = await api.get('/don-vi-hanh-chinh/parents', { params: { root_code: 'all' } });
        parentList.value = data?.data || [];
    } catch {
        parentList.value = [];
    }
}

async function fetchTree(page = 1, append = false) {
    if (append) loadingMore.value = true;
    else loading.value = true;

    try {
        const { data } = await api.get('/don-vi-hanh-chinh/tree', {
            params: {
                keyword: keyword.value || undefined,
                root_code: selectedRoot.value || 'all',
                page,
                pagelimit: 50,
            },
        });
        const items = data?.data || [];
        treeItems.value = append ? [...treeItems.value, ...items] : items;
        pagination.value = data?.pagination || pagination.value;

        // Tự mở rộng node cấp 1 để nhìn thấy ngay danh sách con
        if (!append && items.length > 0) {
            const next = new Set(expandedCodes.value);
            if (keyword.value) {
                expandAll();
            } else {
                items.forEach((n) => next.add(n.ProvinceCode));
                expandedCodes.value = next;
            }
        }
    } catch (e) {
        showRequestError(e, 'Tải dữ liệu thất bại', 'Không thể tải danh sách đơn vị hành chính.');
    } finally {
        loading.value = false;
        loadingMore.value = false;
    }
}

function handleSearch() {
    fetchTree(1, false);
}

function handleClearSearch() {
    keyword.value = '';
    fetchTree(1, false);
}

function onTableScroll(evt) {
    const el = evt?.target || tableWrapperRef.value;
    if (!el || loading.value || loadingMore.value || !pagination.value.has_more) return;
    if (el.scrollTop + el.clientHeight >= el.scrollHeight - 80) {
        loadMore();
    }
}

function loadMore() {
    if (pagination.value.has_more && !loadingMore.value) {
        fetchTree(pagination.value.page + 1, true);
    }
}

function goToCreate(parentCode = null) {
    router.push({
        path: '/don-vi-hanh-chinh/create',
        query: parentCode ? { parent_code: parentCode } : {},
    });
}

function goToEdit(item) {
    router.push(`/don-vi-hanh-chinh/edit/${item.id}`);
}

async function handleDelete(item) {
    const res = await modal({
        icon: 'question',
        title: 'Xác nhận xóa',
        text: `Bạn có chắc chắn muốn xóa đơn vị hành chính "${item.ProvinceName}"?`,
        showCancelButton: true,
    });
    if (!res.isConfirmed) return;

    try {
        await api.delete(`/don-vi-hanh-chinh/${item.id}`);
        await showSuccess('Thành công', 'Đã xóa đơn vị hành chính thành công.');
        fetchTree(1, false);
        fetchParents();
    } catch (e) {
        showRequestError(e, 'Xóa thất bại', 'Không thể xóa đơn vị hành chính này.');
    }
}

onMounted(() => {
    fetchParents();
    fetchTree(1, false);
});
</script>

<style scoped>
.dvhc-page {
    height: calc(100vh - 96px);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.dvhc-card {
    flex: 1 1 auto;
    min-height: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.dvhc-table-wrapper {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    border: 1px solid rgba(15, 23, 42, 0.06);
    border-radius: 8px;
}

.dvhc-tree-table {
    height: 100%;
}

.dvhc-toggle-btn {
    width: 24px !important;
    height: 24px !important;
    min-width: 24px !important;
    background: transparent !important;
}

.dvhc-leaf-spacer {
    display: inline-block;
    width: 24px;
}

.dvhc-code {
    background: #f1f5f9;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 12.5px;
    color: #334155;
}
</style>
