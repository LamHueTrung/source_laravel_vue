<template>
    <v-card class="rounded-lg elevation-1 pa-4">
        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
            <div>
                <h2 class="text-h6 font-weight-bold">Quản lý Sông, Kênh rạch</h2>
                <div class="text-body-2 text-medium-emphasis">
                    Quản lý danh mục thủy hệ và dữ liệu không gian Polygon / LineString (đồng bộ từ OSM hoặc vẽ trực tiếp)
                </div>
            </div>
            <v-btn
                v-if="auth.hasPermission('song_kenh_rach.create')"
                color="primary"
                prepend-icon="mdi-plus"
                @click="router.push({ name: 'song-kenh-rach-create' })"
            >
                Thêm mới
            </v-btn>
        </div>

        <v-row dense class="mb-3">
            <v-col cols="12" md="4">
                <v-text-field
                    v-model="filters.keyword"
                    label="Tìm theo mã tuyến, tên sông/kênh, OSM ID..."
                    prepend-inner-icon="mdi-magnify"
                    variant="outlined"
                    density="compact"
                    clearable
                    hide-details
                    @keyup.enter="loadData(1)"
                    @click:clear="loadData(1)"
                />
            </v-col>
            <v-col cols="6" md="2">
                <v-select
                    v-model="filters.loai_thuy_he"
                    :items="loaiOptions"
                    item-title="title"
                    item-value="value"
                    label="Loại thủy hệ"
                    variant="outlined"
                    density="compact"
                    clearable
                    hide-details
                    @update:model-value="loadData(1)"
                />
            </v-col>
            <v-col cols="6" md="2">
                <v-select
                    v-model="filters.geometry_type"
                    :items="geometryOptions"
                    item-title="title"
                    item-value="value"
                    label="Hình học GIS"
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
            <v-col cols="6" md="2" class="d-flex ga-2">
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
            <template #item.loai_thuy_he="{ item }">
                <v-chip size="small" color="info" variant="tonal">
                    {{ labelLoai(item.loai_thuy_he) }}
                </v-chip>
            </template>

            <template #item.geometry_type="{ item }">
                <v-chip
                    v-if="item.has_polygon"
                    size="small"
                    :color="item.geometry_type === 'Polygon' || item.geometry_type === 'MultiPolygon' ? 'success' : 'primary'"
                    variant="tonal"
                >
                    {{ item.geometry_type || 'GeoJSON' }}
                </v-chip>
                <span v-else class="text-medium-emphasis text-caption">Chưa có</span>
            </template>

            <template #item.trang_thai="{ item }">
                <v-chip size="small" :color="colorTrangThai(item.trang_thai)" variant="tonal">
                    {{ labelTrangThai(item.trang_thai) }}
                </v-chip>
            </template>

            <template #item.actions="{ item }">
                <div class="d-flex justify-end ga-1">
                    <v-btn
                        v-if="auth.hasPermission('song_kenh_rach.update')"
                        icon="mdi-pencil-outline"
                        size="small"
                        variant="text"
                        color="primary"
                        title="Cập nhật & Xem Polygon"
                        @click="router.push({ name: 'song-kenh-rach-edit', params: { id: item.id } })"
                    />
                    <v-btn
                        v-if="auth.hasPermission('song_kenh_rach.delete')"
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
                Tổng số: <strong>{{ pagination.total }}</strong> tuyến sông, kênh rạch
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
    loai_thuy_he: null,
    geometry_type: null,
    trang_thai: null,
});

const pagination = reactive({
    page: 1,
    per_page: 15,
    total: 0,
    total_pages: 1,
});

const headers = [
    { title: 'Mã tuyến', key: 'ma_tuyen', width: 150 },
    { title: 'Tên sông / kênh rạch', key: 'ten_tuyen' },
    { title: 'Loại thủy hệ', key: 'loai_thuy_he', width: 130 },
    { title: 'Hình học GIS', key: 'geometry_type', width: 140 },
    { title: 'Tọa độ tâm', key: 'toado', width: 170 },
    { title: 'Trạng thái', key: 'trang_thai', width: 140 },
    { title: 'Thao tác', key: 'actions', sortable: false, align: 'end', width: 110 },
];

const loaiOptions = [
    { title: 'Sông', value: 'song' },
    { title: 'Kênh', value: 'kenh' },
    { title: 'Rạch', value: 'rach' },
    { title: 'Mương', value: 'muong' },
    { title: 'Hồ / Ao', value: 'ho_ao' },
    { title: 'Khác', value: 'khac' },
];

const geometryOptions = [
    { title: 'Polygon', value: 'Polygon' },
    { title: 'MultiPolygon', value: 'MultiPolygon' },
    { title: 'LineString', value: 'LineString' },
];

const trangThaiOptions = [
    { title: 'Bình thường', value: 'binh_thuong' },
    { title: 'Bồi lắng', value: 'boi_lang' },
    { title: 'Ô nhiễm', value: 'o_nhiem' },
    { title: 'Đang nạo vét', value: 'dang_nao_vet' },
];

const labelLoai = (val) => loaiOptions.find((o) => o.value === val)?.title || val;
const labelTrangThai = (val) => trangThaiOptions.find((o) => o.value === val)?.title || val;

const colorTrangThai = (val) => {
    if (val === 'binh_thuong') return 'success';
    if (val === 'boi_lang') return 'warning';
    if (val === 'o_nhiem') return 'error';
    if (val === 'dang_nao_vet') return 'info';
    return 'default';
};

const loadData = async (page = pagination.page) => {
    loading.value = true;
    try {
        const { data } = await api.get('/song-kenh-rach', {
            params: {
                page,
                per_page: pagination.per_page,
                keyword: filters.keyword || undefined,
                loai_thuy_he: filters.loai_thuy_he || undefined,
                geometry_type: filters.geometry_type || undefined,
                trang_thai: filters.trang_thai || undefined,
            },
        });
        items.value = data.data || [];
        pagination.page = data.pagination?.page || 1;
        pagination.total = data.pagination?.total || 0;
        pagination.total_pages = Math.max(1, data.pagination?.total_pages || 1);
    } catch (error) {
        showRequestError(error, 'Không thể tải danh sách sông, kênh rạch.');
    } finally {
        loading.value = false;
    }
};

const handleDelete = async (item) => {
    const res = await modal({
        icon: 'question',
        title: 'Xác nhận xóa',
        text: `Bạn có chắc muốn xóa "${item.ten_tuyen}"?`,
        confirmButtonText: 'Xóa',
    });
    if (!res?.isConfirmed) return;

    try {
        await api.delete(`/song-kenh-rach/${item.id}`);
        showSuccess('Xóa sông, kênh rạch thành công.');
        loadData(pagination.page);
    } catch (error) {
        showRequestError(error, 'Không thể xóa dữ liệu.');
    }
};

onMounted(() => {
    loadData(1);
});
</script>
