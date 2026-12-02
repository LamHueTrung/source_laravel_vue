<template>
    <div class="base-page">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">Cấu hình hệ thống</h1>
                <p class="base-page-subtitle">
                    Quản lý thương hiệu, logo, màu sắc, chính sách bảo mật và nhật ký hệ thống
                </p>
            </div>
            <div class="d-flex align-center ga-2">
                <v-btn variant="tonal" color="secondary" prepend-icon="mdi-refresh" :loading="loading" @click="fetchData">
                    Làm mới
                </v-btn>
                <v-btn color="primary" prepend-icon="mdi-content-save-outline" :loading="saving" @click="save">
                    Lưu cấu hình
                </v-btn>
            </div>
        </div>

        <v-card rounded="lg" elevation="1">
            <v-tabs v-model="activeGroup" color="primary" class="border-b px-4">
                <v-tab
                    v-for="tab in groupTabs"
                    :key="tab.key"
                    :value="tab.key"
                    :prepend-icon="tab.icon"
                >
                    {{ tab.label }}
                </v-tab>
            </v-tabs>

            <div v-if="loading" class="d-flex justify-center py-10">
                <v-progress-circular indeterminate color="primary" />
            </div>

            <v-window v-else v-model="activeGroup">
                <v-window-item v-for="tab in groupTabs" :key="tab.key" :value="tab.key">
                    <div class="pa-6">
                        <v-row class="app-form-grid">
                            <v-col
                                v-for="cfg in groupedConfigs[tab.key]"
                                :key="cfg.key"
                                cols="12"
                                md="6"
                            >
                                <div class="app-field-group">
                                    <label class="app-field-label">
                                        {{ cfg.label || cfg.key }}
                                    </label>

                                    <!-- Image Upload (Logo / Background - chỉ upload khi bấm Lưu) -->
                                    <div v-if="cfg.type === 'image'" class="d-flex align-center ga-3">
                                        <v-avatar size="48" rounded="lg" color="grey-lighten-4" class="border">
                                            <v-img v-if="getImagePreview(cfg)" :src="getImagePreview(cfg)" cover />
                                            <v-icon v-else icon="mdi-image-outline" color="grey" />
                                        </v-avatar>
                                        <div class="d-flex flex-wrap ga-2">
                                            <v-btn
                                                size="small"
                                                color="primary"
                                                variant="tonal"
                                                prepend-icon="mdi-upload"
                                                @click="triggerImagePick(cfg.key)"
                                            >
                                                Chọn ảnh
                                            </v-btn>
                                            <v-btn
                                                v-if="getImagePreview(cfg)"
                                                size="small"
                                                color="error"
                                                variant="text"
                                                prepend-icon="mdi-delete-outline"
                                                @click="clearImage(cfg)"
                                            >
                                                Xóa
                                            </v-btn>
                                        </div>
                                    </div>

                                    <!-- Color Picker -->
                                    <div v-else-if="cfg.type === 'color'" class="d-flex align-center ga-2">
                                        <input
                                            v-model="cfg.value"
                                            type="color"
                                            class="config-color-swatch"
                                        />
                                        <v-text-field
                                            v-model="cfg.value"
                                            placeholder="#1d5fe8"
                                            variant="outlined"
                                            density="comfortable"
                                            hide-details="auto"
                                            class="flex-grow-1"
                                        />
                                    </div>

                                    <!-- Boolean -> Switch -->
                                    <v-switch
                                        v-else-if="cfg.type === 'boolean'"
                                        :model-value="isTruthy(cfg.value)"
                                        :label="isTruthy(cfg.value) ? 'Đang bật' : 'Đang tắt'"
                                        color="primary"
                                        hide-details
                                        @update:model-value="cfg.value = $event ? '1' : '0'"
                                    />

                                    <!-- Ngôn ngữ mặc định -> Select -->
                                    <v-select
                                        v-else-if="cfg.key === 'default_locale'"
                                        v-model="cfg.value"
                                        :items="localeOptions"
                                        item-title="title"
                                        item-value="value"
                                        variant="outlined"
                                        density="comfortable"
                                        hide-details="auto"
                                    />

                                    <!-- Integer / Number -->
                                    <v-text-field
                                        v-else-if="cfg.type === 'integer' || cfg.type === 'number'"
                                        v-model="cfg.value"
                                        type="number"
                                        :min="cfg.key === 'security_password_min_length' ? 6 : 0"
                                        :max="cfg.key === 'security_password_min_length' ? 50 : undefined"
                                        :hint="configHints[cfg.key]"
                                        :persistent-hint="Boolean(configHints[cfg.key])"
                                        variant="outlined"
                                        density="comfortable"
                                        hide-details="auto"
                                    />

                                    <!-- String mặc định -->
                                    <v-text-field
                                        v-else
                                        v-model="cfg.value"
                                        variant="outlined"
                                        density="comfortable"
                                        hide-details="auto"
                                    />
                                </div>
                            </v-col>
                        </v-row>
                    </div>
                </v-window-item>
            </v-window>
        </v-card>

        <input
            ref="hiddenFileInput"
            type="file"
            accept="image/png,image/jpeg,image/webp,image/svg+xml"
            class="d-none"
            @change="onImageSelected"
        />
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import api from '@/plugins/axios';
import { useSystemConfigStore } from '@/stores/systemConfig';
import { showRequestError, showSuccess } from '@/utils/swal';

const systemConfig = useSystemConfigStore();
const configs = ref([]);
const loading = ref(false);
const saving = ref(false);
const activeGroup = ref('general');

const hiddenFileInput = ref(null);
const pickingKey = ref('');
const pendingFiles = reactive({});
const previewUrls = reactive({});

const localeOptions = [
    { title: 'Tiếng Việt (vi)', value: 'vi' },
    { title: 'English (en)', value: 'en' },
];

const configHints = {
    security_password_min_length: 'Số ký tự tối thiểu của mật khẩu (6 – 50)',
    security_password_expire_days: 'Số ngày trước khi mật khẩu hết hạn (0 = không hết hạn)',
    security_password_grace_days: 'Số ngày ân hạn sau khi mật khẩu hết hạn trước khi bị khóa (0 = khóa ngay)',
};

const groupMeta = {
    general: { label: 'Cấu hình chung', icon: 'mdi-cog-outline' },
    security: { label: 'Bảo mật & Đăng nhập', icon: 'mdi-shield-lock-outline' },
    password: { label: 'Chính sách mật khẩu', icon: 'mdi-key-variant' },
    logging: { label: 'Nhật ký hệ thống', icon: 'mdi-file-document-outline' },
    sync: { label: 'Đồng bộ TXNG', icon: 'mdi-sync' },
    mail: { label: 'Email & Thông báo', icon: 'mdi-email-outline' },
};

const groupedConfigs = computed(() => {
    const map = {};
    for (const cfg of configs.value) {
        if (cfg.key === 'app_bg_image') continue;
        const g = cfg.group || 'general';
        if (!map[g]) map[g] = [];
        map[g].push(cfg);
    }
    return map;
});

const groupTabs = computed(() =>
    Object.keys(groupedConfigs.value).map((key) => ({
        key,
        label: groupMeta[key]?.label || key.toUpperCase(),
        icon: groupMeta[key]?.icon || 'mdi-tune',
    }))
);

function isTruthy(val) {
    return val === true || val === 1 || val === '1' || val === 'true';
}

function getImagePreview(cfg) {
    return previewUrls[cfg.key] || cfg.value || '';
}

function triggerImagePick(key) {
    pickingKey.value = key;
    hiddenFileInput.value?.click();
}

function onImageSelected(evt) {
    const file = evt.target.files?.[0];
    const key = pickingKey.value;
    if (!file || !key) return;

    if (previewUrls[key]) URL.revokeObjectURL(previewUrls[key]);
    pendingFiles[key] = file;
    previewUrls[key] = URL.createObjectURL(file);
    evt.target.value = '';
}

function clearImage(cfg) {
    if (previewUrls[cfg.key]) {
        URL.revokeObjectURL(previewUrls[cfg.key]);
        delete previewUrls[cfg.key];
    }
    delete pendingFiles[cfg.key];
    cfg.value = '';
}

function revokeAllPreviews() {
    for (const k of Object.keys(previewUrls)) {
        URL.revokeObjectURL(previewUrls[k]);
        delete previewUrls[k];
    }
}

async function fetchData() {
    loading.value = true;
    try {
        const { data } = await api.get('/system-configs');
        configs.value = data.data || [];
        if (groupTabs.value.length > 0 && !groupedConfigs.value[activeGroup.value]) {
            activeGroup.value = groupTabs.value[0].key;
        }
    } catch (e) {
        showRequestError(e, 'Tải dữ liệu thất bại', 'Không thể tải cấu hình hệ thống.');
    } finally {
        loading.value = false;
    }
}

async function save() {
    saving.value = true;
    try {
        // Upload các file ảnh đang chờ trước khi lưu cấu hình
        for (const [key, file] of Object.entries(pendingFiles)) {
            const target = configs.value.find((c) => c.key === key);
            const fd = new FormData();
            fd.append('image', file);
            fd.append('module_code', 'system_config');
            if (target?.is_public || key === 'app_logo') {
                fd.append('visibility', 'public');
            }
            const { data: upRes } = await api.post('/uploads/image', fd, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            const url = upRes.url || upRes.data?.url || upRes.data?.path || '';
            if (target && url) target.value = url;
            delete pendingFiles[key];
            if (previewUrls[key]) {
                URL.revokeObjectURL(previewUrls[key]);
                delete previewUrls[key];
            }
        }

        const { data } = await api.put('/system-configs', {
            configs: configs.value.map((c) => ({ key: c.key, value: String(c.value ?? '') })),
        });
        await systemConfig.fetchPublicConfigs();
        await showSuccess('Thành công', data.message || 'Cập nhật cấu hình hệ thống thành công.');
    } catch (e) {
        showRequestError(e, 'Lưu thất bại', 'Không thể lưu cấu hình hệ thống.');
    } finally {
        saving.value = false;
    }
}

onMounted(fetchData);
onBeforeUnmount(revokeAllPreviews);
</script>

<style scoped>
.config-color-swatch {
    width: 42px;
    height: 40px;
    padding: 2px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    cursor: pointer;
}
</style>
