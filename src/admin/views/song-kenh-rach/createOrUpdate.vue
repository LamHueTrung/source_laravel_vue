<template>
    <BaseDynamicForm
        :title="isUpdate ? 'Cập nhật sông, kênh rạch' : 'Thêm mới sông, kênh rạch'"
        subtitle="Quản lý thông tin chung và ranh giới Polygon / tọa độ bản đồ GIS"
        :tabs="tabs"
        :saving="loadingSave"
        :readonly="!canSave"
        :submit-text="isUpdate ? 'Cập nhật' : 'Lưu thông tin'"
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
            <layoutThongTinViTri
                v-model:address="form.ghi_chu"
                v-model:lat="form.lat"
                v-model:lng="form.lng"
                v-model:geojson="form.geojson"
                title="Vị trí & Polygon sông, kênh rạch"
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
import { showRequestError, showSuccess } from '@/utils/swal';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();

const recordId = computed(() => route.params.id || null);
const isUpdate = computed(() => Boolean(recordId.value));

const canSave = computed(() =>
    isUpdate.value
        ? auth.hasPermission('song_kenh_rach.update')
        : auth.hasPermission('song_kenh_rach.create')
);

const loadingSave = ref(false);
const errors = reactive({});

const tabs = [
    { key: 'general', label: 'Thông tin chung', icon: 'mdi-waves' },
    { key: 'location', label: 'Vị trí & Polygon GIS', icon: 'mdi-map-outline' },
];

const form = reactive({
    ma_tuyen: '',
    ten_tuyen: '',
    loai_thuy_he: 'kenh',
    cap_quan_ly: null,
    province_code: '86',
    chieu_dai_m: null,
    be_rong_m: null,
    dien_tich_m2: null,
    trang_thai: 'binh_thuong',
    ghi_chu: '',
    lat: null,
    lng: null,
    geojson: null,
});

const generalFields = computed(() => [
    { name: 'ma_tuyen', label: 'Mã tuyến *', type: 'text', cols: 6, required: true },
    { name: 'ten_tuyen', label: 'Tên sông / kênh rạch *', type: 'text', cols: 6, required: true },
    {
        name: 'loai_thuy_he',
        label: 'Loại thủy hệ *',
        type: 'select',
        cols: 4,
        options: [
            { title: 'Sông', value: 'song' },
            { title: 'Kênh', value: 'kenh' },
            { title: 'Rạch', value: 'rach' },
            { title: 'Mương', value: 'muong' },
            { title: 'Hồ / Ao', value: 'ho_ao' },
            { title: 'Khác', value: 'khac' },
        ],
    },
    {
        name: 'cap_quan_ly',
        label: 'Cấp quản lý',
        type: 'select',
        cols: 4,
        options: [
            { title: 'Trung ương', value: 'trung_uong' },
            { title: 'Tỉnh', value: 'tinh' },
            { title: 'Huyện / Thị xã', value: 'huyen' },
            { title: 'Xã / Phường', value: 'xa' },
            { title: 'Nội đồng', value: 'noi_dong' },
        ],
    },
    {
        name: 'trang_thai',
        label: 'Trạng thái *',
        type: 'select',
        cols: 4,
        options: [
            { title: 'Bình thường', value: 'binh_thuong' },
            { title: 'Bồi lắng', value: 'boi_lang' },
            { title: 'Ô nhiễm', value: 'o_nhiem' },
            { title: 'Đang nạo vét', value: 'dang_nao_vet' },
        ],
    },
    { name: 'province_code', label: 'Mã tỉnh / đơn vị', type: 'text', cols: 3 },
    { name: 'chieu_dai_m', label: 'Chiều dài (m)', type: 'number', cols: 3 },
    { name: 'be_rong_m', label: 'Bề rộng (m)', type: 'number', cols: 3 },
    { name: 'dien_tich_m2', label: 'Diện tích (m²)', type: 'number', cols: 3 },
    { name: 'ghi_chu', label: 'Ghi chú', type: 'textarea', cols: 12 },
]);

const goBack = () => {
    router.push({ name: 'song-kenh-rach' });
};

const loadDetail = async () => {
    if (!isUpdate.value) return;
    try {
        const { data } = await api.get(`/song-kenh-rach/${recordId.value}`);
        const item = data.data || {};
        form.ma_tuyen = item.ma_tuyen || '';
        form.ten_tuyen = item.ten_tuyen || '';
        form.loai_thuy_he = item.loai_thuy_he || 'kenh';
        form.cap_quan_ly = item.cap_quan_ly || null;
        form.province_code = item.province_code || '';
        form.chieu_dai_m = item.chieu_dai_m ?? null;
        form.be_rong_m = item.be_rong_m ?? null;
        form.dien_tich_m2 = item.dien_tich_m2 ?? null;
        form.trang_thai = item.trang_thai || 'binh_thuong';
        form.ghi_chu = item.ghi_chu || '';
        form.lat = item.lat ?? null;
        form.lng = item.lng ?? null;
        form.geojson = item.polygon || null;
    } catch (error) {
        showRequestError(error, 'Không thể tải chi tiết sông, kênh rạch.');
    }
};

const submitForm = async () => {
    Object.keys(errors).forEach((k) => delete errors[k]);
    loadingSave.value = true;

    const toado = form.lat !== null && form.lng !== null && form.lat !== '' && form.lng !== ''
        ? `${form.lat},${form.lng}`
        : null;

    const payload = {
        ma_tuyen: form.ma_tuyen,
        ten_tuyen: form.ten_tuyen,
        loai_thuy_he: form.loai_thuy_he,
        cap_quan_ly: form.cap_quan_ly || null,
        province_code: form.province_code || null,
        chieu_dai_m: form.chieu_dai_m !== '' ? form.chieu_dai_m : null,
        be_rong_m: form.be_rong_m !== '' ? form.be_rong_m : null,
        dien_tich_m2: form.dien_tich_m2 !== '' ? form.dien_tich_m2 : null,
        trang_thai: form.trang_thai,
        ghi_chu: form.ghi_chu || null,
        toado,
        polygon: form.geojson || null,
    };

    try {
        if (isUpdate.value) {
            await api.put(`/song-kenh-rach/${recordId.value}`, payload);
            showSuccess('Cập nhật sông, kênh rạch thành công.');
        } else {
            await api.post('/song-kenh-rach', payload);
            showSuccess('Thêm mới sông, kênh rạch thành công.');
        }
        goBack();
    } catch (error) {
        const resErrors = error?.response?.data?.errors;
        if (resErrors && typeof resErrors === 'object') {
            Object.entries(resErrors).forEach(([k, v]) => {
                errors[k] = Array.isArray(v) ? v[0] : v;
            });
        }
        showRequestError(error, 'Không thể lưu dữ liệu sông, kênh rạch.');
    } finally {
        loadingSave.value = false;
    }
};

onMounted(() => {
    loadDetail();
});
</script>
