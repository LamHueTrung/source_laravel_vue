<template>
    <v-card class="rounded-lg elevation-1 pa-4">
        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
            <div>
                <h2 class="text-h6 font-weight-bold">Quản lý Vùng dừa</h2>
                <div class="text-body-2 text-medium-emphasis">
                    Quản lý phân loại vùng trồng dừa và dữ liệu không gian Polygon GIS (đồng bộ từ GeoServer WFS hoặc vẽ trực tiếp)
                </div>
            </div>
            <v-btn
                v-if="auth.hasPermission('vung_dua.create')"
                color="primary"
                prepend-icon="mdi-plus"
                @click="router.push({ name: 'vung-dua-create' })"
            >
                Thêm mới
            </v-btn>
        </div>

        <v-row dense class="mb-3">
            <v-col cols="12" md="5">
                <v-text-field
                    v-model="filters.keyword"
                    label="Tìm theo mã vùng, tên vùng dừa..."
                    prepend-inner-icon="mdi-magnify"
                    variant="outlined"
                    density="compact"
                    clearable
                    hide-details
                    @keyup.enter="loadData(1)"
                    @click:clear="loadData(1)"
                />
            </v-col>
            <v-col cols="6" md="3">
                <v-select
                    v-model="filters.classification"
                    :items="classificationOptions"
                    item-title="title"
                    item-value="value"
                    label="Phân loại vùng dừa"
                    variant="outlined"
                    density="compact"
                    clearable
                    hide-details
                    @update:model-value="loadData(1)"
                />
            </v-col>
            <v-col cols="6" md="2">
                <v-select
                    v-model="filters.trang_thai"
                    :items="trangThaiOptions"
                    item-title="title"
                    item-value="value"
                    label="Trạng thái"
                    variant="outlined"
                    density="compact"
                    clearable
                    hide-details
                    @update:model-value="loadData(1)"
                />
            </v-col>
            <v-col cols="12" md="2">
                <v-btn color="primary" variant="tonal" block @click="loadData(1)">
                    Lọc
                </v-btn>
            </v-col>
        </v-row>

        <v-data-table
            :headers="headers"
            :items="items"
            :loading="loading"
            :items-per-page="pagination.per_page"
            hide-default-footer
            density="comfortable"
            class="border rounded"
        >
            <template #item.classification="{ item }">
                <v-chip size="small" :color="colorClassification(item.classification)" variant="tonal">
                    {{ labelClassification(item.classification) }}
                </v-chip>
            </template>

            <template #item.has_polygon="{ item }">
                <v-chip v-if="item.has_polygon" size="small" color="success" variant="tonal">
                    {{ item.geometry_type || 'Polygon' }}
                </v-chip>
                <span v-else class="text-medium-emphasis text-caption">Chưa có</span>
            </template>

            <template #item.actions="{ item }">
                <div class="d-flex justify-end ga-1">
                    <v-btn
                        v-if="auth.hasPermission('vung_dua.update')"
                        icon="mdi-pencil-outline"
                        size="small"
                        variant="text"
                        color="primary"
                        title="Cập nhật & Xem Polygon"
                        @click="router.push({ name: 'vung-dua-edit', params: { id: item.id } })"
                    />
                    <v-btn
                        v-if="auth.hasPermission('vung_dua.delete')"
                        icon="mdi-delete-outline"
                        size="small"
                        variant="text"
                        color="error"
                        title="Xóa"
                        @click="handleDelete(item)"
                    />
                </div>
            </template>
        </v-data-table>

        <div class="d-flex align-center justify-space-between mt-4">
            <div class="text-body-2 text-medium-emphasis">
                Tổng số: <strong>{{ pagination.total }}</strong> vùng dừa
            </div>
            <v-pagination
                v-model="pagination.page"
                :length="pagination.total_pages"
                :total-visible="7"
                density="comfortable"
                @update:model-value="loadData"
            />
        </div>
    </v-card>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';
import { modal, showRequestError, showSuccess } from '@/utils/swal';

const router = useRouter();
const auth = useAuthStore();

const loading = ref(false);
const items = ref([]);

const filters = reactive({
    keyword: '',
    classification: null,
    trang_thai: null,
});

const pagination = reactive({
    page: 1,
    per_page: 15,
    total: 0,
    total_pages: 1,
});

const headers = [
    { title: 'Mã vùng', key: 'ma_vung', width: 150 },
    { title: 'Tên vùng dừa', key: 'ten_vung' },
    { title: 'Phân loại', key: 'classification', width: 190 },
    { title: 'Diện tích (ha)', key: 'dien_tich_ha', width: 130 },
    { title: 'Polygon GIS', key: 'has_polygon', width: 130 },
    { title: 'Thao tác', key: 'actions', sortable: false, align: 'end', width: 110 },
];

const classificationOptions = [
    { title: 'Chưa phân loại', value: 'unclassified' },
    { title: 'Dừa thông thường', value: 'conventional' },
    { title: 'Quy hoạch hữu cơ', value: 'organic_planned' },
    { title: 'Đang chuyển đổi hữu cơ', value: 'organic_converting' },
    { title: 'Đạt chứng nhận hữu cơ', value: 'organic_certified' },
];

const trangThaiOptions = [
    { title: 'Đang hoạt động', value: 'active' },
    { title: 'Tạm ngưng', value: 'inactive' },
];

const labelClassification = (val) => classificationOptions.find((o) => o.value === val)?.title || val;
const colorClassification = (val) => {
    if (val === 'organic_certified') return 'success';
    if (val === 'organic_converting') return 'warning';
    if (val === 'organic_planned') return 'info';
    return 'green';
};

const loadData = async (page = pagination.page) => {
    loading.value = true;
    try {
        const { data } = await api.get('/vung-dua', {
            params: {
                page,
                per_page: pagination.per_page,
                keyword: filters.keyword || undefined,
                classification: filters.classification || undefined,
                trang_thai: filters.trang_thai || undefined,
            },
        });
        items.value = data.data || [];
        pagination.page = data.pagination?.page || 1;
        pagination.total = data.pagination?.total || 0;
        pagination.total_pages = Math.max(1, data.pagination?.total_pages || 1);
    } catch (error) {
        showRequestError(error, 'Không thể tải danh sách vùng dừa.');
    } finally {
        loading.value = false;
    }
};

const handleDelete = async (item) => {
    const res = await modal({
        icon: 'question',
        title: 'Xác nhận xóa',
        text: `Bạn có chắc muốn xóa "${item.ten_vung}"?`,
        confirmButtonText: 'Xóa',
    });
    if (!res?.isConfirmed) return;

    try {
        await api.delete(`/vung-dua/${item.id}`);
        showSuccess('Xóa vùng dừa thành công.');
        loadData(pagination.page);
    } catch (error) {
        showRequestError(error, 'Không thể xóa vùng dừa.');
    }
};

onMounted(() => {
    loadData(1);
});
</script>
