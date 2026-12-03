<template>
    <v-card class="rounded-lg elevation-1 pa-4">
        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
            <div>
                <h2 class="text-h6 font-weight-bold">Quản lý Địa điểm & Đo đạc GIS</h2>
                <div class="text-body-2 text-medium-emphasis">
                    Quản lý tọa độ, Polygon, diện tích, chu vi của Nhà, Vườn, Khu vực, Sự kiện và hiển thị trên Bản đồ Tổng quan
                </div>
            </div>
            <v-btn
                v-if="auth.hasPermission('dia_diem_gis.create')"
                color="primary"
                prepend-icon="mdi-plus"
                @click="router.push({ name: 'dia-diem-gis-create' })"
            >
                Thêm địa điểm
            </v-btn>
        </div>

        <v-row dense class="mb-3">
            <v-col cols="12" md="4">
                <v-text-field
                    v-model="filters.keyword"
                    label="Tìm theo mã, tên địa điểm, địa chỉ..."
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
                    v-model="filters.loai_dia_diem"
                    :items="loaiOptions"
                    item-title="title"
                    item-value="value"
                    label="Loại địa điểm"
                    variant="outlined"
                    density="compact"
                    clearable
                    hide-details
                    @update:model-value="loadData(1)"
                />
            </v-col>
            <v-col cols="6" md="3">
                <v-select
                    v-model="filters.hien_thi_ban_do"
                    :items="[
                        { title: 'Đang hiển thị trên bản đồ', value: '1' },
                        { title: 'Đang ẩn trên bản đồ', value: '0' },
                    ]"
                    item-title="title"
                    item-value="value"
                    label="Hiển thị bản đồ"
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
            <template #item.loai_dia_diem="{ item }">
                <v-chip size="small" :style="{ backgroundColor: item.mau_sac + '22', color: item.mau_sac }">
                    {{ labelLoai(item.loai_dia_diem) }}
                </v-chip>
            </template>

            <template #item.dien_tich_m2="{ item }">
                <span v-if="item.dien_tich_m2">
                    {{ item.dien_tich_m2 >= 10000 ? `${(item.dien_tich_m2 / 10000).toFixed(2)} ha` : `${Math.round(item.dien_tich_m2).toLocaleString()} m²` }}
                </span>
                <span v-else class="text-medium-emphasis">—</span>
            </template>

            <template #item.hien_thi_ban_do="{ item }">
                <v-chip size="small" :color="item.hien_thi_ban_do ? 'success' : 'default'" variant="tonal">
                    {{ item.hien_thi_ban_do ? 'Hiển thị' : 'Ẩn' }}
                </v-chip>
            </template>

            <template #item.actions="{ item }">
                <div class="d-flex justify-end ga-1">
                    <v-btn
                        v-if="auth.hasPermission('dia_diem_gis.update')"
                        icon="mdi-pencil-outline"
                        size="small"
                        variant="text"
                        color="primary"
                        title="Cập nhật & Đo đạc GIS"
                        @click="router.push({ name: 'dia-diem-gis-edit', params: { id: item.id } })"
                    />
                    <v-btn
                        v-if="auth.hasPermission('dia_diem_gis.delete')"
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
                Tổng số: <strong>{{ pagination.total }}</strong> địa điểm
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
    loai_dia_diem: null,
    hien_thi_ban_do: null,
});

const pagination = reactive({
    page: 1,
    per_page: 15,
    total: 0,
    total_pages: 1,
});

const headers = [
    { title: 'Mã', key: 'ma_dia_diem', width: 130 },
    { title: 'Tên địa điểm', key: 'ten_dia_diem' },
    { title: 'Loại', key: 'loai_dia_diem', width: 130 },
    { title: 'Diện tích', key: 'dien_tich_m2', width: 130 },
    { title: 'Tọa độ', key: 'toado', width: 170 },
    { title: 'Bản đồ', key: 'hien_thi_ban_do', width: 110 },
    { title: 'Thao tác', key: 'actions', sortable: false, align: 'end', width: 110 },
];

const loaiOptions = [
    { title: 'Nhà ở / Công trình', value: 'nha' },
    { title: 'Vườn / Đất canh tác', value: 'vuon' },
    { title: 'Khu vực', value: 'khu_vuc' },
    { title: 'Sự kiện', value: 'su_kien' },
    { title: 'Địa điểm', value: 'dia_diem' },
    { title: 'Khác', value: 'khac' },
];

const labelLoai = (val) => loaiOptions.find((o) => o.value === val)?.title || val;

const loadData = async (page = pagination.page) => {
    loading.value = true;
    try {
        const { data } = await api.get('/dia-diem-gis', {
            params: {
                page,
                per_page: pagination.per_page,
                keyword: filters.keyword || undefined,
                loai_dia_diem: filters.loai_dia_diem || undefined,
                hien_thi_ban_do: filters.hien_thi_ban_do || undefined,
            },
        });
        items.value = data.data || [];
        pagination.page = data.pagination?.page || 1;
        pagination.total = data.pagination?.total || 0;
        pagination.total_pages = Math.max(1, data.pagination?.total_pages || 1);
    } catch (error) {
        showRequestError(error, 'Không thể tải danh sách địa điểm.');
    } finally {
        loading.value = false;
    }
};

const handleDelete = async (item) => {
    const res = await modal({
        icon: 'question',
        title: 'Xác nhận xóa',
        text: `Bạn có chắc muốn xóa địa điểm "${item.ten_dia_diem}"?`,
        confirmButtonText: 'Xóa',
    });
    if (!res?.isConfirmed) return;

    try {
        await api.delete(`/dia-diem-gis/${item.id}`);
        showSuccess('Xóa địa điểm thành công.');
        loadData(pagination.page);
    } catch (error) {
        showRequestError(error, 'Không thể xóa địa điểm.');
    }
};

onMounted(() => {
    loadData(1);
});
</script>
