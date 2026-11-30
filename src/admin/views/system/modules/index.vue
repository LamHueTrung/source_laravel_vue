<template>
    <div class="base-page">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">{{ t('system.modules.title') }}</h1>
                <p class="base-page-subtitle">{{ t('system.modules.subtitle') }}</p>
            </div>
            <v-btn
                v-if="auth.hasPermission('modules.create')"
                color="primary"
                prepend-icon="mdi-plus"
                :to="{ name: 'system-modules-create' }"
            >
                {{ t('common.create') }}
            </v-btn>
        </div>

        <div class="base-card">
            <div class="base-filter-bar">
                <v-text-field
                    v-model="search"
                    :placeholder="t('common.search')"
                    prepend-inner-icon="mdi-magnify"
                    density="compact"
                    variant="outlined"
                    hide-details
                    clearable
                    style="max-width: 320px"
                    @keyup.enter="fetchItems"
                    @click:clear="fetchItems"
                />
                <v-btn color="primary" variant="tonal" prepend-icon="mdi-magnify" @click="fetchItems">Tìm kiếm</v-btn>
            </div>

            <v-data-table :headers="headers" :items="items" :loading="loading" item-value="id" density="comfortable">
                <template #item.name_vi="{ item }">
                    <div class="d-flex align-center ga-2">
                        <v-icon v-if="item.icon" :icon="item.icon" size="18" color="primary" />
                        <span>{{ item.name_vi }}</span>
                    </div>
                </template>
                <template #item.parent="{ item }">
                    <span v-if="item.parent" class="text-body-2">{{ item.parent.name_vi }}</span>
                    <span v-else class="text-caption text-medium-emphasis">— Nhóm gốc —</span>
                </template>
                <template #item.permissions_count="{ item }">
                    <v-chip size="x-small" color="primary" variant="tonal">
                        {{ item.permissions_count ?? (item.permissions?.length || 0) }} quyền
                    </v-chip>
                </template>
                <template #item.is_active="{ item }">
                    <v-chip :color="item.is_active ? 'success' : 'grey'" size="small">
                        {{ item.is_active ? t('common.active') : t('common.inactive') }}
                    </v-chip>
                </template>
                <template #item.actions="{ item }">
                    <v-btn
                        v-if="auth.hasPermission('modules.update')"
                        icon="mdi-pencil"
                        size="small"
                        variant="text"
                        color="primary"
                        :to="{ name: 'system-modules-edit', params: { id: item.id } }"
                    />
                    <v-btn
                        v-if="auth.hasPermission('modules.delete')"
                        icon="mdi-delete"
                        size="small"
                        variant="text"
                        color="error"
                        @click="confirmDelete(item)"
                    />
                </template>
            </v-data-table>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import api from '@/plugins/axios';
import { useAuthStore } from '@/stores/auth';
import { modal, showRequestError, showSuccess } from '@/utils/swal';

const { t } = useI18n();
const auth = useAuthStore();

const items = ref([]);
const loading = ref(false);
const search = ref('');

const headers = computed(() => [
    { title: t('system.modules.code'), key: 'code', minWidth: 150 },
    { title: t('system.modules.nameVi'), key: 'name_vi', minWidth: 210 },
    { title: 'Module cha', key: 'parent', sortable: false, minWidth: 170 },
    { title: t('system.modules.routePath'), key: 'route_path', minWidth: 170 },
    { title: 'Actions / Quyền', key: 'permissions_count', sortable: false, width: 140 },
    { title: t('common.sortOrder'), key: 'sort_order', width: 100 },
    { title: t('common.status'), key: 'is_active', width: 130 },
    { title: t('common.actions'), key: 'actions', sortable: false, align: 'end', width: 120 },
]);

async function fetchItems() {
    loading.value = true;
    try {
        const { data } = await api.get('/modules', { params: { search: search.value || undefined, per_page: 100 } });
        items.value = data.data || [];
    } catch (e) {
        showRequestError(e, 'Tải dữ liệu thất bại', 'Không thể tải danh sách module.');
    } finally {
        loading.value = false;
    }
}

async function confirmDelete(item) {
    const res = await modal({
        icon: 'question',
        title: 'Xác nhận xóa Module',
        text: `Bạn có chắc chắn muốn xóa module "${item.name_vi}"?`,
        showCancelButton: true,
    });
    if (!res.isConfirmed) return;

    try {
        await api.delete(`/modules/${item.id}`);
        await showSuccess('Thành công', 'Xóa module thành công.');
        await fetchItems();
    } catch (e) {
        showRequestError(e, 'Xóa thất bại', 'Không thể xóa module này.');
    }
}

onMounted(fetchItems);
</script>
