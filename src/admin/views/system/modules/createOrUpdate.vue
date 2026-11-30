<template>
    <div class="base-page">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">
                    {{ isEdit ? t('system.modules.edit') : t('system.modules.create') }}
                </h1>
            </div>
            <div class="d-flex align-center ga-2">
                <v-btn variant="tonal" color="secondary" prepend-icon="mdi-close" :to="{ name: 'system-modules' }">{{ t('common.cancel') }}</v-btn>
                <v-btn color="primary" prepend-icon="mdi-content-save-outline" :loading="saving" @click="submit">{{ t('common.save') }}</v-btn>
            </div>
        </div>

        <v-alert v-if="errorMsg" type="error" variant="tonal" closable class="mb-4" @click:close="errorMsg = ''">
            {{ errorMsg }}
        </v-alert>

        <v-card class="base-card pa-6">
            <v-form @submit.prevent="submit">
                <v-row class="app-form-grid">
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('system.modules.code') }} <span class="required-star">*</span></label>
                            <v-text-field v-model="form.code" placeholder="VD: txng_connections" variant="outlined" density="comfortable" hide-details="auto" required />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">Module cha</label>
                            <v-select
                                v-model="form.parent_id"
                                :items="parentOptions"
                                item-title="label"
                                item-value="id"
                                placeholder="Chọn nhóm cha (bỏ trống nếu là nhóm gốc)"
                                clearable
                                variant="outlined"
                                density="comfortable"
                                hide-details="auto"
                            />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('system.modules.nameVi') }} <span class="required-star">*</span></label>
                            <v-text-field v-model="form.name_vi" placeholder="Nhập tên tiếng Việt" variant="outlined" density="comfortable" hide-details="auto" required />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('system.modules.nameEn') }}</label>
                            <v-text-field v-model="form.name_en" placeholder="Nhập tên tiếng Anh" variant="outlined" density="comfortable" hide-details="auto" />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('system.modules.routePath') }}</label>
                            <v-text-field v-model="form.route_path" placeholder="/ten-chuc-nang" variant="outlined" density="comfortable" hide-details="auto" />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('system.modules.icon') }}</label>
                            <v-text-field v-model="form.icon" :prepend-inner-icon="form.icon || 'mdi-view-grid-outline'" placeholder="mdi-view-grid-outline" variant="outlined" density="comfortable" hide-details="auto" />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('common.sortOrder') }}</label>
                            <v-text-field v-model.number="form.sort_order" type="number" variant="outlined" density="comfortable" hide-details="auto" />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6" class="d-flex align-end ga-6 pb-2">
                        <v-switch v-model="form.is_menu" :label="t('system.modules.isMenu')" color="primary" hide-details />
                        <v-switch v-model="form.is_active" :label="t('common.active')" color="success" hide-details />
                    </v-col>
                    <v-col cols="12">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('common.description') }}</label>
                            <v-textarea v-model="form.description" rows="2" variant="outlined" hide-details="auto" />
                        </div>
                    </v-col>

                    <v-col cols="12">
                        <v-divider class="mb-4" />
                        <div class="d-flex align-center justify-space-between mb-2">
                            <div>
                                <div class="text-subtitle-2 font-weight-bold">Danh sách Action áp dụng cho Module</div>
                                <div class="text-caption text-medium-emphasis">
                                    Hệ thống sẽ tự động sinh mã quyền dạng <code>{{ form.code || 'module' }}.&lt;action&gt;</code> trong bảng Permissions.
                                </div>
                            </div>
                            <div class="d-flex ga-2">
                                <v-btn size="x-small" variant="tonal" color="primary" @click="selectAllActions">Chọn tất cả</v-btn>
                                <v-btn size="x-small" variant="text" color="secondary" @click="form.action_ids = []">Bỏ chọn</v-btn>
                            </div>
                        </div>
                        <v-row dense>
                            <v-col v-for="act in allActions" :key="act.id" cols="6" sm="4" md="3">
                                <v-checkbox
                                    v-model="form.action_ids"
                                    :value="act.id"
                                    :label="`${act.name_vi} (${act.code})`"
                                    density="compact"
                                    hide-details
                                    color="primary"
                                />
                            </v-col>
                        </v-row>
                    </v-col>
                </v-row>

                <div class="base-form-actions mt-4">
                    <v-btn variant="tonal" color="secondary" prepend-icon="mdi-close" :to="{ name: 'system-modules' }">{{ t('common.cancel') }}</v-btn>
                    <v-btn type="submit" color="primary" prepend-icon="mdi-content-save-outline" :loading="saving">{{ t('common.save') }}</v-btn>
                </div>
            </v-form>
        </v-card>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import api from '@/plugins/axios';
import { showRequestError, showSuccess } from '@/utils/swal';

const { t } = useI18n();
const route = useRoute();
const router = useRouter();
const saving = ref(false);
const errorMsg = ref('');
const allActions = ref([]);
const parentOptions = ref([]);
const isEdit = computed(() => Boolean(route.params.id));

const form = reactive({
    code: '',
    name_vi: '',
    name_en: '',
    icon: 'mdi-view-grid-outline',
    route_path: '',
    parent_id: null,
    sort_order: 0,
    is_menu: true,
    is_active: true,
    description: '',
    action_ids: [],
});

function flattenTree(nodes, depth = 0, excludeId = null) {
    const list = [];
    for (const n of nodes || []) {
        if (excludeId && n.id === Number(excludeId)) continue;
        list.push({
            id: n.id,
            label: `${'— '.repeat(depth)}${n.name_vi} (${n.code})`,
        });
        if (n.children && n.children.length > 0) {
            list.push(...flattenTree(n.children, depth + 1, excludeId));
        }
    }
    return list;
}

function selectAllActions() {
    form.action_ids = allActions.value.map((a) => a.id);
}

async function loadMeta() {
    const [treeRes, actionsRes] = await Promise.all([
        api.get('/modules/tree').catch(() => ({ data: { data: [] } })),
        api.get('/actions', { params: { all: 1 } }).catch(() => ({ data: { data: [] } })),
    ]);
    parentOptions.value = flattenTree(treeRes.data.data || [], 0, route.params.id);
    allActions.value = actionsRes.data.data || [];
}

async function loadDetail() {
    if (!isEdit.value) return;
    const { data } = await api.get(`/modules/${route.params.id}`);
    const detail = data.data || {};
    Object.assign(form, {
        code: detail.code || '',
        name_vi: detail.name_vi || '',
        name_en: detail.name_en || '',
        icon: detail.icon || 'mdi-view-grid-outline',
        route_path: detail.route_path || '',
        parent_id: detail.parent_id ?? null,
        sort_order: detail.sort_order ?? 0,
        is_menu: Boolean(detail.is_menu),
        is_active: Boolean(detail.is_active),
        description: detail.description || '',
        action_ids: detail.action_ids || [],
    });
}

async function submit() {
    saving.value = true;
    errorMsg.value = '';
    try {
        if (isEdit.value) {
            await api.put(`/modules/${route.params.id}`, form);
            await showSuccess('Thành công', 'Cập nhật module thành công.');
        } else {
            await api.post('/modules', form);
            await showSuccess('Thành công', 'Tạo module thành công.');
        }
        router.push({ name: 'system-modules' });
    } catch (e) {
        showRequestError(e, 'Lưu thất bại', 'Lưu module thất bại.');
    } finally {
        saving.value = false;
    }
}

onMounted(async () => {
    await loadMeta();
    await loadDetail();
});
</script>
