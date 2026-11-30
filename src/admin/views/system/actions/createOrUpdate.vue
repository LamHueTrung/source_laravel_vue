<template>
    <div class="base-page">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">
                    {{ isEdit ? t('system.actions.edit') : t('system.actions.create') }}
                </h1>
            </div>
            <div class="d-flex align-center ga-2">
                <v-btn variant="tonal" color="secondary" prepend-icon="mdi-close" :to="{ name: 'system-actions' }">{{ t('common.cancel') }}</v-btn>
                <v-btn color="primary" prepend-icon="mdi-content-save-outline" :loading="saving" @click="submit">{{ t('common.save') }}</v-btn>
            </div>
        </div>

        <v-card class="base-card pa-6">
            <v-form @submit.prevent="submit">
                <v-row class="app-form-grid">
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('system.actions.code') }} <span class="required-star">*</span></label>
                            <v-text-field v-model="form.code" placeholder="VD: view, create, update" variant="outlined" density="comfortable" hide-details="auto" required />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('system.actions.nameVi') }} <span class="required-star">*</span></label>
                            <v-text-field v-model="form.name_vi" placeholder="Nhập tên tiếng Việt" variant="outlined" density="comfortable" hide-details="auto" required />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('system.actions.nameEn') }}</label>
                            <v-text-field v-model="form.name_en" placeholder="Nhập tên tiếng Anh" variant="outlined" density="comfortable" hide-details="auto" />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('common.sortOrder') }}</label>
                            <v-text-field v-model.number="form.sort_order" type="number" variant="outlined" density="comfortable" hide-details="auto" />
                        </div>
                    </v-col>
                    <v-col cols="12" md="6">
                        <v-switch v-model="form.is_active" :label="t('common.active')" color="success" hide-details />
                    </v-col>
                    <v-col cols="12">
                        <div class="app-field-group">
                            <label class="app-field-label">{{ t('common.description') }}</label>
                            <v-textarea v-model="form.description" rows="2" variant="outlined" hide-details="auto" />
                        </div>
                    </v-col>
                </v-row>

                <div class="base-form-actions">
                    <v-btn variant="tonal" color="secondary" prepend-icon="mdi-close" :to="{ name: 'system-actions' }">{{ t('common.cancel') }}</v-btn>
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
const isEdit = computed(() => Boolean(route.params.id));

const form = reactive({
    code: '',
    name_vi: '',
    name_en: '',
    sort_order: 0,
    is_active: true,
    description: '',
});

async function loadDetail() {
    if (!isEdit.value) return;
    const { data } = await api.get(`/actions/${route.params.id}`);
    Object.assign(form, data.data || {});
}

async function submit() {
    saving.value = true;
    try {
        if (isEdit.value) {
            await api.put(`/actions/${route.params.id}`, form);
            await showSuccess('Thành công', 'Cập nhật action thành công.');
        } else {
            await api.post('/actions', form);
            await showSuccess('Thành công', 'Tạo action thành công.');
        }
        router.push({ name: 'system-actions' });
    } catch (e) {
        showRequestError(e, 'Lưu thất bại', 'Không thể lưu action.');
    } finally {
        saving.value = false;
    }
}

onMounted(loadDetail);
</script>
