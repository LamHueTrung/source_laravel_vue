<template>
    <BaseDataTableList
        ref="tableRef"
        :title="t('menu.users')"
        subtitle="Quản lý tài khoản, ảnh đại diện, vai trò và trạng thái hoạt động"
        api-url="/users"
        module="users"
        :headers="headers"
        :extra-params="extraParams"
        :create-text="t('common.add')"
        :search-placeholder="t('common.search')"
        @create="router.push({ name: 'users-create' })"
        @edit="(item) => router.push({ name: 'users-edit', params: { id: item.id } })"
    >
        <template #filters="{ reload }">
            <v-select
                v-model="filters.role_id"
                :items="roles"
                item-title="name"
                item-value="id"
                placeholder="Tất cả vai trò"
                density="compact"
                variant="outlined"
                hide-details
                clearable
                style="min-width: 200px; max-width: 240px"
                @update:model-value="reload"
            />
            <v-select
                v-model="filters.is_active"
                :items="statusOptions"
                item-title="title"
                item-value="value"
                placeholder="Tất cả trạng thái"
                density="compact"
                variant="outlined"
                hide-details
                clearable
                style="min-width: 170px; max-width: 200px"
                @update:model-value="reload"
            />
        </template>

        <template #item.account="{ item }">
            <div class="d-flex align-center ga-3 py-1">
                <v-avatar size="36" color="primary" variant="tonal">
                    <v-img v-if="item.avatar_url" :src="item.avatar_url" cover />
                    <span v-else class="text-caption font-weight-bold text-primary">
                        {{ (item.name || item.username || 'U').slice(0, 2).toUpperCase() }}
                    </span>
                </v-avatar>
                <div>
                    <div class="text-body-2 font-weight-medium">{{ item.name }}</div>
                    <div class="text-caption text-medium-emphasis">@{{ item.username }}</div>
                </div>
            </div>
        </template>

        <template #item.contact="{ item }">
            <div>{{ item.email }}</div>
            <div v-if="item.phone" class="text-caption text-medium-emphasis">{{ item.phone }}</div>
        </template>

        <template #item.roles="{ item }">
            <v-chip v-for="r in item.roles" :key="r.id" size="x-small" color="primary" variant="tonal" class="mr-1">
                {{ r.name }}
            </v-chip>
        </template>

        <template #item.is_active="{ item }">
            <div class="d-flex align-center ga-1">
                <v-chip size="small" :color="item.is_active ? 'success' : 'error'" variant="tonal">
                    {{ item.is_active ? t('common.active') : t('common.inactive') }}
                </v-chip>
                <v-chip v-if="isUserLocked(item)" size="x-small" color="warning" variant="tonal">
                    Đang khóa
                </v-chip>
            </div>
        </template>

        <template #row-actions="{ item }">
            <v-btn
                v-if="auth.hasPermission('users.update') && isUserLocked(item)"
                icon="mdi-lock-open-outline"
                size="small"
                variant="text"
                color="warning"
                title="Mở khóa tài khoản"
                @click="unlockUser(item)"
            />
            <v-btn
                v-if="auth.hasPermission('users.update') && item.id !== auth.user?.id"
                :icon="item.is_active ? 'mdi-account-off-outline' : 'mdi-account-check-outline'"
                size="small"
                variant="text"
                :color="item.is_active ? 'secondary' : 'success'"
                :title="item.is_active ? 'Vô hiệu hóa' : 'Kích hoạt'"
                @click="toggleActive(item)"
            />
        </template>
    </BaseDataTableList>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';
import { showRequestError, showSuccess } from '@/utils/swal';
import BaseDataTableList from '@/components/common/BaseDataTableList.vue';

const { t } = useI18n();
const router = useRouter();
const auth = useAuthStore();

const tableRef = ref(null);
const roles = ref([]);
const filters = reactive({
    role_id: null,
    is_active: null,
});

const statusOptions = [
    { title: 'Đang hoạt động', value: true },
    { title: 'Ngưng hoạt động', value: false },
];

const headers = [
    { title: 'Tài khoản', key: 'account', sortable: false, minWidth: 240 },
    { title: 'Email / SĐT', key: 'contact', sortable: false, minWidth: 220 },
    { title: 'Vai trò', key: 'roles', sortable: false, minWidth: 200 },
    { title: 'Trạng thái', key: 'is_active', sortable: false, width: 150 },
];

const extraParams = computed(() => ({
    role_id: filters.role_id || undefined,
    is_active: filters.is_active !== null ? filters.is_active : undefined,
}));

function isUserLocked(item) {
    return item.locked_until && new Date(item.locked_until).getTime() > Date.now();
}

async function loadRoles() {
    const { data } = await api.get('/roles').catch(() => ({ data: { data: [] } }));
    roles.value = data.data || [];
}

async function toggleActive(item) {
    try {
        const { data } = await api.patch(`/users/${item.id}/toggle-active`);
        await showSuccess('Thành công', data.message || 'Cập nhật trạng thái thành công.');
        tableRef.value?.reload();
    } catch (e) {
        showRequestError(e, 'Thất bại', 'Không thể thay đổi trạng thái.');
    }
}

async function unlockUser(item) {
    try {
        const { data } = await api.post(`/users/${item.id}/unlock`);
        await showSuccess('Thành công', data.message || 'Đã mở khóa tài khoản.');
        tableRef.value?.reload();
    } catch (e) {
        showRequestError(e, 'Thất bại', 'Không thể mở khóa tài khoản.');
    }
}

onMounted(loadRoles);
</script>
