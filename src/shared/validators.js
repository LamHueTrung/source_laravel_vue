export const validators = {
    required: (label = 'Trường này') => (v) =>
        (v !== null && v !== undefined && String(v).trim() !== '') || `${label} là bắt buộc.`,

    email: (v) => {
        if (!v) return true;
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(v).trim()) || 'Email không đúng định dạng.';
    },

    phone: (v) => {
        if (!v) return true;
        return /^[0-9+\-\s]{8,20}$/.test(String(v).trim()) || 'Số điện thoại không hợp lệ (8-20 ký tự số).';
    },

    decimal: (maxDecimals = 2, label = 'Giá trị') => (v) => {
        if (v === null || v === undefined || v === '') return true;
        const regex = new RegExp(`^-?\\d+(\\.\\d{1,${maxDecimals}})?$`);
        return regex.test(String(v).trim()) || `${label} phải là số (tối đa ${maxDecimals} chữ số thập phân).`;
    },

    maxLength: (max, label = 'Trường này') => (v) => {
        if (!v) return true;
        return String(v).length <= max || `${label} không vượt quá ${max} ký tự.`;
    },

    range: (min, max, label = 'Giá trị') => (v) => {
        if (v === null || v === undefined || v === '') return true;
        const num = Number(v);
        return (!Number.isNaN(num) && num >= min && num <= max) || `${label} phải nằm trong khoảng ${min} đến ${max}.`;
    },
};
