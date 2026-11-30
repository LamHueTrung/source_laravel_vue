import { defineStore } from 'pinia';
import api from '@/plugins/axios';
import vuetify from '@/plugins/vuetify';

function setFavicon(url) {
    if (!url || typeof document === 'undefined') return;
    let link = document.querySelector("link[rel~='icon']");
    if (!link) {
        link = document.createElement('link');
        link.rel = 'icon';
        document.head.appendChild(link);
    }
    link.href = url;
}

export const useSystemConfigStore = defineStore('systemConfig', {
    state: () => ({
        loaded: false,
        configs: {
            app_name: 'TXNG Sync Hub — Đồng Tháp',
            app_subtitle: 'Truy xuất nguồn gốc QG',
            app_logo: '',
            app_primary_color: '#1d5fe8',
            app_bg_color: '#edf2fb',
            default_locale: 'vi',
            enable_theme_color_config: false,
        },
    }),
    getters: {
        appName: (state) => state.configs.app_name || 'TXNG Sync Hub — Đồng Tháp',
        appSubtitle: (state) => state.configs.app_subtitle || 'Truy xuất nguồn gốc QG',
        appLogo: (state) => state.configs.app_logo || '',
        enableThemeColorConfig: (state) => Boolean(state.configs.enable_theme_color_config),
        primaryColor: (state) => state.configs.app_primary_color || '#1d5fe8',
        bgColor: (state) => state.configs.app_bg_color || '#edf2fb',
    },
    actions: {
        async fetchPublicConfigs() {
            try {
                const { data } = await api.get('/system-configs/public');
                const incoming = data?.data || {};
                this.configs = { ...this.configs, ...incoming };
            } catch {
                // Keep defaults
            } finally {
                this.loaded = true;
                this.applyBranding();
            }
        },
        applyBranding(pageTitle = '') {
            if (typeof document === 'undefined') return;

            // 1. Tiêu đề tab trình duyệt
            document.title = pageTitle ? `${pageTitle} | ${this.appName}` : this.appName;

            // 2. Favicon
            if (this.appLogo) {
                setFavicon(this.appLogo);
            }

            // 3. Màu chủ đạo & Màu nền (chỉ áp dụng khi bật flag ENABLE_THEME_COLOR_CONFIG=true)
            const root = document.documentElement;
            if (this.enableThemeColorConfig) {
                if (this.primaryColor) {
                    root.style.setProperty('--color-primary', this.primaryColor);
                    root.style.setProperty(
                        '--color-gradient-primary',
                        `linear-gradient(135deg, ${this.primaryColor} 0%, ${this.primaryColor} 100%)`
                    );
                    if (vuetify?.theme?.themes?.value?.light?.colors) {
                        vuetify.theme.themes.value.light.colors.primary = this.primaryColor;
                    }
                }
                if (this.bgColor) {
                    root.style.setProperty('--color-bg-page', this.bgColor);
                }
            } else {
                root.style.removeProperty('--color-primary');
                root.style.removeProperty('--color-gradient-primary');
                root.style.removeProperty('--color-bg-page');
            }
            root.style.removeProperty('--app-bg-image');
        },
    },
});
