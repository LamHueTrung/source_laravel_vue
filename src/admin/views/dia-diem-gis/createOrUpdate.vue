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
            <div class="mt-4">
                <MediaImageGalleryInput
                    v-model="form.hinh_anh"
                    label="Hình ảnh địa điểm"
                    :max-files="5"
                    module-code="dia_diem_gis"
                    :disabled="!canSave"
                />
            </div>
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
import MediaImageGalleryInput from '@/components/inputs/MediaImageGalleryInput.vue';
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

const form = ref({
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
    hinh_anh: [],
    lat: null,
    lng: null,
    geojson: null,
});

const generalFields = computed(() => [
    { model: 'ma_dia_diem', label: 'Mã địa điểm', type: 'text', md: 4, required: true },
    { model: 'ten_dia_diem', label: 'Tên địa điểm / khu vực', type: 'text', md: 8, required: true },
    {
        model: 'loai_dia_diem',
        label: 'Loại địa điểm',
        type: 'select',
        md: 4,
        required: true,
        itemTitle: 'title',
        itemValue: 'value',
        items: [
            { title: 'Nhà ở / Công trình', value: 'nha' },
            { title: 'Vườn / Đất canh tác', value: 'vuon' },
            { title: 'Khu vực', value: 'khu_vuc' },
            { title: 'Sự kiện', value: 'su_kien' },
            { title: 'Địa điểm', value: 'dia_diem' },
            { title: 'Khác', value: 'khac' },
        ],
    },
    { model: 'mau_sac', label: 'Màu hiển thị (#HEX)', type: 'text', md: 4 },
    {
        model: 'trang_thai',
        label: 'Trạng thái',
        type: 'select',
        md: 4,
        required: true,
        itemTitle: 'title',
        itemValue: 'value',
        items: [
            { title: 'Đang hoạt động', value: 'active' },
            { title: 'Tạm ngưng', value: 'inactive' },
        ],
    },
    { model: 'dien_tich_m2', label: 'Diện tích (m² — tự tính từ Polygon)', type: 'number', md: 4 },
    { model: 'chu_vi_m', label: 'Chu vi (m — tự tính từ Polygon)', type: 'number', md: 4 },
    {
        model: 'hien_thi_ban_do',
        label: 'Hiển thị trên bản đồ tổng quan',
        type: 'select',
        md: 4,
        itemTitle: 'title',
        itemValue: 'value',
        items: [
            { title: 'Có hiển thị', value: true },
            { title: 'Ẩn', value: false },
        ],
    },
    { model: 'dia_chi', label: 'Địa chỉ', type: 'text', md: 12 },
    { model: 'ghi_chu', label: 'Ghi chú', type: 'textarea', md: 12 },
]);

const goBack = () => router.push({ name: 'dia-diem-gis' });

const loadDetail = async () => {
    if (!isUpdate.value) return;
    try {
        const { data } = await api.get(`/dia-diem-gis/${recordId.value}`);
        const item = data.data || {};
        form.value = {
            ma_dia_diem: item.ma_dia_diem || '',
            ten_dia_diem: item.ten_dia_diem || '',
            loai_dia_diem: item.loai_dia_diem || 'dia_diem',
            mau_sac: item.mau_sac || '#2563EB',
            dia_chi: item.dia_chi || '',
            province_code: item.province_code || '86',
            dien_tich_m2: item.dien_tich_m2 ?? null,
            chu_vi_m: item.chu_vi_m ?? null,
            hien_thi_ban_do: item.hien_thi_ban_do !== false,
            trang_thai: item.trang_thai || 'active',
            ghi_chu: item.ghi_chu || '',
            hinh_anh: Array.isArray(item.hinh_anh) ? item.hinh_anh : [],
            lat: item.lat ?? null,
            lng: item.lng ?? null,
            geojson: item.polygon || null,
        };
    } catch (error) {
        showRequestError(error, 'Không thể tải chi tiết địa điểm.');
    }
};

const submitForm = async () => {
    Object.keys(errors).forEach((k) => delete errors[k]);
    loadingSave.value = true;

    const f = form.value;
    const toado = f.lat !== null && f.lng !== null && f.lat !== '' && f.lng !== ''
        ? `${f.lat},${f.lng}`
        : null;

    const payload = {
        ma_dia_diem: f.ma_dia_diem,
        ten_dia_diem: f.ten_dia_diem,
        loai_dia_diem: f.loai_dia_diem,
        mau_sac: f.mau_sac || '#2563EB',
        dia_chi: f.dia_chi || null,
        province_code: f.province_code || null,
        dien_tich_m2: f.dien_tich_m2 !== '' ? f.dien_tich_m2 : null,
        chu_vi_m: f.chu_vi_m !== '' ? f.chu_vi_m : null,
        hien_thi_ban_do: Boolean(f.hien_thi_ban_do),
        trang_thai: f.trang_thai,
        ghi_chu: f.ghi_chu || null,
        hinh_anh: Array.isArray(f.hinh_anh) ? f.hinh_anh : [],
        toado,
        polygon: f.geojson || null,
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
