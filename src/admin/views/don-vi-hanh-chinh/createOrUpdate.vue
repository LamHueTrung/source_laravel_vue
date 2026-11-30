<template>
    <BaseDynamicForm
        :title="isUpdate ? 'Cập nhật đơn vị hành chính' : 'Thêm mới đơn vị hành chính'"
        subtitle="Quản lý thông tin chung, đơn vị cấp trên và tọa độ / ranh giới bản đồ GIS"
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
                v-model:address="form.Description"
                v-model:lat="form.lat"
                v-model:lng="form.lng"
                v-model:geojson="form.geojson"
                title="Vị trí & Ranh giới địa giới hành chính"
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
import { validateBySchema } from '@/utils/validate';
import { showRequestError, showSuccess } from '@/utils/swal';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();

const recordId = computed(() => route.params.id || null);
const isUpdate = computed(() => Boolean(recordId.value));

const canSave = computed(() =>
    isUpdate.value
        ? auth.hasPermission('don_vi_hanh_chinh.update')
        : auth.hasPermission('don_vi_hanh_chinh.create')
);

const loadingSave = ref(false);
const parentList = ref([]);
const errors = reactive({});

const form = ref({
    ProvinceCode: '',
    ProvinceName: '',
    ProvinceName_en: '',
    ProvinceName_zh: '',
    ProvinceParent: route.query.parent_code ? String(route.query.parent_code) : null,
    Description: '',
    lat: null,
    lng: null,
    geojson: null,
});

const parentOptions = computed(() =>
    parentList.value
        .filter((p) => !isUpdate.value || String(p.id) !== String(recordId.value))
        .map((p) => ({
            ProvinceCode: p.ProvinceCode,
            displayName: `${p.ProvinceName} (${p.ProvinceCode})`,
        }))
);

const tabs = [
    { key: 'general', label: 'Thông tin chung', icon: 'mdi-information-outline' },
    { key: 'location', label: 'Vị trí & ranh giới GIS', icon: 'mdi-map-marker-radius-outline' },
];

const generalFields = computed(() => [
    {
        type: 'text',
        model: 'ProvinceCode',
        label: 'Mã ĐVHC',
        placeholder: 'VD: 87, 866, 29860...',
        cols: 12,
        md: 6,
        required: true,
    },
    {
        type: 'text',
        model: 'ProvinceName',
        label: 'Tên đơn vị hành chính',
        placeholder: 'VD: Tỉnh Đồng Tháp, TP. Cao Lãnh...',
        cols: 12,
        md: 6,
        required: true,
    },
    {
        type: 'text',
        model: 'ProvinceName_en',
        label: 'Tên tiếng Anh',
        placeholder: 'VD: Dong Thap Province...',
        cols: 12,
        md: 6,
    },
    {
        type: 'autocomplete',
        model: 'ProvinceParent',
        label: 'Đơn vị cấp trên',
        placeholder: 'Chọn đơn vị cấp trên (để trống nếu là cấp Tỉnh/TP)',
        items: parentOptions.value,
        itemTitle: 'displayName',
        itemValue: 'ProvinceCode',
        cols: 12,
        md: 6,
    },
    {
        type: 'textarea',
        model: 'Description',
        label: 'Mô tả / Loại hình',
        placeholder: 'VD: Tỉnh, Thành phố trực thuộc tỉnh, Phường, Xã...',
        rows: 2,
        cols: 12,
        md: 12,
    },
]);

function parseJsonSafe(raw, fallback) {
    if (!raw) return fallback;
    if (typeof raw !== 'string') return raw;
    try {
        return JSON.parse(raw);
    } catch {
        return fallback;
    }
}

function onLocationOrPolygonChange(payload) {
    if (!payload) return;
    if (Array.isArray(payload.ToaDo)) {
        form.value.ToaDo = payload.ToaDo;
        form.value.toado = payload.ToaDo.length === 2 ? JSON.stringify(payload.ToaDo) : '';
    }
    if (Array.isArray(payload.Polygon)) {
        form.value.Polygon = payload.Polygon;
        form.value.polygon = payload.Polygon.length > 0 ? JSON.stringify(payload.Polygon) : '';
    }
}

async function loadParents() {
    try {
        const { data } = await api.get('/don-vi-hanh-chinh/parents', { params: { root_code: 'all' } });
        parentList.value = data?.data || [];
    } catch {
        parentList.value = [];
    }
}

async function loadDetail() {
    if (!recordId.value) return;
    try {
        const { data } = await api.get(`/don-vi-hanh-chinh/detail/${recordId.value}`);
        const item = data?.data;
        if (!item) return;

        const parsedToaDo = parseJsonSafe(item.toado, null);
        const parsedPolygon = parseJsonSafe(item.polygon, null);

        let lat = null;
        let lng = null;
        if (Array.isArray(parsedToaDo) && parsedToaDo.length === 2) {
            lng = Number(parsedToaDo[0]);
            lat = Number(parsedToaDo[1]);
        } else if (typeof item.toado === 'string' && item.toado.includes(',')) {
            const parts = item.toado.replace(/[\[\]\s]/g, '').split(',').map(Number);
            if (parts.length >= 2 && !Number.isNaN(parts[0]) && !Number.isNaN(parts[1])) {
                // Định dạng "lat,lng" (vĩ độ VN ~ 8..24) hoặc "lng,lat"
                if (parts[0] < 30) {
                    lat = parts[0];
                    lng = parts[1];
                } else {
                    lng = parts[0];
                    lat = parts[1];
                }
            }
        }

        form.value = {
            ProvinceCode: item.ProvinceCode || '',
            ProvinceName: item.ProvinceName || '',
            ProvinceName_en: item.ProvinceName_en || '',
            ProvinceName_zh: item.ProvinceName_zh || '',
            ProvinceParent: item.ProvinceParent || null,
            Description: item.Description || '',
            lat,
            lng,
            geojson: parsedPolygon,
        };
    } catch (e) {
        showRequestError(e, 'Tải dữ liệu thất bại', 'Không thể tải chi tiết đơn vị hành chính.');
    }
}

async function submitForm() {
    Object.keys(errors).forEach((k) => delete errors[k]);
    if (!form.value.ProvinceCode?.trim()) {
        errors.ProvinceCode = 'Mã đơn vị hành chính không được để trống';
    }
    if (!form.value.ProvinceName?.trim()) {
        errors.ProvinceName = 'Tên đơn vị hành chính không được để trống';
    }
    if (Object.keys(errors).length > 0) return;

    loadingSave.value = true;
    try {
        const hasCoord = form.value.lat !== null && form.value.lat !== '' && form.value.lng !== null && form.value.lng !== '';
        const payload = {
            ProvinceCode: form.value.ProvinceCode,
            ProvinceName: form.value.ProvinceName,
            ProvinceName_en: form.value.ProvinceName_en,
            ProvinceName_zh: form.value.ProvinceName_zh,
            ProvinceParent: form.value.ProvinceParent || null,
            Description: form.value.Description,
            toado: hasCoord ? JSON.stringify([Number(form.value.lng), Number(form.value.lat)]) : null,
            polygon: form.value.geojson ? JSON.stringify(form.value.geojson) : null,
        };

        if (isUpdate.value) {
            await api.put(`/don-vi-hanh-chinh/${recordId.value}`, payload);
            await showSuccess('Thành công', 'Cập nhật đơn vị hành chính thành công.');
        } else {
            await api.post('/don-vi-hanh-chinh', payload);
            await showSuccess('Thành công', 'Thêm mới đơn vị hành chính thành công.');
        }

        router.push('/don-vi-hanh-chinh');
    } catch (e) {
        showRequestError(e, 'Lưu thất bại', 'Không thể lưu thông tin đơn vị hành chính.');
    } finally {
        loadingSave.value = false;
    }
}

function goBack() {
    router.push('/don-vi-hanh-chinh');
}

onMounted(async () => {
    await loadParents();
    if (isUpdate.value) {
        await loadDetail();
    }
});
</script>
