import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import '@/assets/css/swal-custom.css';
import '@/assets/css/sweetalert.css';
import i18n from '@/plugins/i18n';

const SwalConfig = {
    buttonsStyling: false,
    showClass: { popup: 'swal2-noanimation' },
    hideClass: { popup: '' },
};

const takePriorityApiError = () => {
    if (typeof window === 'undefined') return null;

    const priorityError = window.__priorityApiError;
    if (!priorityError || priorityError.expiresAt <= Date.now()) {
        if (priorityError) delete window.__priorityApiError;
        return null;
    }

    priorityError.displayed = true;
    delete window.__priorityApiError;
    return priorityError;
};

const trans = (key, fallback, options = {}) => {
    if (typeof options.t === 'function') {
        const val = options.t(key);
        return val && val !== key ? val : fallback;
    }
    try {
        const val = i18n.global.t(key);
        return val && val !== key ? val : fallback;
    } catch {
        return fallback;
    }
};

const pickText = (value, key, fallback, options = {}) => {
    return value || trans(key, fallback, options);
};

export const showSuccess = (title, text = '', options = {}) => {
    const { customClass, ...swalOverrides } = options;
    return Swal.fire({
        ...SwalConfig,
        ...swalOverrides,
        html: `
            <div class="custom-swal-icon icon-success">
                <div class="icon-inner">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                </div>
            </div>
            <h3 class="custom-swal-title custom-swal-title-success">${title}</h3>
            <p class="custom-swal-text">${text}</p>
        `,
        confirmButtonText: pickText(options.confirmButtonText, 'common.confirm', 'Xác nhận', options),
        customClass: {
            confirmButton: 'swal-btn swal-success-btn',
            ...(customClass || {}),
        },
    });
};

export const sanitizeClientErrorMessage = (message, defaultMsg = '', options = {}) => {
    if (!message || typeof message !== 'string') {
        return defaultMsg || trans('common.errorGeneric', 'Đã xảy ra lỗi trong quá trình xử lý dữ liệu. Vui lòng thử lại sau.', options);
    }
    const msg = message.trim();
    if (!msg) {
        return defaultMsg || trans('common.errorGeneric', 'Đã xảy ra lỗi trong quá trình xử lý dữ liệu. Vui lòng thử lại sau.', options);
    }

    const isTechnical =
        /(SQLSTATE|QueryException|syntax error|PDOException|Column not found|Unknown column|Table .* doesn't exist|Integrity constraint violation|Fatal error|Parse error|Stack trace|Call to undefined method|Call to undefined function|\.php:\d+|\.php on line \d+)/i.test(
            msg
        );

    if (isTechnical) {
        if (/Duplicate entry/i.test(msg)) {
            return 'Dữ liệu đã tồn tại trong hệ thống. Vui lòng kiểm tra lại.';
        }
        if (/foreign key constraint|Integrity constraint violation: 1451/i.test(msg)) {
            return 'Dữ liệu đang được liên kết với các danh mục khác nên không thể thực hiện thao tác.';
        }
        if (/cannot be null|doesn't have a default value/i.test(msg)) {
            return 'Thiếu thông tin trường dữ liệu bắt buộc hoặc giá trị không hợp lệ.';
        }
        return defaultMsg || 'Đã xảy ra lỗi trong quá trình xử lý dữ liệu. Vui lòng thử lại sau.';
    }

    return msg;
};

export const formatErrorDisplay = (titleOrMsg, text = '', options = {}) => {
    let displayTitle = titleOrMsg || '';
    let displayText = text || '';

    if (!displayText) {
        const isGenericTitle =
            /^(Lỗi|Lỗi hệ thống|Thất bại|Xóa thất bại|Cập nhật thất bại|Thêm mới thất bại|Error|System Error|Failed|Delete failed)$/i.test(
                String(displayTitle).trim()
            );
        if (isGenericTitle) {
            displayText = 'Đã xảy ra lỗi trong quá trình thực hiện. Vui lòng kiểm tra lại hoặc thử lại sau.';
        } else {
            displayText = displayTitle;
            displayTitle = 'Thông báo lỗi';
        }
    } else {
        const isGenericTitle = /^(Lỗi|Lỗi hệ thống|Thất bại|Error|System Error|Failed)$/i.test(String(displayTitle).trim());
        if (isGenericTitle && (!displayText || String(displayText).trim() === '')) {
            displayText = 'Đã xảy ra lỗi trong quá trình thực hiện. Vui lòng kiểm tra lại.';
        }
    }

    displayText = sanitizeClientErrorMessage(displayText, 'Đã xảy ra lỗi trong quá trình xử lý dữ liệu.', options);

    return { displayTitle, displayText };
};

export const showError = (title, text = '', options = {}) => {
    const priorityError = takePriorityApiError();
    if (priorityError && priorityError.suppressModal) {
        return Promise.resolve({ isDismissed: true, reason: 'inline-field-error' });
    }

    const rawTitle = priorityError ? priorityError.title : title;
    const rawText = priorityError ? priorityError.message : text;

    const { displayTitle, displayText } = formatErrorDisplay(rawTitle, rawText, options);
    const { customClass, ...swalOverrides } = options;

    return Swal.fire({
        ...SwalConfig,
        ...swalOverrides,
        html: `
            <div class="custom-swal-icon icon-error">
                <div class="icon-inner">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </div>
            </div>
            <h3 class="custom-swal-title custom-swal-title-error">${displayTitle}</h3>
            <p class="custom-swal-text">${displayText}</p>
        `,
        confirmButtonText: pickText(options.confirmButtonText, 'common.back', 'Quay lại', options),
        customClass: {
            confirmButton: 'swal-btn swal-error-btn',
            ...(customClass || {}),
        },
    });
};

export const getRequestErrorMessage = (error, fallback = 'Đã xảy ra lỗi.') => {
    const response = error?.response;
    const data = response?.data;
    if (response?.status === 429 && data?.code === 'IP_RATE_LIMITED') {
        return data.message || data.content || fallback;
    }
    return data?.message || fallback;
};

export const showRequestError = (error, title, fallback, options = {}) => {
    const response = error?.response;
    const data = response?.data;
    if (response?.status === 429 && data?.code === 'IP_RATE_LIMITED') {
        const escapeText = (value) =>
            String(value).replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
        return showWarning('Yêu cầu tạm thời bị giới hạn', escapeText(data.message || data.content || fallback), options);
    }
    return showError(title, data?.message || fallback, options);
};

export const showWarning = (title, text = '', options = {}) => {
    const { customClass, ...swalOverrides } = options;
    return Swal.fire({
        ...SwalConfig,
        ...swalOverrides,
        html: `
            <div class="custom-swal-icon icon-warning">
                <div class="icon-inner">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                </div>
            </div>
            <h3 class="custom-swal-title custom-swal-title-warning">${title}</h3>
            <p class="custom-swal-text">${text}</p>
        `,
        confirmButtonText: pickText(options.confirmButtonText, 'common.close', 'Đóng', options),
        customClass: {
            confirmButton: 'swal-btn swal-warning-btn',
            ...(customClass || {}),
        },
    });
};

export const showInfo = (title, text = '', options = {}) => {
    const { customClass, ...swalOverrides } = options;
    return Swal.fire({
        ...SwalConfig,
        ...swalOverrides,
        html: `
            <div class="custom-swal-icon icon-info">
                <div class="icon-inner">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                </div>
            </div>
            <h3 class="custom-swal-title custom-swal-title-info">${title}</h3>
            <p class="custom-swal-text">${text}</p>
        `,
        confirmButtonText: pickText(options.confirmButtonText, 'common.close', 'Đóng', options),
        customClass: {
            confirmButton: 'swal-btn swal-info-btn',
            ...(customClass || {}),
        },
    });
};

export const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    },
});

export const modal = (options = {}) => {
    const type = options.icon || 'info';
    const priorityError = type === 'error' ? takePriorityApiError() : null;
    if (priorityError && priorityError.suppressModal) {
        return Promise.resolve({ isDismissed: true, reason: 'inline-field-error' });
    }

    const iconMap = {
        success: { cls: 'icon-success', svg: `<polyline points="20 6 9 17 4 12"></polyline>` },
        error: { cls: 'icon-error', svg: `<line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line>` },
        warning: {
            cls: 'icon-warning',
            svg: `<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line>`,
        },
        info: {
            cls: 'icon-info',
            svg: `<circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line>`,
        },
        question: {
            cls: 'icon-question',
            svg: `<circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 1 1 5.82 1c0 2-3 2-3 4"></path><line x1="12" y1="17" x2="12.01" y2="17"></line>`,
        },
    };

    const icon = iconMap[type] || iconMap.info;
    let title = priorityError ? priorityError.title : options.title || '';
    let text = priorityError ? priorityError.message : options.text || '';

    if (type === 'error') {
        const formatted = formatErrorDisplay(title, text, options);
        title = formatted.displayTitle;
        text = formatted.displayText;
    }

    const content = options.html !== undefined ? options.html : text;
    const isConfirmation = type === 'question' || options.showCancelButton || options.showDenyButton;
    const showCancelButton = options.showCancelButton !== undefined ? Boolean(options.showCancelButton) : type === 'question';

    const defaults = {
        ...SwalConfig,
        showCancelButton,
        buttonsStyling: false,
        allowOutsideClick: true,
        allowEscapeKey: true,
        focusConfirm: false,
        confirmButtonText: pickText(options.confirmButtonText, 'common.confirm', 'Xác nhận', options),
        cancelButtonText: pickText(options.cancelButtonText, 'common.cancel', 'Hủy', options),
        reverseButtons: true,
        customClass: {
            confirmButton: `swal-btn ${isConfirmation ? 'swal-warning-btn' : `swal-${type}-btn`}`,
            cancelButton: showCancelButton ? 'swal-btn swal-cancel-btn' : '',
        },
    };

    const customClass = options.customClass || {};
    return Swal.fire({
        ...defaults,
        ...options,
        customClass: {
            ...defaults.customClass,
            ...customClass,
            confirmButton: [defaults.customClass.confirmButton, customClass.confirmButton].filter(Boolean).join(' '),
            cancelButton: [defaults.customClass.cancelButton, customClass.cancelButton].filter(Boolean).join(' '),
        },
        html: `
            <div class="custom-swal-icon ${icon.cls}">
                <div class="icon-inner">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
                        ${icon.svg}
                    </svg>
                </div>
            </div>
            <h3 class="custom-swal-title custom-swal-title-${type}">${title}</h3>
            <div class="custom-swal-text">${content}</div>
        `,
        title: undefined,
        text: undefined,
        icon: undefined,
    });
};

export function useSwal() {
    return {
        modal,
        showSuccess,
        showError,
        showWarning,
        showInfo,
        showRequestError,
        getRequestErrorMessage,
        Toast,
    };
}
