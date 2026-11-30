<template>
    <BaseDynamicForm
        ref="dynamicFormRef"
        :title="isEdit ? 'Cập nhật vai trò & phân quyền' : 'Thêm mới vai trò'"
        :subtitle="isEdit ? `Mã vai trò: ${form.code}` : 'Khai báo thông tin vai trò và cấu hình ma trận quyền'"
        :tabs="tabs"
        :saving="saving"
        :submit-text="isEdit ? 'Lưu phân quyền' : 'Tạo vai trò'"
        @submit="submit"
        @cancel="router.push({ name: 'roles' })"
        @back="router.push({ name: 'roles' })"
    >
        <!-- Tab 1: Thông tin chung -->
        <template #tab-general>
            <v-row class="app-form-grid">
                <v-col cols="12" md="6">
                    <div class="app-field-group">
                        <label class="app-field-label">Mã vai trò <span class="required-star">*</span></label>
                        <v-text-field
                            v-model="form.code"
                            placeholder="VD: operator"
                            :disabled="isEdit && editingIsSystem"
                            :rules="[(v) => Boolean(v) || 'Vui lòng nhập mã vai trò']"
                            variant="outlined"
                            density="comfortable"
                            hide-details="auto"
                        />
                    </div>
                </v-col>
                <v-col cols="12" md="6">
                    <div class="app-field-group">
                        <label class="app-field-label">Tên vai trò <span class="required-star">*</span></label>
                        <v-text-field
                            v-model="form.name"
                            placeholder="Nhập tên vai trò"
                            :rules="[(v) => Boolean(v) || 'Vui lòng nhập tên vai trò']"
                            variant="outlined"
                            density="comfortable"
                            hide-details="auto"
                        />
                    </div>
                </v-col>
                <v-col cols="12" md="6">
                    <div class="app-field-group">
                        <label class="app-field-label">Trang mặc định</label>
                        <v-text-field
                            v-model="form.default_route"
                            placeholder="/"
                            prepend-inner-icon="mdi-star-outline"
                            variant="outlined"
                            density="comfortable"
                            hide-details="auto"
                        />
                    </div>
                </v-col>
                <v-col cols="12" md="6">
                    <div class="app-field-group">
                        <label class="app-field-label">Trạng thái</label>
                        <v-switch
                            v-model="form.is_active"
                            :disabled="isEdit && editingIsSystem"
                            label="Kích hoạt vai trò"
                            color="success"
                            hide-details
                        />
                    </div>
                </v-col>
                <v-col cols="12">
                    <div class="app-field-group">
                        <label class="app-field-label">Mô tả</label>
                        <v-textarea
                            v-model="form.description"
                            placeholder="Mô tả chi tiết phạm vi vai trò"
                            rows="3"
                            variant="outlined"
                            density="comfortable"
                            hide-details="auto"
                        />
                    </div>
                </v-col>
            </v-row>
        </template>

        <!-- Tab 2: Phân quyền chi tiết -->
        <template #tab-permissions>
            <PermissionTreeSelector
                v-model="form.permission_ids"
                v-model:default-route="form.default_route"
                :tree="permissionTree"
            />
        </template>
    </BaseDynamicForm>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/plugins/axios';
import { showRequestError, showSuccess } from '@/utils/swal';
import BaseDynamicForm from '@/components/common/BaseDynamicForm.vue';
import PermissionTreeSelector from '@/components/system/PermissionTreeSelector.vue';

const route = useRoute();
const router = useRouter();
const isEdit = computed(() => Boolean(route.params.id));

const dynamicFormRef = ref(null);
const permissionTree = ref([]);
const saving = ref(false);
const editingIsSystem = ref(false);

const form = reactive({
    code: '',
    name: '',
    description: '',
    default_route: '/',
    is_active: true,
    permission_ids: [],
});

const tabs = computed(() => [
    { key: 'general', label: 'Thông tin chung', icon: 'mdi-information-outline' },
    {
        key: 'permissions',
        label: `Phân quyền chi tiết (${form.permission_ids.length})`,
        icon: 'mdi-shield-check-outline',
    },
]);

async function loadInitial() {
    try {
        const tasks = [api.get('/permissions/tree')];
        if (isEdit.value) {
            tasks.push(api.get(`/roles/${route.params.id}`));
        }
        const [treeRes, roleRes] = await Promise.all(tasks);
        permissionTree.value = treeRes.data.data || [];

        if (roleRes?.data?.data) {
            const r = roleRes.data.data;
            editingIsSystem.value = Boolean(r.is_system);
            Object.assign(form, {
                code: r.code || '',
                name: r.name || '',
                description: r.description || '',
                default_route: r.default_route || '/',
                is_active: Boolean(r.is_active),
                permission_ids: (r.permissions || []).map((p) => p.id),
            });
        }
    } catch (e) {
        showRequestError(e, 'Tải dữ liệu thất bại', 'Không thể tải thông tin vai trò.');
    }
}

async function submit() {
    saving.value = true;
    try {
        if (isEdit.value) {
            await api.put(`/roles/${route.params.id}`, form);
            await showSuccess('Thành công', 'Cập nhật phân quyền thành công.');
        } else {
            await api.post('/roles', form);
            await showSuccess('Thành công', 'Tạo vai trò thành công.');
        }
        router.push({ name: 'roles' });
    } catch (e) {
        showRequestError(e, 'Lưu thất bại', 'Không thể lưu vai trò.');
    } finally {
        saving.value = false;
    }
}

onMounted(loadInitial);
</script>
