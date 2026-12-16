import { defineStore } from 'pinia';
import api from '@/plugins/axios';
import i18n from '@/plugins/i18n';

function matchPermission(user, expression) {
    if (!expression) return true;
    if (!user) return false;
    if (user.is_super_admin) return true;

    const perms = user.permissions || [];
    if (perms.includes('*')) return true;

    const candidates = Array.isArray(expression)
        ? expression
        : String(expression)
              .split('|')
              .map((s) => s.trim())
              .filter(Boolean);

    return candidates.some((code) => code === '*' || perms.includes(code));
}

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
        token: null,
        initialized: false,
    }),
    getters: {
        isAuthenticated: (state) => Boolean(state.user),
        isSuperAdmin: (state) => Boolean(state.user?.is_super_admin),
        isAdmin: (state) => Boolean(state.user?.is_admin || state.user?.is_super_admin),
        defaultRoute: (state) => {
            const route = state.user?.default_route;
            return !route || route === '/' ? '/tong-quan-ban-do' : route;
        },
        permissions: (state) => state.user?.permissions || [],
        menus: (state) => state.user?.menus || [],
        hasPermission: (state) => (expression) => matchPermission(state.user, expression),
        can: (state) => (expression) => matchPermission(state.user, expression),
    },
    actions: {
        async fetchMe() {
            try {
                const { data } = await api.get('/auth/me');
                const user = data?.data?.user ?? data?.user ?? null;
                this.user = user;
                if (user?.locale) {
                    i18n.global.locale.value = user.locale;
                    localStorage.setItem('app_locale', user.locale);
                }
            } catch {
                this.user = null;
            } finally {
                this.initialized = true;
            }
        },
        async login(payload) {
            const { data } = await api.post('/auth/login', payload);
            const user = data?.data?.user ?? data?.user ?? null;
            this.user = user;
            this.initialized = true;
            if (user?.locale) {
                i18n.global.locale.value = user.locale;
                localStorage.setItem('app_locale', user.locale);
            }
            return user;
        },
        async logout() {
            try {
                await api.post('/auth/logout');
            } finally {
                this.user = null;
            }
        },
        async setLocale(locale) {
            i18n.global.locale.value = locale;
            localStorage.setItem('app_locale', locale);
            if (this.user) {
                await api.post('/auth/locale', { locale }).catch(() => {});
            }
        },
    },
});
