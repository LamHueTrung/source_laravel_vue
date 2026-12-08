<template>
    <BaseDynamicForm
        :title="isUpdate ? 'Cập nhật vùng dừa' : 'Thêm mới vùng dừa'"
        subtitle="Quản lý thông tin phân loại vùng dừa và ranh giới Polygon bản đồ GIS"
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
            <div class="mt-4">
                <MediaImageGalleryInput
                    v-model="form.hinh_anh"
                    label="Hình ảnh vùng dừa"
                    :max-files="5"
                    module-code="vung_dua"
                    :disabled="!canSave"
                />
            </div>
        </template>

        <template #tab-location>
            <layoutThongTinViTri
                v-model:address="form.ghi_chu"
                v-model:lat="form.lat"
                v-model:lng="form.lng"
                v-model:geojson="form.geojson"
                title="Vị trí & Polygon vùng dừa"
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
import MediaImageGalleryInput from '@/components/inputs/MediaImageGalleryInput.vue';
import { showRequestError, showSuccess } from '@/utils/swal';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();

const recordId = computed(() => route.params.id || null);
const isUpdate = computed(() => Boolean(recordId.value));

const canSave = computed(() =>
    isUpdate.value
        ? auth.hasPermission('vung_dua.update')
        : auth.hasPermission('vung_dua.create')
);

const loadingSave = ref(false);
const errors = reactive({});

const tabs = [
    { key: 'general', label: 'Thông tin chung', icon: 'mdi-palm-tree' },
    { key: 'location', label: 'Vị trí & Polygon GIS', icon: 'mdi-map-outline' },
];

const form = ref({
    ma_vung: '',
    ten_vung: '',
    classification: 'unclassified',
    province_code: '86',
    dien_tich_ha: null,
    trang_thai: 'active',
    ghi_chu: '',
    hinh_anh: [],
    lat: null,
    lng: null,
    geojson: null,
});

const generalFields = computed(() => [
    { model: 'ma_vung', label: 'Mã vùng', type: 'text', md: 6, required: true },
    { model: 'ten_vung', label: 'Tên vùng dừa', type: 'text', md: 6, required: true },
    {
        model: 'classification',
        label: 'Phân loại vùng dừa',
        type: 'select',
        md: 4,
        required: true,
        itemTitle: 'title',
        itemValue: 'value',
        items: [
            { title: 'Chưa phân loại', value: 'unclassified' },
            { title: 'Dừa thông thường', value: 'conventional' },
            { title: 'Quy hoạch hữu cơ', value: 'organic_planned' },
            { title: 'Đang chuyển đổi hữu cơ', value: 'organic_converting' },
            { title: 'Đạt chứng nhận hữu cơ', value: 'organic_certified' },
        ],
    },
    { model: 'dien_tich_ha', label: 'Diện tích (ha)', type: 'number', md: 3 },
    { model: 'province_code', label: 'Mã tỉnh', type: 'text', md: 2 },
    {
        model: 'trang_thai',
        label: 'Trạng thái',
        type: 'select',
        md: 3,
        required: true,
        itemTitle: 'title',
        itemValue: 'value',
        items: [
            { title: 'Đang hoạt động', value: 'active' },
            { title: 'Tạm ngưng', value: 'inactive' },
        ],
    },
    { model: 'ghi_chu', label: 'Ghi chú', type: 'textarea', md: 12 },
]);

const goBack = () => router.push({ name: 'vung-dua' });

const loadDetail = async () => {
    if (!isUpdate.value) return;
    try {
        const { data } = await api.get(`/vung-dua/${recordId.value}`);
        const item = data.data || {};
        form.value = {
            ma_vung: item.ma_vung || '',
            ten_vung: item.ten_vung || '',
            classification: item.classification || 'unclassified',
            province_code: item.province_code || '86',
            dien_tich_ha: item.dien_tich_ha ?? null,
            trang_thai: item.trang_thai || 'active',
            ghi_chu: item.ghi_chu || '',
            hinh_anh: Array.isArray(item.hinh_anh) ? item.hinh_anh : [],
            lat: item.lat ?? null,
            lng: item.lng ?? null,
            geojson: item.polygon || null,
        };
    } catch (error) {
        showRequestError(error, 'Không thể tải chi tiết vùng dừa.');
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
        ma_vung: f.ma_vung,
        ten_vung: f.ten_vung,
        classification: f.classification,
        province_code: f.province_code || null,
        dien_tich_ha: f.dien_tich_ha !== '' ? f.dien_tich_ha : null,
        trang_thai: f.trang_thai,
        ghi_chu: f.ghi_chu || null,
        hinh_anh: Array.isArray(f.hinh_anh) ? f.hinh_anh : [],
        toado,
        polygon: f.geojson || null,
    };

    try {
        if (isUpdate.value) {
            await api.put(`/vung-dua/${recordId.value}`, payload);
            showSuccess('Cập nhật vùng dừa thành công.');
        } else {
            await api.post('/vung-dua', payload);
            showSuccess('Thêm mới vùng dừa thành công.');
        }
        goBack();
    } catch (error) {
        const resErrors = error?.response?.data?.errors;
        if (resErrors && typeof resErrors === 'object') {
            Object.entries(resErrors).forEach(([k, v]) => {
                errors[k] = Array.isArray(v) ? v[0] : v;
            });
        }
        showRequestError(error, 'Không thể lưu dữ liệu vùng dừa.');
    } finally {
        loadingSave.value = false;
    }
};

onMounted(() => {
    loadDetail();
});
</script>
