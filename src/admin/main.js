import './assets/css/base.css';
import './assets/css/common.css';
import './assets/css/badge.css';
import './assets/css/button.css';
import './assets/css/media-fallback.css';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import { useAuthStore } from '@/stores/auth';
import { useSystemConfigStore } from '@/stores/systemConfig';
import App from './App.vue';
import router from './router';
import vuetify from './plugins/vuetify';
import i18n from './plugins/i18n';
import swalPlugin from './plugins/swal';
import canDirective from './directives/can';
import { showError } from '@/utils/swal';
import api from '@/plugins/axios';

const app = createApp(App);

app.use(createPinia());
app.use(router);
app.use(vuetify);
app.use(i18n);
app.use(swalPlugin);
app.directive('can', canDirective);

// Gắn header ngôn ngữ X-Locale cho mọi request API
api.interceptors.request.use((config) => {
    const locale = i18n.global.locale?.value || i18n.global.locale || 'vi';
    config.headers = config.headers || {};
    config.headers['X-Locale'] = locale;
    return config;
});

// Axios interceptor: xử lý phản hồi 401 (unauthenticated) / 403 (forbidden)
api.interceptors.response.use(
    (response) => response,
    (error) => {
        const { status } = error.response || {};

        if (status === 401) {
            const auth = useAuthStore();
            auth.user = null;
            auth.token = null;
            auth.initialized = true;

            const isAuthCheck = error.config?.url?.includes('/auth/me');
            if (!isAuthCheck && router.currentRoute.value.name !== 'login') {
                router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath || '/' } });
            }
        }

        if (status === 403) {
            showError('Không có quyền truy cập', error.response?.data?.message || i18n.global.t('common.forbidden'));
        }

        return Promise.reject(error);
    }
);

app.mount('#app');

// Nạp cấu hình Branding công khai (Tên, Logo, Favicon, Màu sắc, Background)
const systemConfig = useSystemConfigStore();
systemConfig.fetchPublicConfigs();
router.afterEach((to) => {
    systemConfig.applyBranding(to.meta?.title || '');
});

// Khôi phục session khi ứng dụng khởi động
const auth = useAuthStore();
if (!auth.initialized) {
    auth.fetchMe().catch(() => {});
}
