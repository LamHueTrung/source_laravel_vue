import { computed } from 'vue';
import { useAuthStore } from '@/stores/auth';

export const DEFAULT_PROVINCE_CODE = '87'; // Đồng Tháp

export function isProvinceSelectionField(field = {}) {
    const key = String(field.model || field.key || '').toLowerCase();
    return ['province_code', 'matinh', 'province_id', 'tinh_id'].includes(key);
}

export function isWardSelectionField(field = {}) {
    const key = String(field.model || field.key || '').toLowerCase();
    return ['ward_code', 'maxa', 'ward_id', 'xa_id', 'phuongxa'].includes(key);
}

export function getWardScopedLocation(user = null) {
    if (!user) return { isScoped: false, provinceCode: DEFAULT_PROVINCE_CODE, wardCodes: [] };
    const isScoped = Number(user.role_level) === 2 && !user.is_super_admin;
    const rawList = Array.isArray(user.listfullprovince) ? user.listfullprovince : [];
    const wardCodes = rawList
        .map((item) => (typeof item === 'object' ? item.ward_code || item.maxa || item.code : item))
        .filter(Boolean);

    return {
        isScoped,
        provinceCode: user.province_code || DEFAULT_PROVINCE_CODE,
        wardCodes,
    };
}

/**
 * Vue 3 composable thay thế cho wardScopedDynamicFormMixin (Vue 2).
 */
export function useWardScope() {
    const auth = useAuthStore();
    const scope = computed(() => getWardScopedLocation(auth.user));

    function filterWardOptions(field, items = []) {
        if (!scope.value.isScoped || !isWardSelectionField(field)) {
            return items;
        }
        const allowed = new Set(scope.value.wardCodes.map(String));
        if (allowed.size === 0) return items;
        return items.filter((item) => {
            const val = item?.code ?? item?.maxa ?? item?.id ?? item;
            return allowed.has(String(val));
        });
    }

    function isFieldLockedByScope(field) {
        if (!scope.value.isScoped) return false;
        if (isProvinceSelectionField(field)) return true;
        if (isWardSelectionField(field) && scope.value.wardCodes.length === 1) return true;
        return false;
    }

    return {
        scope,
        filterWardOptions,
        isFieldLockedByScope,
        isProvinceSelectionField,
        isWardSelectionField,
    };
}
