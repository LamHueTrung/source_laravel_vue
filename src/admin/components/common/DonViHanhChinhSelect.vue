<template>
    <v-col :cols="cols" :md="md">
        <div class="app-field-group">
            <label class="app-field-label">
                {{ provinceLabel }}
                <span v-if="required" class="required-star">*</span>
            </label>
            <v-autocomplete
                :model-value="internalProvince"
                :items="provinces"
                item-title="ProvinceName"
                item-value="ProvinceCode"
                :loading="loadingProvinces"
                :disabled="disabled"
                :readonly="readonly"
                :clearable="!readonly && !disabled"
                :rules="required ? [(v) => Boolean(v) || 'Vui lòng chọn tỉnh/thành phố'] : []"
                placeholder="Chọn tỉnh / thành phố"
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                @update:model-value="onProvinceChange"
            />
        </div>
    </v-col>

    <v-col :cols="cols" :md="md">
        <div class="app-field-group">
            <label class="app-field-label">
                {{ wardLabel }}
                <span v-if="required" class="required-star">*</span>
            </label>
            <v-autocomplete
                :model-value="wardCode"
                :items="wards"
                item-title="ProvinceName"
                item-value="ProvinceCode"
                :loading="loadingWards"
                :disabled="disabled"
                :readonly="readonly || !internalProvince"
                :clearable="!readonly && !disabled && Boolean(internalProvince)"
                :rules="required ? [(v) => Boolean(v) || 'Vui lòng chọn phường/xã'] : []"
                :placeholder="internalProvince ? 'Chọn phường / xã' : 'Chọn tỉnh/thành phố trước'"
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                @update:model-value="onWardChange"
            />
        </div>
    </v-col>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { ApiService } from '@/services/api.service';

const props = defineProps({
    provinceCode: {
        type: [String, Number],
        default: null,
    },
    wardCode: {
        type: [String, Number],
        default: null,
    },
    defaultProvinceCode: {
        type: [String, Number],
        default: null,
    },
    provinceLabel: {
        type: String,
        default: 'Tỉnh / Thành phố',
    },
    wardLabel: {
        type: String,
        default: 'Phường / Xã',
    },
    cols: {
        type: [Number, String],
        default: 12,
    },
    md: {
        type: [Number, String],
        default: 6,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    readonly: {
        type: Boolean,
        default: false,
    },
    required: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:provinceCode', 'update:wardCode', 'change']);

const provinces = ref([]);
const wards = ref([]);
const loadingProvinces = ref(false);
const loadingWards = ref(false);

const internalProvince = computed(() => {
    if (props.provinceCode !== null && props.provinceCode !== '' && props.provinceCode !== undefined) {
        return String(props.provinceCode);
    }
    return null;
});

async function fetchProvinces() {
    loadingProvinces.value = true;
    try {
        const res = await ApiService.get('/don-vi-hanh-chinh/provinces');
        provinces.value = Array.isArray(res?.data) ? res.data : [];

        // Nếu có prop provinceCode hoặc defaultProvinceCode -> tự động chọn và tải phường/xã
        const initialCode = internalProvince.value || (props.defaultProvinceCode ? String(props.defaultProvinceCode) : null);
        if (initialCode) {
            if (!internalProvince.value) {
                emit('update:provinceCode', initialCode);
            }
            await fetchWards(initialCode);
        }
    } catch (error) {
        console.error('[DonViHanhChinhSelect] Lỗi tải danh sách tỉnh/thành phố:', error);
        provinces.value = [];
    } finally {
        loadingProvinces.value = false;
    }
}

async function fetchWards(provinceCode) {
    if (!provinceCode) {
        wards.value = [];
        return;
    }
    loadingWards.value = true;
    try {
        const res = await ApiService.get('/don-vi-hanh-chinh/wards', {
            province_code: provinceCode,
        });
        wards.value = Array.isArray(res?.data) ? res.data : [];

        // Nếu wardCode hiện tại không thuộc tỉnh mới chọn thì reset về null
        if (props.wardCode && !wards.value.some((w) => String(w.ProvinceCode) === String(props.wardCode))) {
            emit('update:wardCode', null);
        }
    } catch (error) {
        console.error('[DonViHanhChinhSelect] Lỗi tải danh sách phường/xã:', error);
        wards.value = [];
    } finally {
        loadingWards.value = false;
    }
}

async function onProvinceChange(val) {
    const nextCode = val ? String(val) : null;
    emit('update:provinceCode', nextCode);
    emit('update:wardCode', null);
    emit('change', { provinceCode: nextCode, wardCode: null });

    if (nextCode) {
        await fetchWards(nextCode);
    } else {
        wards.value = [];
    }
}

function onWardChange(val) {
    const nextWard = val ? String(val) : null;
    emit('update:wardCode', nextWard);
    emit('change', { provinceCode: internalProvince.value, wardCode: nextWard });
}

watch(
    () => props.provinceCode,
    async (newVal, oldVal) => {
        const next = newVal ? String(newVal) : null;
        const prev = oldVal ? String(oldVal) : null;
        if (next === prev) return;
        if (next) {
            await fetchWards(next);
        } else {
            wards.value = [];
        }
    }
);

onMounted(fetchProvinces);
</script>
