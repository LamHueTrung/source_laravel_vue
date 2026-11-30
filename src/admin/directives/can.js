import { useAuthStore } from '@/stores/auth';

function applyVisibility(el, binding) {
    const auth = useAuthStore();
    const allowed = auth.hasPermission(binding.value);

    if (el.__vCanOriginalDisplay === undefined) {
        el.__vCanOriginalDisplay = el.style.display || '';
    }

    el.style.display = allowed ? el.__vCanOriginalDisplay : 'none';
}

export default {
    mounted(el, binding) {
        applyVisibility(el, binding);
    },
    updated(el, binding) {
        applyVisibility(el, binding);
    },
};
