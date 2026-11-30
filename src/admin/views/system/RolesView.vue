<template>
    <BaseDataTableList
        ref="tableRef"
        :title="t('menu.roles')"
        subtitle="Quản lý danh sách vai trò và phân quyền động theo Module → Action"
        api-url="/roles"
        module-code="roles"
        :headers="headers"
        search-placeholder="Tìm theo mã hoặc tên vai trò..."
        :create-text="t('common.add')"
        @create="router.push({ name: 'roles-create' })"
        @edit="(item) => router.push({ name: 'roles-edit', params: { id: item.id } })"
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
    </BaseDataTableList>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import BaseDataTableList from '@/components/common/BaseDataTableList.vue';

const { t } = useI18n();
const router = useRouter();
const tableRef = ref(null);

const headers = [
    { title: 'Mã vai trò', key: 'code', minWidth: 180 },
    { title: 'Tên vai trò', key: 'name', minWidth: 220 },
    { title: 'Trang mặc định', key: 'default_route', width: 170 },
    { title: 'Tài khoản', key: 'users_count', align: 'center', width: 120 },
    { title: 'Số quyền', key: 'permissions', sortable: false, align: 'center', width: 120 },
    { title: 'Trạng thái', key: 'is_active', align: 'center', width: 130 },
];
</script>
