<template>
    <div class="base-page">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">{{ t('menu.roles') }}</h1>
                <p class="base-page-subtitle">
                    Quản lý danh sách vai trò và phân quyền động theo Module → Action
                </p>
            </div>
            <v-btn
                v-if="auth.hasPermission('roles.create')"
                color="primary"
                prepend-icon="mdi-plus"
                :to="{ name: 'roles-create' }"
            >
                {{ t('common.add') }}
            </v-btn>
        </div>

        <v-card rounded="lg" elevation="1" class="pa-4">
            <div class="d-flex flex-wrap align-center ga-3 mb-4">
                <v-text-field
                    v-model="search"
                    placeholder="Tìm theo mã hoặc tên vai trò..."
                    prepend-inner-icon="mdi-magnify"
                    density="compact"
                    variant="outlined"
                    hide-details
                    clearable
                    style="min-width: 260px; max-width: 360px"
                    @keyup.enter="loadData"
                    @click:clear="loadData"
                />
                <v-btn color="primary" variant="tonal" prepend-icon="mdi-magnify" @click="loadData">Tìm kiếm</v-btn>
            </div>

            <v-data-table
                :headers="headers"
                :items="roles"
                :loading="loading"
                item-value="id"
                density="comfortable"
            >
                <template #item.code="{ item }">
                    <div class="d-flex align-center ga-2">
                        <span class="font-weight-medium">{{ item.code }}</span>
                        <v-chip v-if="item.is_system" size="x-small" color="warning" variant="tonal">Hệ thống</v-chip>
                    </div>
                </template>

                <template #item.default_route="{ item }">
                    <code>{{ item.default_route || '/' }}</code>
                </template>

                <template #item.users_count="{ item }">
                    <v-chip size="small" color="secondary" variant="tonal">
                        {{ item.users_count || 0 }} tài khoản
                    </v-chip>
                </template>

                <template #item.permissions="{ item }">
                    <v-chip size="small" color="primary" variant="tonal">
                        {{ (item.permissions || []).length }} quyền
                    </v-chip>
                </template>

                <template #item.is_active="{ item }">
                    <v-chip size="small" :color="item.is_active ? 'success' : 'grey'" variant="tonal">
                        {{ item.is_active ? t('common.active') : t('common.inactive') }}
                    </v-chip>
                </template>

                <template #item.actions="{ item }">
                    <div class="d-flex justify-end ga-1">
                        <v-btn
                            v-if="auth.hasPermission('roles.update')"
                            icon="mdi-pencil"
                            size="small"
                            variant="text"
                            color="primary"
                            title="Chỉnh sửa phân quyền"
                            :to="{ name: 'roles-edit', params: { id: item.id } }"
                        />
                        <v-btn
                            v-if="auth.hasPermission('roles.delete') && !item.is_system"
                            icon="mdi-delete"
                            size="small"
                            variant="text"
                            color="error"
                            title="Xóa vai trò"
                            @click="handleDelete(item)"
                        />
                    </div>
                </template>
            </v-data-table>
        </v-card>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';
import { modal, showRequestError, showSuccess } from '@/utils/swal';

const { t } = useI18n();
const auth = useAuthStore();

const roles = ref([]);
const search = ref('');
const loading = ref(false);

const headers = [
    { title: 'Mã vai trò', key: 'code', minWidth: 180 },
    { title: 'Tên vai trò', key: 'name', minWidth: 220 },
    { title: 'Trang mặc định', key: 'default_route', width: 170 },
    { title: 'Tài khoản', key: 'users_count', align: 'center', width: 120 },
    { title: 'Số quyền', key: 'permissions', sortable: false, align: 'center', width: 120 },
    { title: 'Trạng thái', key: 'is_active', align: 'center', width: 130 },
    { title: 'Thao tác', key: 'actions', sortable: false, align: 'end', width: 120 },
];

async function loadData() {
    loading.value = true;
    try {
        const { data } = await api.get('/roles', { params: { search: search.value || undefined } });
        roles.value = data.data || [];
    } catch (e) {
        showRequestError(e, 'Tải dữ liệu thất bại', 'Không thể tải danh sách vai trò.');
    } finally {
        loading.value = false;
    }
}

async function handleDelete(role) {
    const res = await modal({
        icon: 'question',
        title: 'Xác nhận xóa vai trò',
        text: `Bạn có chắc chắn muốn xóa vai trò "${role.name}"?`,
        showCancelButton: true,
    });
    if (!res.isConfirmed) return;

    try {
        await api.delete(`/roles/${role.id}`);
        await showSuccess('Thành công', 'Đã xóa vai trò thành công.');
        await loadData();
    } catch (e) {
        showRequestError(e, 'Xóa thất bại', 'Không thể xóa vai trò này.');
    }
}

onMounted(loadData);
</script>
