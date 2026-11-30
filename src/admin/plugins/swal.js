import {
    modal,
    showError,
    showWarning,
    showSuccess,
    showInfo,
    showRequestError,
    Toast,
} from '@/utils/swal';

export default {
    install(app) {
        app.config.globalProperties.$modal = modal;
        app.config.globalProperties.$showError = showError;
        app.config.globalProperties.$showWarning = showWarning;
        app.config.globalProperties.$showSuccess = showSuccess;
        app.config.globalProperties.$showInfo = showInfo;
        app.config.globalProperties.$showRequestError = showRequestError;
        app.config.globalProperties.$toast = Toast;
    },
};
