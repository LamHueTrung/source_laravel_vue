// Rule dựng sẵn cho DynamicFormSection/validateBySchema: lỗi hiện ngay dưới từng ô nhập (cùng cách với form Kiểm tra kênh, rạch).
// Quy tắc phải khớp với phía server (ValidationRules::decimal, in:..., max:...).
import { translate } from '@/utils/validate.js';

const fill = (text, params = {}) => String(text).replace(/\{(\w+)\}/g, (m, k) => (params[k] !== undefined ? params[k] : m));
const t = (key, fallback, params = {}) => translate(key, fill(fallback, params), params);

const isBlank = (v) => v === null || v === undefined || (typeof v === 'string' && v.trim() === '');

/** Bắt buộc nhập/chọn: "<label> không được để trống." */
export const requiredRule = (label, isEmpty) => ({
    required: true,
    message: () => t('messages.text_fe_field_khong_duoc_de_trong', '{field} không được để trống.', { field: label }),
    ...(typeof isEmpty === 'function' ? { value: (form) => (isEmpty(form) ? '' : 'x') } : {}),
});

/**
 * Số thập phân: tối đa `integerDigits` chữ số phần nguyên, `scale` chữ số thập phân; mặc định không âm.
 * Để trống là hợp lệ (nếu cần bắt buộc, thêm requiredRule).
 */
export const decimalRule = (label, integerDigits, scale, allowNegative = false) => ({
    custom: (value) => {
        if (isBlank(value)) return true;
        const text = String(value).trim();
        const normalized = text.includes(',')
            ? text.replace(/\./g, '').replace(',', '.')
            : text;
        if (!/^-?\d+(\.\d+)?$/.test(normalized)) {
            return t('messages.text_fe_field_phai_la_so', '{field} phải là số.', { field: label });
        }
        if (!allowNegative && normalized.startsWith('-')) {
            return t('messages.text_fe_field_khong_duoc_am', '{field} không được âm.', { field: label });
        }
        const [intPart, decPart = ''] = normalized.replace(/^-/, '').split('.');
        if (intPart.replace(/^0+(?=\d)/, '').length > integerDigits) {
            return t('messages.text_fe_field_toi_da_chu_so_phan_nguyen', '{field} chỉ được nhập tối đa {max} chữ số phần nguyên.', { field: label, max: integerDigits });
        }
        if (decPart.length > scale) {
            return t('messages.text_fe_field_toi_da_chu_so_thap_phan', '{field} chỉ được nhập tối đa {max} chữ số thập phân.', { field: label, max: scale });
        }
        return true;
    },
});

/** Số nguyên trong khoảng [min, max]. */
export const integerRule = (label, min, max) => ({
    custom: (value) => {
        if (isBlank(value)) return true;
        const text = String(value).trim();
        if (!/^-?\d+$/.test(text)) {
            return t('messages.text_fe_field_phai_la_so_nguyen', '{field} phải là số nguyên.', { field: label });
        }
        const n = Number(text);
        if (n < min || n > max) {
            return t('messages.text_fe_field_so_nguyen_tu_den', '{field} phải là số nguyên từ {min} đến {max}.', { field: label, min, max });
        }
        return true;
    },
});

/** Độ dài tối đa. */
export const maxLengthRule = (label, max) => ({
    custom: (value) => {
        if (isBlank(value)) return true;
        return String(value).length > max
            ? t('messages.text_fe_field_toi_da_ky_tu', '{field} không được vượt quá {max} ký tự.', { field: label, max })
            : true;
    },
});

/** Khớp biểu thức chính quy; thông báo lấy từ khóa i18n (hoặc mặc định). */
export const patternRule = (regex, messageKey, fallback) => ({
    custom: (value) => (isBlank(value) || regex.test(String(value).trim()) ? true : t(messageKey, fallback)),
});

/** Giá trị phải thuộc danh sách cho phép (select). */
export const oneOfRule = (label, allowed) => ({
    custom: (value) => {
        if (isBlank(value)) return true;
        return allowed.map(String).includes(String(value))
            ? true
            : t('messages.text_fe_field_gia_tri_khong_hop_le', '{field} có giá trị không hợp lệ.', { field: label });
    },
});
