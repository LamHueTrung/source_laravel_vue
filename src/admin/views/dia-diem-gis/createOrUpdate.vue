<template>
    <BaseDynamicForm
        :title="isUpdate ? 'Cập nhật địa điểm GIS' : 'Thêm mới địa điểm GIS'"
        subtitle="Quản lý tọa độ, Polygon, định vị GPS, tự động tính diện tích & chu vi"
        :tabs="tabs"
        :saving="loadingSave"
        :readonly="!canSave"
        :submit-text="isUpdate ? 'Cập nhật' : 'Lưu địa điểm'"
        @cancel="goBack"
        @submit="submitForm"
    >
        <template #tab-general>
            <DynamicFormSection
                v-model="form"
                :fields="generalFields"
                :errors="errors"
            />
        </template>

        <template #tab-location>
            <GisMeasurePanel
                v-model:lat="form.lat"
                v-model:lng="form.lng"
                v-model:area-m2="form.dien_tich_m2"
                v-model:perimeter-m="form.chu_vi_m"
                :geojson="form.geojson"
                :readonly="!canSave"
            />

            <layoutThongTinViTri
                v-model:address="form.dia_chi"
                v-model:lat="form.lat"
                v-model:lng="form.lng"
                v-model:geojson="form.geojson"
                title="Vẽ Polygon & Chọn tọa độ địa điểm"
                :readonly="!canSave"
            />
        </template>
    </BaseDynamicForm>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';
import BaseDynamicForm from '@/components/common/BaseDynamicForm.vue';
import DynamicFormSection from '@/components/common/DynamicFormSection.vue';
import layoutThongTinViTri from '@/components/inputs/layoutThongTinViTri.vue';
import GisMeasurePanel from '@/components/map/GisMeasurePanel.vue';
import { showRequestError, showSuccess } from '@/utils/swal';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();

const recordId = computed(() => route.params.id || null);
const isUpdate = computed(() => Boolean(recordId.value));

const canSave = computed(() =>
    isUpdate.value
        ? auth.hasPermission('dia_diem_gis.update')
        : auth.hasPermission('dia_diem_gis.create')
);

const loadingSave = ref(false);
const errors = reactive({});

const tabs = [
    { key: 'general', label: 'Thông tin chung', icon: 'mdi-map-marker-outline' },
    { key: 'location', label: 'Bản đồ, GPS & Đo đạc', icon: 'mdi-ruler-square-compass' },
];

const form = reactive({
    ma_dia_diem: '',
    ten_dia_diem: '',
    loai_dia_diem: 'dia_diem',
    mau_sac: '#2563EB',
    dia_chi: '',
    province_code: '86',
    dien_tich_m2: null,
    chu_vi_m: null,
    hien_thi_ban_do: true,
    trang_thai: 'active',
    ghi_chu: '',
    lat: null,
    lng: null,
    geojson: null,
});

const generalFields = computed(() => [
    { name: 'ma_dia_diem', label: 'Mã địa điểm *', type: 'text', cols: 4, required: true },
    { name: 'ten_dia_diem', label: 'Tên địa điểm / khu vực *', type: 'text', cols: 8, required: true },
    {
        name: 'loai_dia_diem',
        label: 'Loại địa điểm *',
        type: 'select',
        cols: 4,
        options: [
            { title: 'Nhà ở / Công trình', value: 'nha' },
            { title: 'Vườn / Đất canh tác', value: 'vuon' },
            { title: 'Khu vực', value: 'khu_vuc' },
            { title: 'Sự kiện', value: 'su_kien' },
            { title: 'Địa điểm', value: 'dia_diem' },
            { title: 'Khác', value: 'khac' },
        ],
    },
    { name: 'mau_sac', label: 'Màu hiển thị (#HEX)', type: 'text', cols: 4 },
    {
        name: 'trang_thai',
        label: 'Trạng thái *',
        type: 'select',
        cols: 4,
        options: [
            { title: 'Đang hoạt động', value: 'active' },
            { title: 'Tạm ngưng', value: 'inactive' },
        ],
    },
    { name: 'dien_tich_m2', label: 'Diện tích (m² — tự tính từ Polygon)', type: 'number', cols: 4 },
    { name: 'chu_vi_m', label: 'Chu vi (m — tự tính từ Polygon)', type: 'number', cols: 4 },
    {
        name: 'hien_thi_ban_do',
        label: 'Hiển thị trên bản đồ tổng quan',
        type: 'select',
        cols: 4,
        options: [
            { title: 'Có hiển thị', value: true },
            { title: 'Ẩn', value: false },
        ],
    },
    { name: 'dia_chi', label: 'Địa chỉ', type: 'text', cols: 12 },
    { name: 'ghi_chu', label: 'Ghi chú', type: 'textarea', cols: 12 },
]);

const goBack = () => router.push({ name: 'dia-diem-gis' });

const loadDetail = async () => {
    if (!isUpdate.value) return;
    try {
        const { data } = await api.get(`/dia-diem-gis/${recordId.value}`);
        const item = data.data || {};
        form.ma_dia_diem = item.ma_dia_diem || '';
        form.ten_dia_diem = item.ten_dia_diem || '';
        form.loai_dia_diem = item.loai_dia_diem || 'dia_diem';
        form.mau_sac = item.mau_sac || '#2563EB';
        form.dia_chi = item.dia_chi || '';
        form.province_code = item.province_code || '86';
        form.dien_tich_m2 = item.dien_tich_m2 ?? null;
        form.chu_vi_m = item.chu_vi_m ?? null;
        form.hien_thi_ban_do = item.hien_thi_ban_do !== false;
        form.trang_thai = item.trang_thai || 'active';
        form.ghi_chu = item.ghi_chu || '';
        form.lat = item.lat ?? null;
        form.lng = item.lng ?? null;
        form.geojson = item.polygon || null;
    } catch (error) {
        showRequestError(error, 'Không thể tải chi tiết địa điểm.');
    }
};

const submitForm = async () => {
    Object.keys(errors).forEach((k) => delete errors[k]);
    loadingSave.value = true;

    const toado = form.lat !== null && form.lng !== null && form.lat !== '' && form.lng !== ''
        ? `${form.lat},${form.lng}`
        : null;

    const payload = {
        ma_dia_diem: form.ma_dia_diem,
        ten_dia_diem: form.ten_dia_diem,
        loai_dia_diem: form.loai_dia_diem,
        mau_sac: form.mau_sac || '#2563EB',
        dia_chi: form.dia_chi || null,
        province_code: form.province_code || null,
        dien_tich_m2: form.dien_tich_m2 !== '' ? form.dien_tich_m2 : null,
        chu_vi_m: form.chu_vi_m !== '' ? form.chu_vi_m : null,
        hien_thi_ban_do: Boolean(form.hien_thi_ban_do),
        trang_thai: form.trang_thai,
        ghi_chu: form.ghi_chu || null,
        toado,
        polygon: form.geojson || null,
    };

    try {
        if (isUpdate.value) {
            await api.put(`/dia-diem-gis/${recordId.value}`, payload);
            showSuccess('Cập nhật địa điểm thành công.');
        } else {
            await api.post('/dia-diem-gis', payload);
            showSuccess('Thêm mới địa điểm thành công.');
        }
        goBack();
    } catch (error) {
        const resErrors = error?.response?.data?.errors;
        if (resErrors && typeof resErrors === 'object') {
            Object.entries(resErrors).forEach(([k, v]) => {
                errors[k] = Array.isArray(v) ? v[0] : v;
            });
        }
        showRequestError(error, 'Không thể lưu địa điểm.');
    } finally {
        loadingSave.value = false;
    }
};

onMounted(() => {
    loadDetail();
});
</script>
