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

const form = ref({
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
    { model: 'ma_tuyen', label: 'Mã tuyến', type: 'text', md: 6, required: true },
    { model: 'ten_tuyen', label: 'Tên sông / kênh rạch', type: 'text', md: 6, required: true },
    {
        model: 'loai_thuy_he',
        label: 'Loại thủy hệ',
        type: 'select',
        md: 4,
        required: true,
        itemTitle: 'title',
        itemValue: 'value',
        items: [
            { title: 'Sông', value: 'song' },
            { title: 'Kênh', value: 'kenh' },
            { title: 'Rạch', value: 'rach' },
            { title: 'Mương', value: 'muong' },
            { title: 'Hồ / Ao', value: 'ho_ao' },
            { title: 'Khác', value: 'khac' },
        ],
    },
    {
        model: 'cap_quan_ly',
        label: 'Cấp quản lý',
        type: 'select',
        md: 4,
        itemTitle: 'title',
        itemValue: 'value',
        items: [
            { title: 'Trung ương', value: 'trung_uong' },
            { title: 'Tỉnh', value: 'tinh' },
            { title: 'Huyện / Thị xã', value: 'huyen' },
            { title: 'Xã / Phường', value: 'xa' },
            { title: 'Nội đồng', value: 'noi_dong' },
        ],
    },
    {
        model: 'trang_thai',
        label: 'Trạng thái',
        type: 'select',
        md: 4,
        required: true,
        itemTitle: 'title',
        itemValue: 'value',
        items: [
            { title: 'Bình thường', value: 'binh_thuong' },
            { title: 'Bồi lắng', value: 'boi_lang' },
            { title: 'Ô nhiễm', value: 'o_nhiem' },
            { title: 'Đang nạo vét', value: 'dang_nao_vet' },
        ],
    },
    { model: 'province_code', label: 'Mã tỉnh / đơn vị', type: 'text', md: 3 },
    { model: 'chieu_dai_m', label: 'Chiều dài (m)', type: 'number', md: 3 },
    { model: 'be_rong_m', label: 'Bề rộng (m)', type: 'number', md: 3 },
    { model: 'dien_tich_m2', label: 'Diện tích (m²)', type: 'number', md: 3 },
    { model: 'ghi_chu', label: 'Ghi chú', type: 'textarea', md: 12 },
]);

const goBack = () => {
    router.push({ name: 'song-kenh-rach' });
};

const loadDetail = async () => {
    if (!isUpdate.value) return;
    try {
        const { data } = await api.get(`/song-kenh-rach/${recordId.value}`);
        const item = data.data || {};
        form.value = {
            ma_tuyen: item.ma_tuyen || '',
            ten_tuyen: item.ten_tuyen || '',
            loai_thuy_he: item.loai_thuy_he || 'kenh',
            cap_quan_ly: item.cap_quan_ly || null,
            province_code: item.province_code || '',
            chieu_dai_m: item.chieu_dai_m ?? null,
            be_rong_m: item.be_rong_m ?? null,
            dien_tich_m2: item.dien_tich_m2 ?? null,
            trang_thai: item.trang_thai || 'binh_thuong',
            ghi_chu: item.ghi_chu || '',
            lat: item.lat ?? null,
            lng: item.lng ?? null,
            geojson: item.polygon || null,
        };
    } catch (error) {
        showRequestError(error, 'Không thể tải chi tiết sông, kênh rạch.');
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
        ma_tuyen: f.ma_tuyen,
        ten_tuyen: f.ten_tuyen,
        loai_thuy_he: f.loai_thuy_he,
        cap_quan_ly: f.cap_quan_ly || null,
        province_code: f.province_code || null,
        chieu_dai_m: f.chieu_dai_m !== '' ? f.chieu_dai_m : null,
        be_rong_m: f.be_rong_m !== '' ? f.be_rong_m : null,
        dien_tich_m2: f.dien_tich_m2 !== '' ? f.dien_tich_m2 : null,
        trang_thai: f.trang_thai,
        ghi_chu: f.ghi_chu || null,
        toado,
        polygon: f.geojson || null,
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
