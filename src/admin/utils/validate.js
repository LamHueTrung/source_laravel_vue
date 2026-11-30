// src/utils/validate.js

/**
 * Hàm dịch đa ngôn ngữ thông qua VueI18n (window.i18n hoặc vm.$t)
 * Nếu chưa tìm thấy key hoặc i18n chưa được khởi tạo, tự động trả về defaultText.
 * @param {String} key - Translation key trong file i18n (ví dụ: 'messages.invalid_email_format')
 * @param {String} defaultText - Nội dung mặc định (Tiếng Việt)
 * @param {Object} params - Tham số truyền vào chuỗi dịch
 */
export const translate = (key, defaultText, params = {}) => {
    if (!key) return defaultText;
    try {
        if (typeof window !== 'undefined' && window.i18n && typeof window.i18n.t === 'function') {
            if (typeof window.i18n.te === 'function' && window.i18n.te(key)) {
                return window.i18n.t(key, params);
            }
            const res = window.i18n.t(key, params);
            if (res && res !== key) {
                return res;
            }
        }
    } catch (e) {
        // Ignored fallback
    }
    return defaultText;
};

/**
 * Danh sách các rule mẫu (Preset Rules) dùng chung toàn bộ hệ thống.
 * Có thể tùy chỉnh regex và thông báo lỗi tại đây để áp dụng cho tất cả các màn hình.
 */
export const PRESET_RULES = {
    // Bắt buộc nhập
    required: (field) => {
        const label = field && field.label ? field.label : '';
        const defaultMsg = label ? `${label} là bắt buộc` : 'Trường này là bắt buộc';
        return {
            required: true,
            i18nKey: label ? 'messages.text_field_required' : 'messages.text_validate_required',
            message: () => label
                ? translate('messages.text_field_required', `${label} là bắt buộc`, { field: label })
                : translate('messages.text_validate_required', 'Trường này là bắt buộc')
        };
    },

    // Email & Số điện thoại
    email: {
        regex: /^(?=.{1,254}$)(?=.{1,64}@)[A-Za-z0-9!#$%&'*+/=?^_`{|}~-]+(?:\.[A-Za-z0-9!#$%&'*+/=?^_`{|}~-]+)*@(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+[A-Za-z]{2,63}$/,
        i18nKey: 'messages.invalid_email_format',
        message: () => translate('messages.invalid_email_format', 'Email không đúng định dạng (Ví dụ: example@gmail.com)')
    },
    phone: {
        validate: value => {
            const normalizedPhone = String(value || '')
            .trim()
            .replace(/[\s().-]/g, '');

            return /^(?:0|\+?84)(?:[35789]\d{8}|2\d{9})$/.test(normalizedPhone);
        },

        i18nKey: 'messages.text_so_dien_thoai_khong_hop_le',

        message: () => translate(
            'messages.text_so_dien_thoai_khong_hop_le',
            'Số điện thoại không hợp lệ'
        )
    },
    'email|phone': {
        regex: /^([^\s@]+@[^\s@]+\.[^\s@]+|(?:0[0-9]{9}|\+84[0-9]{9}))$/,
        i18nKey: 'messages.text_email_hoac_phone_invalid',
        message: () => translate('messages.text_email_hoac_phone_invalid', 'Email hoặc số điện thoại không đúng định dạng')
    },
    'phone|email': {
        regex: /^([^\s@]+@[^\s@]+\.[^\s@]+|(?:0[0-9]{9}|\+84[0-9]{9}))$/,
        i18nKey: 'messages.text_email_hoac_phone_invalid',
        message: () => translate('messages.text_email_hoac_phone_invalid', 'Số điện thoại hoặc email không đúng định dạng')
    },

    // Giấy tờ định danh & Thuế
    cccd: {
        regex: /^[0-9]{12}$/,
        i18nKey: 'messages.text_so_can_cuoc_cong_dan_phai_gom_dung_12_chu_so',
        message: () => translate('messages.text_so_can_cuoc_cong_dan_phai_gom_dung_12_chu_so', 'Số CCCD phải gồm đúng 12 chữ số')
    },
    cmnd: {
        regex: /^[0-9]{9}([0-9]{3})?$/,
        i18nKey: 'messages.text_cmnd_cccd_invalid',
        message: () => translate('messages.text_cmnd_cccd_invalid', 'Số CMND/CCCD không hợp lệ (gồm 9 hoặc 12 chữ số)')
    },
    tax_code: {
        regex: /^[0-9]{10}(-[0-9]{3})?$/,
        i18nKey: 'messages.text_tax_code_invalid',
        message: () => translate('messages.text_tax_code_invalid', 'Mã số thuế không đúng định dạng (VD: 0123456789 hoặc 0123456789-001)')
    },

    // Đường dẫn & Fax
    url: {
        regex: /^(https?:\/\/)?([\da-z.-]+)\.([a-z.]{2,6})([/\w .-]*)*\/?$/,
        i18nKey: 'messages.text_url_invalid',
        message: () => translate('messages.text_url_invalid', 'Đường dẫn URL/Website không đúng định dạng')
    },
    fax: {
        regex: /^(?:0[0-9]{8,10}|\+84[0-9]{8,10})$/,
        i18nKey: 'messages.text_fax_invalid',
        message: () => translate('messages.text_fax_invalid', 'Số Fax không đúng định dạng')
    },

    // Định dạng Số (Số nguyên & Số thập phân / Float)
    number: {
        regex: /^-?\d+([.,]\d+)?$/,
        i18nKey: 'messages.text_number_invalid',
        message: () => translate('messages.text_number_invalid', 'Giá trị phải là số')
    },
    integer: {
        regex: /^-?\d+$/,
        i18nKey: 'messages.text_integer_invalid',
        message: () => translate('messages.text_integer_invalid', 'Giá trị phải là số nguyên')
    },
    float: {
        regex: /^-?\d+([.,]\d+)?$/,
        i18nKey: 'messages.text_float_invalid',
        message: () => translate('messages.text_float_invalid', 'Giá trị phải là số thập phân')
    },
    decimal: {
        regex: /^-?\d+([.,]\d+)?$/,
        i18nKey: 'messages.text_decimal_invalid',
        message: () => translate('messages.text_decimal_invalid', 'Giá trị phải là số thập phân')
    },
    positive_number: {
        regex: /^\d+([.,]\d+)?$/,
        i18nKey: 'messages.text_positive_number_invalid',
        message: () => translate('messages.text_positive_number_invalid', 'Giá trị phải là số dương (≥ 0)')
    },
    positive_float: {
        regex: /^\d+([.,]\d+)?$/,
        i18nKey: 'messages.text_positive_float_invalid',
        message: () => translate('messages.text_positive_float_invalid', 'Giá trị phải là số thập phân dương (≥ 0)')
    },
    positive_integer: {
        regex: /^[1-9]\d*$/,
        i18nKey: 'messages.text_positive_integer_invalid',
        message: () => translate('messages.text_positive_integer_invalid', 'Giá trị phải là số nguyên dương lớn hơn 0')
    },

    // Thời gian
    year: {
        regex: /^(19|20)\d{2}$/,
        i18nKey: 'messages.text_year_invalid',
        message: () => translate('messages.text_year_invalid', 'Năm không hợp lệ (Ví dụ: 2024)')
    },
    date_vn: {
        regex: /^(0[1-9]|[12][0-9]|3[01])\/(0[1-9]|1[0-2])\/\d{4}$/,
        i18nKey: 'messages.text_date_vn_invalid',
        message: () => translate('messages.text_date_vn_invalid', 'Ngày tháng phải đúng định dạng DD/MM/YYYY')
    },
    date_iso: {
        regex: /^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$/,
        i18nKey: 'messages.text_date_iso_invalid',
        message: () => translate('messages.text_date_iso_invalid', 'Ngày tháng phải đúng định dạng YYYY-MM-DD')
    },

    // Mã định danh / Ký tự
    code: {
        regex: /^[a-zA-Z0-9_-]+$/,
        i18nKey: 'messages.text_code_invalid',
        message: () => translate('messages.text_code_invalid', 'Mã chỉ bao gồm chữ cái, chữ số, dấu gạch ngang (-) hoặc gạch dưới (_)')
    },
    coordinates: {
        regex: /^-?\d+(\.\d+)?\s*,\s*-?\d+(\.\d+)?$/,
        i18nKey: 'messages.text_coordinates_invalid',
        message: () => translate('messages.text_coordinates_invalid', 'Tọa độ không hợp lệ (Ví dụ: 12.666, 108.038)')
    },

    // Mật khẩu
    password: {
        regex: /^.{8,}$/,
        i18nKey: 'messages.text_password_min',
        message: () => translate('messages.text_password_min', 'Mật khẩu phải chứa ít nhất 8 ký tự')
    },
    strong_password: {
        strongPassword: true,
        i18nKey: 'messages.text_strong_password_invalid',
        message: () => translate('messages.text_strong_password_invalid', 'Mật khẩu phải từ 8 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt')
    }
};

/**
 * Hàm đăng ký hoặc override một rule mẫu mới
 * @param {String} name - Tên rule (ví dụ: 'fax', 'zipcode', 'custom_rule')
 * @param {Object|Function} ruleConfig - Cấu hình rule ({ regex, message, required, ... } hoặc function(field))
 */
export const registerPresetRule = (name, ruleConfig) => {
    if (name) {
        PRESET_RULES[name] = ruleConfig;
    }
};

/**
 * Chuyển đổi định dạng rules (Chuỗi "required|email|phone|min:5|max:100", Mảng, Object) thành danh sách Rule Object tiêu chuẩn
 * @param {String|Array|Object} rulesInput
 * @param {Object} field
 * @returns {Array} Danh sách rule objects đã chuẩn hóa
 */
export const parseRules = (rulesInput, field = {}) => {
    if (!rulesInput) return [];

    let rawList = [];

    if (typeof rulesInput === 'string') {
        const trimmed = rulesInput.trim();
        if (PRESET_RULES[trimmed]) {
            rawList = [trimmed];
        } else {
            rawList = trimmed.split('|').map(s => s.trim()).filter(Boolean);
        }
    } else if (Array.isArray(rulesInput)) {
        rawList = rulesInput;
    } else if (typeof rulesInput === 'object') {
        rawList = [rulesInput];
    }

    const parsed = [];

    rawList.forEach(item => {
        if (typeof item === 'string') {
            const [ruleName, ...argsParts] = item.split(':');
            const paramStr = argsParts.join(':');
            const params = paramStr ? paramStr.split(',').map(s => s.trim()) : [];

            const preset = PRESET_RULES[ruleName] || PRESET_RULES[item];

            if (typeof preset === 'function') {
                parsed.push({ ...preset(field, ...params) });
            } else if (preset && typeof preset === 'object') {
                parsed.push({ ...preset });
            } else if (ruleName === 'min' && params.length > 0) {
                const val = Number(params[0]);
                const isNumericField = Boolean(field && ['number', 'integer', 'float', 'decimal', 'money', 'currency', 'digit'].includes(field.type));
                parsed.push({
                    min: val,
                    message: () => isNumericField
                        ? translate('messages.text_min_value', `Giá trị tối thiểu là ${val}`, { min: val })
                        : translate('messages.text_min_length', `Độ dài tối thiểu là ${val} ký tự`, { min: val })
                });
            } else if (ruleName === 'max' && params.length > 0) {
                const val = Number(params[0]);
                const isNumericField = Boolean(field && ['number', 'integer', 'float', 'decimal', 'money', 'currency', 'digit'].includes(field.type));
                parsed.push({
                    max: val,
                    message: () => isNumericField
                        ? translate('messages.text_max_value', `Giá trị tối đa là ${val}`, { max: val })
                        : translate('messages.text_max_length', `Độ dài tối đa là ${val} ký tự`, { max: val })
                });
            } else if (ruleName === 'min_len' && params.length > 0) {
                const val = Number(params[0]);
                parsed.push({ min_len: val, message: () => translate('messages.text_min_length', `Độ dài tối thiểu là ${val} ký tự`, { min: val }) });
            } else if (ruleName === 'max_len' && params.length > 0) {
                const val = Number(params[0]);
                parsed.push({ max_len: val, message: () => translate('messages.text_max_length', `Độ dài tối đa là ${val} ký tự`, { max: val }) });
            } else if (ruleName === 'min_val' && params.length > 0) {
                const val = Number(params[0]);
                parsed.push({ min_val: val, message: () => translate('messages.text_min_value', `Giá trị tối thiểu là ${val}`, { min: val }) });
            } else if (ruleName === 'max_val' && params.length > 0) {
                const val = Number(params[0]);
                parsed.push({ max_val: val, message: () => translate('messages.text_max_value', `Giá trị tối đa là ${val}`, { max: val }) });
            } else if (ruleName === 'between' && params.length >= 2) {
                const minVal = Number(params[0]);
                const maxVal = Number(params[1]);
                parsed.push({ min: minVal, max: maxVal, message: () => translate('messages.text_between_limit', `Giá trị nằm trong khoảng từ ${minVal} đến ${maxVal}`, { min: minVal, max: maxVal }) });
            } else if (ruleName === 'digits' && params.length > 0) {
                const count = Number(params[0]);
                parsed.push({ regex: new RegExp(`^\\d{${count}}$`), message: () => translate('messages.text_digits_exact', `Phải bao gồm đúng ${count} chữ số`, { count }) });
            } else if (item.includes('|') && !PRESET_RULES[item]) {
                const subTokens = item.split('|').map(s => s.trim());
                const regexes = [];
                subTokens.forEach(token => {
                    const p = PRESET_RULES[token];
                    const res = typeof p === 'function' ? p(field) : p;
                    if (res && res.regex) {
                        regexes.push(res.regex.source);
                    }
                });
                if (regexes.length > 0) {
                    parsed.push({
                        regex: new RegExp(`^(${regexes.join('|')})$`),
                        message: () => translate('messages.text_or_format_invalid', `${subTokens.join(' hoặc ')} không hợp lệ`, { fields: subTokens.join(' hoặc ') })
                    });
                }
            }
        } else if (item && typeof item === 'object') {
            parsed.push(item);
        }
    });

    return parsed;
};

/**
 * Thực thi kiểm tra 1 rule đơn lẻ với 1 giá trị
 * @param {Object} rule
 * @param {*} value
 * @param {Object} form
 * @param {Object} field
 * @returns {String|null} Trả về message lỗi hoặc null nếu hợp lệ
 */
export const validateRule = (rule, value, form = {}, field = {}) => {
    let checkValue = value;
    if (typeof checkValue === "string") {
        checkValue = checkValue.trim();
    }

    const isEmpty =
        checkValue === "" ||
        checkValue === null ||
        checkValue === undefined ||
        checkValue === false ||
        (Array.isArray(checkValue) && checkValue.length === 0);

    const getMsg = (defaultMsg) => {
        if (typeof rule.message === 'function') {
            return rule.message(field, form) || defaultMsg;
        }
        if (rule.i18nKey) {
            return translate(rule.i18nKey, rule.message || defaultMsg);
        }
        return rule.message || defaultMsg;
    };

    // Kiểm tra required
    if (rule.required && isEmpty) {
        const label = field && field.label ? field.label : '';
        const defaultReq = label ? `${label} là bắt buộc` : 'Trường này là bắt buộc';
        const translatedReq = label
            ? translate('messages.text_field_required', defaultReq, { field: label })
            : translate('messages.text_validate_required', defaultReq);
        return getMsg(translatedReq);
    }

    // Nếu rỗng và không required thì bỏ qua kiểm tra định dạng
    if (isEmpty) {
        return null;
    }

    // Kiểm tra custom function hoặc validate function
    if (typeof rule.custom === 'function') {
        const customRes = rule.custom(checkValue, form, field);
        if (customRes === false) {
            return getMsg(translate('messages.text_invalid_data', 'Dữ liệu không hợp lệ'));
        }
        if (typeof customRes === 'string' && customRes !== '') {
            return customRes;
        }
    } else if (typeof rule.validate === 'function') {
        const validateRes = rule.validate(checkValue, form, field);
        if (validateRes === false) {
            return getMsg(translate('messages.text_invalid_data', 'Dữ liệu không hợp lệ'));
        }
        if (typeof validateRes === 'string' && validateRes !== '') {
            return validateRes;
        }
    }

    // Min length cụ thể
    if (rule.min_len !== undefined) {
        const len = typeof checkValue === 'string' || Array.isArray(checkValue) ? checkValue.length : String(checkValue).length;
        if (len < rule.min_len) {
            return getMsg(translate('messages.text_min_length', `Độ dài tối thiểu là ${rule.min_len} ký tự`, { min: rule.min_len }));
        }
    }

    // Max length cụ thể
    if (rule.max_len !== undefined) {
        const len = typeof checkValue === 'string' || Array.isArray(checkValue) ? checkValue.length : String(checkValue).length;
        if (len > rule.max_len) {
            return getMsg(translate('messages.text_max_length', `Độ dài tối đa là ${rule.max_len} ký tự`, { max: rule.max_len }));
        }
    }

    const parseNumberValue = (val) => {
        if (typeof val === 'number') return val;
        if (val === null || val === undefined) return NaN;
        const s = String(val).trim();
        if (s === '') return NaN;
        if (s.includes(',')) {
            return Number(s.replace(/\./g, '').replace(',', '.'));
        }
        return Number(s);
    };

    const isNumeric =
        Boolean(rule.isNumber || rule.numeric || rule.type === 'number') ||
        Boolean(field && (field.isNumber || ['number', 'integer', 'float', 'decimal', 'money', 'currency', 'digit'].includes(field.type))) ||
        (typeof checkValue === 'number' && !isNaN(checkValue));

    // Min giá trị số cụ thể
    if (rule.min_val !== undefined) {
        const num = parseNumberValue(checkValue);
        if (isNaN(num) || num < rule.min_val) {
            return getMsg(translate('messages.text_min_value', `Giá trị tối thiểu là ${rule.min_val}`, { min: rule.min_val }));
        }
    }

    // Max giá trị số cụ thể
    if (rule.max_val !== undefined) {
        const num = parseNumberValue(checkValue);
        if (isNaN(num) || num > rule.max_val) {
            return getMsg(translate('messages.text_max_value', `Giá trị tối đa là ${rule.max_val}`, { max: rule.max_val }));
        }
    }

    // Min chung (cho số hoặc độ dài chuỗi)
    if (rule.min !== undefined) {
        if (isNumeric) {
            const num = parseNumberValue(checkValue);
            if (!isNaN(num) && num < rule.min) {
                return getMsg(translate('messages.text_min_value', `Giá trị tối thiểu là ${rule.min}`, { min: rule.min }));
            }
        } else {
            const len = typeof checkValue === 'string' || Array.isArray(checkValue) ? checkValue.length : String(checkValue).length;
            if (len < rule.min) {
                return getMsg(translate('messages.text_min_length', `Độ dài tối thiểu là ${rule.min} ký tự`, { min: rule.min }));
            }
        }
    }

    // Max chung (cho số hoặc độ dài chuỗi)
    if (rule.max !== undefined) {
        if (isNumeric) {
            const num = parseNumberValue(checkValue);
            if (!isNaN(num) && num > rule.max) {
                return getMsg(translate('messages.text_max_value', `Giá trị tối đa là ${rule.max}`, { max: rule.max }));
            }
        } else {
            const len = typeof checkValue === 'string' || Array.isArray(checkValue) ? checkValue.length : String(checkValue).length;
            if (len > rule.max) {
                return getMsg(translate('messages.text_max_length', `Độ dài tối đa là ${rule.max} ký tự`, { max: rule.max }));
            }
        }
    }

    // Regex check
    const regex = rule.pattern || rule.regex;
    if (regex && !regex.test(checkValue)) {
        return getMsg(translate('messages.text_invalid_format', 'Định dạng không hợp lệ'));
    }

    // Strong password check
    if (rule.strongPassword) {
        const strongRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,}$/;
        if (!strongRegex.test(checkValue)) {
            return getMsg(translate('messages.text_strong_password_invalid', 'Mật khẩu phải từ 8 ký tự, bao gồm chữ hoa, chữ thường, số và ký tự đặc biệt'));
        }
    }

    return null;
};

/**
 * Hàm validate chung cho 1 field
 * @param {Vue} vm - this của component
 * @param {String} fieldName - tên field cần validate
 */
export const validateField = (vm, fieldName) => {
    const ruleInput = vm.rules ? vm.rules[fieldName] : null;
    if (!ruleInput) return;

    // Xóa lỗi cũ trước
    vm.$delete(vm.errors, fieldName);

    const field = { model: fieldName, errorKey: fieldName };
    const rules = parseRules(ruleInput, field);

    let value;
    if (typeof ruleInput.value === 'function') {
        value = ruleInput.value.call(vm);
    } else {
        value = getDeepValue(vm.form, fieldName);
    }

    for (const rule of rules) {
        const errorMsg = validateRule(rule, value, vm.form, field);
        if (errorMsg) {
            vm.$set(vm.errors, fieldName, errorMsg);
            break;
        }
    }
};

/**
 * Validate toàn bộ form
 * @param {Vue} vm - this của component
 * @returns {Boolean} - true nếu hợp lệ
 */
export const validateForm = (vm) => {
    if (!vm || !vm.rules) return true;
    Object.keys(vm.rules).forEach(field => {
        validateField(vm, field);
    });

    const hasError = Object.keys(vm.errors || {}).length > 0;
    if (hasError) {
        console.warn("Các trường không hợp lệ:", Object.keys(vm.errors));
    }
    return !hasError;
};

/**
 * Xóa lỗi ngay khi người dùng bắt đầu nhập (UX mượt)
 * @param {Vue} vm
 * @param {String} field
 */
export const clearError = (vm, field) => {
    if (vm && vm.errors) {
        vm.$delete(vm.errors, field);
    }
};

/**
 * Lấy giá trị sâu trong object theo path dạng chuỗi
 * @param {Object} obj - Đối tượng cần lấy giá trị
 * @param {String} path - Đường dẫn đến giá trị (ví dụ: "ThongTinToChucCaNhan.TenCoSoDongGoi")
 */
export const getDeepValue = (obj, path) => {
    if (!obj || !path) return undefined;

    path = path.replace(/\[(\d+)\]/g, ".$1");
    const keys = path.split(".");
    let current = obj;

    for (let i = 0; i < keys.length; i++) {
        if (current[keys[i]] === undefined) return undefined;
        current = current[keys[i]];
    }
    return current;
};

/**
 * Validate form theo schema
 * @param {Object} param0
 * @param {Array|Object} param0.schema - Schema định nghĩa form và rules (hỗ trợ Array sections, Array fields hoặc Object chứa arrays)
 * @param {Object} param0.form - Dữ liệu form để validate
 * @param {Function} param0.vueSet - this.$set (Vue2 – optional)
 * @returns {Object} { isValid: Boolean, errors: Object }
 */
export const validateBySchema = ({
    schema = [],
    form = {},
    vueSet // this.$set (Vue2 – optional)
}) => {
    let errors = {};
    if (!schema) return { isValid: true, errors, firstError: null };

    // Chuẩn hóa schema thành mảng các fields phẳng
    let fieldList = [];

    if (Array.isArray(schema)) {
        schema.forEach(item => {
            if (!item) return;
            if (Array.isArray(item.fields)) {
                fieldList.push(...item.fields);
            } else if (item.model || item.errorKey || item.rules) {
                fieldList.push(item);
            }
        });
    } else if (typeof schema === 'object') {
        Object.values(schema).forEach(val => {
            if (Array.isArray(val)) {
                fieldList.push(...val);
            } else if (val && Array.isArray(val.fields)) {
                fieldList.push(...val.fields);
            } else if (val && (val.model || val.errorKey || val.rules)) {
                fieldList.push(val);
            }
        });
    }

    let firstError = null;

    fieldList.forEach(field => {
        if (!field || !field.rules || !field.errorKey) return;

        const rules = parseRules(field.rules, field);
        const value = typeof field.value === "function"
            ? field.value()
            : getDeepValue(form, field.model);

        for (const rule of rules) {
            let ruleValue = value;
            if (typeof rule.value === "function") {
                ruleValue = rule.value(form);
            }

            const errorMsg = validateRule(rule, ruleValue, form, field);
            if (errorMsg) {
                vueSet
                    ? vueSet(errors, field.errorKey, errorMsg)
                    : (errors[field.errorKey] = errorMsg);
                if (!firstError) {
                    firstError = errorMsg;
                }
                break;
            }
        }
    });

    return {
        isValid: Object.keys(errors).length === 0,
        errors,
        firstError
    };
};

/**
 * Lấy câu thông báo lỗi đầu tiên từ đối tượng errors
 * @param {Object} errors
 * @param {String} fallback
 * @returns {String}
 */
export const getFirstErrorMessage = (errors, fallback = '') => {
    if (!errors || typeof errors !== 'object') return fallback;
    const values = Object.values(errors);
    for (const val of values) {
        if (typeof val === 'string' && val.trim() !== '') {
            return val;
        }
        if (Array.isArray(val) && val.length > 0 && typeof val[0] === 'string' && val[0].trim() !== '') {
            return val[0];
        }
    }
    return fallback;
};

/**
 * Rules validate một giá trị cụ thể
 * @param {*} value
 * @param {*} rulesInput
 * @param {*} form
 * @param {*} field
 * @returns {String|null}
 */
export const validateValueByRules = (value, rulesInput, form = {}, field = {}) => {
    const rules = parseRules(rulesInput, field);
    if (!rules || !rules.length) return null;

    for (const rule of rules) {
        let ruleValue = value;

        if (typeof rule.value === "function") {
            ruleValue = rule.value(form);
        }

        const errorMsg = validateRule(rule, ruleValue, form, field);
        if (errorMsg) {
            return errorMsg;
        }
    }

    return null;
};
