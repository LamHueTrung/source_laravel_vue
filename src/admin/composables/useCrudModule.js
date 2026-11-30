import { reactive, ref } from 'vue';
import ApiService from '@/services/api.service';

export function useCrudModule(moduleConfig, defaultFilters = {}) {
    const items = ref([]);
    const loading = ref(false);
    const saving = ref(false);
    const errorMsg = ref('');
    const successMsg = ref('');

    const pagination = reactive({
        page: 1,
        perPage: 15,
        total: 0,
        lastPage: 1,
    });

    const filters = reactive({
        search: '',
        ...defaultFilters,
    });

    async function fetchList({ append = false } = {}) {
        loading.value = true;
        errorMsg.value = '';
        try {
            const res = await ApiService.get(moduleConfig.api.base, {
                ...filters,
                page: pagination.page,
                per_page: pagination.perPage,
            });
            const rows = res.data || [];
            items.value = append ? [...items.value, ...rows] : rows;
            pagination.total = res.total ?? rows.length;
            pagination.lastPage = res.last_page ?? 1;
        } catch (err) {
            errorMsg.value = ApiService.extractErrorMessage(err);
        } finally {
            loading.value = false;
        }
    }

    async function searchList() {
        pagination.page = 1;
        await fetchList({ append: false });
    }

    async function loadMore() {
        if (loading.value || pagination.page >= pagination.lastPage) return;
        pagination.page += 1;
        await fetchList({ append: true });
    }

    async function createItem(payload) {
        saving.value = true;
        errorMsg.value = '';
        try {
            await ApiService.create(moduleConfig.api.base, payload);
            successMsg.value = 'Thêm mới thành công.';
            await searchList();
            return true;
        } catch (err) {
            errorMsg.value = ApiService.extractErrorMessage(err);
            return false;
        } finally {
            saving.value = false;
        }
    }

    async function updateItem(id, payload) {
        saving.value = true;
        errorMsg.value = '';
        try {
            await ApiService.update(moduleConfig.api.base, id, payload);
            successMsg.value = 'Cập nhật thành công.';
            await fetchList({ append: false });
            return true;
        } catch (err) {
            errorMsg.value = ApiService.extractErrorMessage(err);
            return false;
        } finally {
            saving.value = false;
        }
    }

    async function deleteItem(id) {
        errorMsg.value = '';
        try {
            await ApiService.remove(moduleConfig.api.base, id);
            successMsg.value = 'Xóa bản ghi thành công.';
            await fetchList({ append: false });
            return true;
        } catch (err) {
            errorMsg.value = ApiService.extractErrorMessage(err);
            return false;
        }
    }

    async function exportData(filename = 'export.csv') {
        if (!moduleConfig.api.export) return;
        await ApiService.exportBlob(moduleConfig.api.export, { ...filters }, filename);
    }

    async function importData(rows) {
        if (!moduleConfig.api.import) return false;
        saving.value = true;
        errorMsg.value = '';
        try {
            const res = await ApiService.importRows(moduleConfig.api.import, rows);
            successMsg.value = res.message || 'Nhập dữ liệu thành công.';
            await searchList();
            return true;
        } catch (err) {
            errorMsg.value = ApiService.extractErrorMessage(err);
            return false;
        } finally {
            saving.value = false;
        }
    }

    return {
        items,
        loading,
        saving,
        errorMsg,
        successMsg,
        pagination,
        filters,
        fetchList,
        searchList,
        loadMore,
        createItem,
        updateItem,
        deleteItem,
        exportData,
        importData,
    };
}
