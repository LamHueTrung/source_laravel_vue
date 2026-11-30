import { MultiPolygon } from "ol/geom";

const translate = (key, fallback) => {
    if (typeof window !== "undefined" && window.i18n && typeof window.i18n.t === "function") {
        const value = window.i18n.t(`messages.${key}`);
        return value && value !== `messages.${key}` ? value : fallback;
    }
    return fallback;
};

export async function downloadExcel(downloadUrl, params = {}) {

    return new Promise((resolve, reject) => {

        const xhr = new XMLHttpRequest();
        xhr.open("POST", downloadUrl, true);

        xhr.setRequestHeader("Content-Type", "application/json");
        xhr.setRequestHeader("X-CSRF-TOKEN", document.querySelector('meta[name="csrf-token"]').content);
        xhr.responseType = "blob";

        xhr.onload = function () {
            const contentType = xhr.getResponseHeader("Content-Type") || "";

            if (contentType.includes("application/json") || xhr.status !== 200) {
                if (xhr.response instanceof Blob) {
                    const reader = new FileReader();
                    reader.onload = function () {
                        let message = "";
                        try {
                            const data = JSON.parse(reader.result);
                            message = data.message || data.error || data.content || "";
                        } catch (e) {
                            message = typeof reader.result === "string" ? reader.result : "";
                        }
                        const err = new Error(message || translate("text_khong_co_du_lieu_de_xuat_excel", "Không có dữ liệu để xuất Excel."));
                        err.isNoData = (message && (message.includes("Không có dữ liệu") || message.includes("No data"))) || xhr.status === 400 || xhr.status === 404;
                        reject(err);
                    };
                    reader.onerror = function () {
                        reject(new Error(translate("text_loi_khi_tai_file", "Lỗi khi tải file.")));
                    };
                    reader.readAsText(xhr.response);
                    return;
                }

                reject(new Error(translate("text_loi_khi_tai_file", "Lỗi khi tải file.")));
                return;
            }

            // lấy filename từ header
            const contentDisposition = xhr.getResponseHeader("Content-Disposition") || "";
            let filename = "download.xlsx";

            if (contentDisposition.includes("filename=")) {
                filename = contentDisposition.split("filename=")[1].replace(/"/g, "");
            }

            // tạo blob để tải xuống
            const blob = new Blob([xhr.response], {
                type: xhr.getResponseHeader("Content-Type")
            });

            const url = window.URL.createObjectURL(blob);
            const a = document.createElement("a");
            a.href = url;
            a.download = filename;
            a.click();
            window.URL.revokeObjectURL(url);

            resolve(true);
        };

        xhr.onerror = function () {
            reject(translate("text_loi_mang_khi_tai_excel", "Lỗi mạng khi tải Excel."));
        };

        xhr.send(JSON.stringify(params));
    });
}

/**
 * Lấy danh sách xã/phường thuộc TP. Hồ Chí Minh (mã 79)
 * @returns array
 */
export async function getProvince79List() {
    return new Promise((resolve, reject) => {
        let params = { Detail: 0 };

        $.ajax({
            url: "/api/province-get-all",
            dataType: "json",
            type: "GET",
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            },
            data: params,
            success: function (result) {
                if (result.success) {
                    let provinceData = [];
                    // Tìm mã tỉnh 79 (TP. Hồ Chí Minh)
                    for (let i = 0; i < result.data.length; i++) {
                        if (result.data[i].ProvinceCode == '79') {
                            provinceData = result.data[i].Childrent || [];
                            break;
                        }
                    }
                    // Nếu không thấy 79, lấy phần tử đầu tiên nếu có
                    if (provinceData.length === 0 && result.data.length > 0) {
                        provinceData = result.data[0].Childrent || [];
                    }
                    resolve(provinceData);
                } else {
                    reject(new Error(translate("text_api_tra_ve_loi", "API returned an error")));
                }
            },
            error: function (xhr) {
                reject(xhr);
            }
        });
    });
}

export const getProvince66List = getProvince79List;


/**
 * Lấy danh sách tỉnh thành
 * @returns array
 */
export async function getProvinceList() {

    return new Promise((resolve, reject) => {
        let params = { Detail: 0 };

        $.ajax({
            url: "/api/province-get-all",
            dataType: "json",
            type: "GET",
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            },
            data: params,
            success: function (result) {

                if (result.success) {
                    resolve(result.data || []);
                } else {
                    reject(new Error(translate("text_api_tra_ve_loi", "API returned an error")));
                }
            },
            error: function (xhr) {
                reject(xhr);
            }
        });
    });
}

/**
 * Lấy danh sách quốc gia
 * @returns
 */
export async function getAllCountry(publicEntry = false) {
    return new Promise((resolve, reject) => {
        let params = {};

        $.ajax({
            url: publicEntry
                ? "/api/tu-nhap-msvt/countries/get-all"
                : "/api/countries-get-all",
            dataType: "json",
            type: "GET",
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            },
            data: params,
            success: function (result) {
                if (result.success) {
                    resolve(result.data || []);
                } else {
                    reject(new Error(translate("text_api_tra_ve_loi", "API returned an error")));
                }
            },
            error: function (xhr) {
                reject(xhr);
            }
        });
    });
}


/**
 * Lấy danh sách xã theo tỉnh thành
 * @returns array
 */
export async function getProvinceChildrenByCode(provinceCode) {

    return new Promise((resolve, reject) => {
        let params = { Detail: 0 };

        $.ajax({
            url: "/api/province-get-all",
            dataType: "json",
            type: "GET",
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            },
            data: params,
            success: function (result) {

                if (!result.success) {
                    reject(new Error(translate("text_api_tra_ve_loi", "API returned an error")));
                    return;
                }

                let children = [];

                function findNode(nodes) {
                    if (!nodes || !Array.isArray(nodes)) return false;
                    for (let i = 0; i < nodes.length; i++) {
                        const item = nodes[i];
                        if (String(item.ProvinceCode) === String(provinceCode)) {
                            children = item.Childrent || item.Child || [];
                            return true;
                        }
                        const sub = item.Childrent || item.Child;
                        if (sub && Array.isArray(sub) && sub.length > 0) {
                            if (findNode(sub)) return true;
                        }
                    }
                    return false;
                }

                findNode(result.data);
                resolve(children);
            },
            error: function (xhr) {
                reject(xhr);
            }
        });
    });
}

/**
 * format tọa độ
 * @param {*} value
 * @returns
 */
export function normalizeToaDo(value) {
    if (!value) return null;

    let a = null;
    let b = null;

    // --- Chuỗi "x, y" ---
    if (typeof value === 'string') {
        const parts = value.split(',').map(x => x.trim());
        if (parts.length < 2) return null;

        a = parseFloat(parts[0]);
        b = parseFloat(parts[1]);
    }

    if (Array.isArray(value) && value.length === 1 && Array.isArray(value[0])) {
        value = value[0];
    }

    // --- Mảng [x, y] ---
    if (Array.isArray(value)) {
        a = parseFloat(value[0]);
        b = parseFloat(value[1]);
    }

    if (isNaN(a) || isNaN(b)) return null;

    let lat = null;
    let lng = null;

    // --- Xác định long/lat dựa vào phạm vi ---
    if (Math.abs(a) <= 90 && Math.abs(b) <= 180) {
        // a = lat, b = long
        lat = a;
        lng = b;
    }
    else if (Math.abs(a) <= 180 && Math.abs(b) <= 90) {
        // a = long, b = lat
        lng = a;
        lat = b;
    }
    else {
        // Không hợp lệ
        return null;
    }

    // Trả về đúng chuẩn [long, lat]
    return [lng, lat];
}

/**
 * parseDateFlexible
 */
export function parseDateFlexible(str) {
    if (!str) return "";

    const parts = str.split(/[\/\-.]/);
    if (parts.length !== 3) return "";

    let [a, b, y] = parts.map(x => parseInt(x, 10));

    let day, month;

    // Nếu phần đầu > 12 → chắc chắn là ngày
    if (a > 12) {
        day = a;
        month = b;
    }
    // Nếu phần thứ hai > 12 → phần đầu là tháng
    else if (b > 12) {
        month = a;
        day = b;
    }
    // Cả hai <= 12 → mơ hồ → ưu tiên dd/mm (chuẩn Việt Nam)
    else {
        day = a;
        month = b;
    }

    const dd = String(day).padStart(2, "0");
    const mm = String(month).padStart(2, "0");
    const yyyy = String(y);

    return `${yyyy}-${mm}-${dd}`;
}

/**
/**
 * Lấy ngày hiện tại dạng yyyy-mm-dd theo múi giờ Asia/Ho_Chi_Minh
 * @returns {string} yyyy-mm-dd
 */
export function getCurrentDateHCM() {
    try {
        return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Ho_Chi_Minh' }).format(new Date());
    } catch (e) {
        const d = new Date();
        const pad = function (n) { return String(n).padStart(2, "0"); };
        return d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate());
    }
}

/**
 * formatDateDDMMYYYY
 * @param {string|Date} input
 * @returns {string} dd/mm/yyyy
 */
export function formatDateDDMMYYYY(input) {
    if (!input) return "";

    if (typeof input === 'string') {
        const s = input.trim();
        const m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (m) {
            return `${m[3]}/${m[2]}/${m[1]}`;
        }
    }

    const date = input instanceof Date ? input : new Date(input);
    if (isNaN(date.getTime())) return "";

    try {
        const formatter = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Ho_Chi_Minh',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        });
        return formatter.format(date);
    } catch (e) {
        const pad = function (n) { return String(n).padStart(2, "0"); };
        return pad(date.getDate()) + "/" + pad(date.getMonth() + 1) + "/" + date.getFullYear();
    }
}

export function formatDateTime(input, options = {}) {
    if (!input) return "";

    const { withSeconds = true } = options;

    if (typeof input === 'string') {
        const s = input.trim();
        // Nếu chuỗi ngày giờ lưu trữ dạng chuẩn "YYYY-MM-DD HH:mm:ss" (giờ địa phương), parse trực tiếp tránh bị lệch múi giờ
        const m = s.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?/);
        if (m && !s.endsWith('Z') && !/[+-]\d{2}:\d{2}$/.test(s)) {
            const yyyy = m[1];
            const mm = m[2];
            const dd = m[3];
            const hh = m[4];
            const mi = m[5];
            const ss = m[6] || "00";
            return withSeconds ? `${hh}:${mi}:${ss} ${dd}/${mm}/${yyyy}` : `${hh}:${mi} ${dd}/${mm}/${yyyy}`;
        }
    }

    const date = input instanceof Date ? input : new Date(input);
    if (isNaN(date.getTime())) return "";

    try {
        const formatter = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Ho_Chi_Minh',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: withSeconds ? '2-digit' : undefined,
            hour12: false,
        });
        const formatted = formatter.format(date);
        const parts = formatted.split(', ');
        if (parts.length === 2) {
            return `${parts[1]} ${parts[0]}`;
        }
        return formatted;
    } catch (e) {
        const pad = function (n) { return String(n).padStart(2, "0"); };
        const dd = pad(date.getDate());
        const mm = pad(date.getMonth() + 1);
        const yyyy = date.getFullYear();
        const hh = pad(date.getHours());
        const mi = pad(date.getMinutes());
        const ss = pad(date.getSeconds());
        return withSeconds ? `${hh}:${mi}:${ss} ${dd}/${mm}/${yyyy}` : `${hh}:${mi} ${dd}/${mm}/${yyyy}`;
    }
}

export function formatMonthMMYYYY(input) {
    if (!input) return "";

    const s = String(input).trim();

    let m = s.match(/^(\d{4})[\/\-](\d{1,2})/);
    if (m) {
        return `${String(m[2]).padStart(2, "0")}/${m[1]}`;
    }
    m = s.match(/^(\d{1,2})[\/\-](\d{4})$/);
    if (m) {
        return `${String(m[1]).padStart(2, "0")}/${m[2]}`;
    }

    return "";
}

/**
 * parseToLngLat
 * Chuẩn hóa tọa độ đầu vào, nhận chuỗi "lat,lng" hoặc mảng [lat,lng] / [lng,lat]
 * Luôn trả về [lng, lat]
 * @param {string|Array} entry
 * @returns {Array} [lng, lat] hoặc ['', ''] nếu không hợp lệ
 */
export function parseToLngLat(entry) {
    if (!entry) return ['', ''];

    if (Array.isArray(entry) && entry.length === 1 && Array.isArray(entry[0])) {
        entry = entry[0];
    }

    let lat = null;
    let lng = null;

    // --- Nếu là chuỗi ---
    if (typeof entry === 'string') {
        const parts = entry.split(',').map(x => parseFloat(x.trim()));
        if (parts.length >= 2) {
            const a = parts[0];
            const b = parts[1];

            // Xác định dựa vào phạm vi Lat [-90,90] / Lng [-180,180]
            if (Math.abs(a) <= 90 && Math.abs(b) <= 180) {
                lat = a;
                lng = b;
            } else {
                lat = b;
                lng = a;
            }
        }
    }

    // --- Nếu là mảng ---
    if (Array.isArray(entry) && entry.length >= 2) {
        const a = parseFloat(entry[0]);
        const b = parseFloat(entry[1]);
        if (Math.abs(a) <= 90 && Math.abs(b) <= 180) {
            lat = a;
            lng = b;
        } else {
            lat = b;
            lng = a;
        }
    }

    return [lng ?? '', lat ?? ''];
}

/**
 * parseToLatLng
 * Chuẩn hóa tọa độ đầu vào, trả về [lat, lng] để hiển thị
 * @param {string|Array} entry
 * @returns {Array} [lat, lng] hoặc ['', ''] nếu không hợp lệ
 */
export function parseToLatLng(entry) {
    const [lng, lat] = parseToLngLat(entry); // tái sử dụng parseToLngLat
    return [lat, lng];
}

/**
 * callApi
 * @param {*} url
 * @param {*} params
 * @param {*} method
 * @returns
 */
export async function callApi(url, params = {}, method = "GET") {
    try {
        let response = await $.ajax({
            url,
            type: method,
            dataType: "json",
            data: params,
            headers: {
                "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
            }
        });

        return { status: "ok", data: response };

    } catch (err) {
        if (err.status === 401) {
            return { status: "unauthorized" };
        }
        return { status: "error", error: err };
    }
}

/**
 * Xây dựng FormData từ object form theo mapping
 * @param {Object} form - Dữ liệu form gốc
 * @param {Array} mapping - Mảng cấu hình mapping
 * @param {Object} extra - Các field bổ sung (ví dụ: id, action, etc.)
 * @returns {FormData}
 */
export function buildFormData(form, mapping, extra = {}) {
    const formData = new FormData();

    // Extra fields: id, _method...
    Object.keys(extra).forEach(key => {
        formData.append(key, extra[key] ?? "");
    });

    if (!("dateNow" in extra)) {
        const n = new Date();
        const pad = (x) => String(x).padStart(2, "0");
        const dateNow = pad(n.getDate()) + pad(n.getMonth() + 1) + n.getFullYear() +
            pad(n.getHours()) + pad(n.getMinutes()) + pad(n.getSeconds());
        formData.append("dateNow", dateNow);
    }

    mapping.forEach(item => {
        const {
            key,
            path,
            type = "string",
            defaultValue = ""
        } = item;

        let value = path
            .split(".")
            .reduce((obj, k) => (obj && obj[k] !== undefined ? obj[k] : undefined), form);

        if (value === undefined || value === null) {
            value = defaultValue;
        }

        // =========================
        // FILE (PHẢI ƯU TIÊN)
        // =========================
        if (type === "file") {
            if (Array.isArray(value) && value.length) {
                value.forEach(file => {
                    if (file instanceof File) {
                        formData.append(`${key}[]`, file);
                    }
                });
            }
            else if (value instanceof File) {
                formData.append(key, value);
            }
            return;
        }

        // =========================
        // JSON
        // =========================
        if (type === "json") {
            formData.append(key, JSON.stringify(value ?? []));
            return;
        }

        // =========================
        // STRING / NUMBER
        // =========================
        formData.append(key, value ?? "");
    });

    return formData;
}

/**
 * Chọn tỉnh thành
 * @param {*} param0
 * @returns
 */
export function applyTinhThanh({
    code,
    listTinhThanh,
    listfullprovince,
    fromInit = false
}) {
    var province = null;

    for (var i = 0; i < listTinhThanh.length; i++) {
        if (listTinhThanh[i].ProvinceCode === code) {
            province = listTinhThanh[i];
            break;
        }
    }

    if (!listfullprovince[0]) listfullprovince[0] = {};
    if (!listfullprovince[1]) listfullprovince[1] = {};

    if (province) {
        listfullprovince[0].ProvinceCode = province.ProvinceCode;
        listfullprovince[0].ProvinceName = province.ProvinceName;
    } else {
        listfullprovince[0].ProvinceCode = "";
        listfullprovince[0].ProvinceName = "";
    }

    // chỉ reset xã khi user chọn
    if (fromInit !== true) {
        listfullprovince[1].ProvinceCode = "";
        listfullprovince[1].ProvinceName = "";
    }

    return listfullprovince;
}

/**
 * Chọn xã phường
 * @param {*} param0
 * @returns
 */
export function applyXaPhuong({
    code,
    listPhuongXa,
    listfullprovince
}) {
    var ward = null;

    for (var i = 0; i < listPhuongXa.length; i++) {
        if (listPhuongXa[i].ProvinceCode === code) {
            ward = listPhuongXa[i];
            break;
        }
    }

    if (!listfullprovince[1]) listfullprovince[1] = {};

    if (ward) {
        listfullprovince[1].ProvinceCode = ward.ProvinceCode;
        listfullprovince[1].ProvinceName = ward.ProvinceName;
    } else {
        listfullprovince[1].ProvinceCode = "";
        listfullprovince[1].ProvinceName = "";
    }

    return listfullprovince;
}

// Đảm bảo object tồn tại
export function ensureObject(vm, parent, key) {
    if (!parent[key]) {
        vm.$set(parent, key, {});
    }
}

// Set nhiều field 1 lúc (Vue2-safe)
export function setFields(vm, target, mapping) {
    for (var k in mapping) {
        vm.$set(target, k, mapping[k]);
    }
}

// Chuẩn hoá listfullprovince
export function normalizeProvince(list) {
    var result = Array.isArray(list) ? list : [];

    var tinhThanh = "";
    var xaPhuong = "";

    if (result.length > 0 && result[0] && result[0].ProvinceCode) {
        tinhThanh = result[0].ProvinceCode.toString();
    }

    if (result.length > 1 && result[1] && result[1].ProvinceCode) {
        xaPhuong = result[1].ProvinceCode.toString();
    }

    return {
        listfullprovince: result,
        TinhThanh: tinhThanh,
        XaPhuong: xaPhuong
    };
}

// Lấy vị trí hiện tại của trình duyệt cho các trường "vị trí thu thập".
// Trả về [vĩ độ, kinh độ] hoặc null nếu trình duyệt không hỗ trợ / người dùng
// từ chối cấp quyền - không hiện cảnh báo vì đây là thao tác tự động.
export function getCurrentPositionLatLng(options = {}) {
    return new Promise((resolve) => {
        if (typeof navigator === 'undefined' || !navigator.geolocation) {
            resolve(null);
            return;
        }

        if (typeof window !== 'undefined' && window.isSecureContext === false) {
            resolve(null);
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => resolve([position.coords.latitude, position.coords.longitude]),
            () => resolve(null),
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0, ...options }
        );
    });
}

// Kiểm tra một cặp toạ độ đã có giá trị thật sự hay chưa ([0, 0] coi như chưa có)
export function hasToaDo(value) {
    if (!Array.isArray(value) || value.length !== 2) return false;
    const lat = Number(value[0]);
    const lng = Number(value[1]);
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return false;
    return !(lat === 0 && lng === 0);
}

// Chuẩn hoá toạ độ
export function parseJsonToaDo(toado) {
    if (Array.isArray(toado)) return toado;
    if (typeof toado === "string" && toado) return JSON.parse(toado);
    return [0, 0];
}

// Chuẩn hoá polygon
export function normalizePolygon(polygonText) {
    if (Array.isArray(polygonText)) return polygonText;
    if (typeof polygonText === "string" && polygonText) return JSON.parse(polygonText);
    return [];
}

// Kiểm tra có tỉnh thành trong listfullprovince
export function hasProvince(listfullprovince, level) {
    return (
        listfullprovince &&
        listfullprovince[level] &&
        listfullprovince[level].ProvinceCode
    );
}

export const json2xml = function (o, tab) {
	var toXml = function (v, name, ind) {
		var xml = "";
		if (v instanceof Array) {
			for (var i = 0, n = v.length; i < n; i++)
				xml += ind + toXml(v[i], name, ind + "\t") + "\n";
		}
		else if (typeof (v) == "object") {
			var hasChild = false;
			xml += ind + "<" + name;
			for (var m in v) {
				if (m.charAt(0) == "@")
					xml += " " + m.substr(1) + "=\"" + v[m].toString() + "\"";
				else
					hasChild = true;
			}
			xml += hasChild ? ">" : "/>";
			if (hasChild) {
				for (var m in v) {
					if (m == "#text")
						xml += v[m];
					else if (m == "#cdata")
						xml += "<![CDATA[" + v[m] + "]]>";
					else if (m.charAt(0) != "@")
						xml += toXml(v[m], m, ind + "\t");
				}
				xml += (xml.charAt(xml.length - 1) == "\n" ? ind : "") + "</" + name + ">";
			}
		}
		else {
			xml += ind + "<" + name + ">" + v.toString() + "</" + name + ">";
		}
		return xml;
	}, xml = "";
	for (var m in o)
		xml += toXml(o[m], m, "");
	return tab ? xml.replace(/\t/g, tab) : xml.replace(/\t|\n/g, "");
}

export function toThousandFilter(num, local = false, numCheck=0, fixed=2, NaN = false) { if(NaN && (num == "" || num == null)) { return 'N/A' } const negative = num < 0; negative && (num = -num); const digits = Math.abs(Math.floor(Math.log10((+num || 0)))); const number = num >= numCheck ? (+num || 0).toFixed(0) : ((num > 10 ? (+num || 0).toFixed(1) : (num > 1 ? (+num || 0).toFixed(fixed) : (num > 0 ? (+num || 0).toFixed(Math.max(fixed, digits)) : 0)))); if (local) { return (negative ? '-' : '') + number.toString().replace(/^-?\d+/g, m => m.replace(/(?=(?!\b)(\d{3})+$)/g, ',')).replaceAll(',','p').replaceAll('.','c').replaceAll('p','.').replaceAll('c',','); } return (negative ? '-' : '') + number.toString().replace(/^-?\d+/g, m => m.replace(/(?=(?!\b)(\d{3})+$)/g, ',')); }

export function toThousandFilter_Chart(num, fixed = 2, locale = 'vi') {
    num = parseFloat(num || 0);
    const roundedNumber = num.toFixed(fixed);
    const [integerPart, decimalPart] = roundedNumber.split('.');
    if (locale === 'en') {
        return integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',') +
            (fixed > 0 ? '.' + decimalPart : '');
    }
    return integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.') +
        (fixed > 0 ? ',' + decimalPart : '');
}

export function formatPhone(value) {
    if (value === null || value === undefined || value === '') return '';

    const str = String(value).trim();
    const digits = str.replace(/\D/g, '');

    if (!digits) return value;

    if (digits.length === 10) {
        return digits.replace(/(\d{4})(\d{3})(\d{3})/, '$1 $2 $3');
    }
    if (digits.length === 11) {
        return digits.replace(/(\d{4})(\d{3})(\d{4})/, '$1 $2 $3');
    }
    if (digits.length <= 4) return digits;
    if (digits.length <= 7) return digits.replace(/^(\d{4})(\d+)$/, '$1 $2');

    return digits.replace(/^(\d{4})(\d{3})(\d+)$/, '$1 $2 $3');
}

export function formatThousands(value) {
    if (value === null || value === undefined || value === '') return '';

    const normalizedValue = value.toString().replace(/\./g, '').replace(',', '.');
    const number = Number(normalizedValue);

    if (Number.isNaN(number)) return value;

    return new Intl.NumberFormat('vi-VN').format(number);
}

/**
 * Format số với dấu phẩy (,) phân cách phần nghìn và dấu chấm (.) phân cách phần thập phân
 * @param {number|string} value Giá trị số cần format
 * @param {number|null} maxDecimals Số chữ số thập phân tối đa (tuỳ chọn)
 * @returns {string}
 */
export function formatNumber(value, maxDecimals = null) {
    if (value === null || value === undefined || value === '') return '';

    let strVal = String(value).trim();
    if (strVal === '') return '';

    if (strVal.includes('.') && strVal.includes(',')) {
        if (strVal.indexOf('.') < strVal.indexOf(',')) {
            strVal = strVal.replace(/\./g, '').replace(',', '.');
        } else {
            strVal = strVal.replace(/,/g, '');
        }
    } else if (strVal.includes(',')) {
        const parts = strVal.split(',');
        if (parts.length === 2 && parts[1].length !== 3) {
            strVal = strVal.replace(',', '.');
        } else {
            strVal = strVal.replace(/,/g, '');
        }
    }

    const num = Number(strVal);
    if (Number.isNaN(num)) return value;

    if (maxDecimals !== null && typeof maxDecimals === 'number') {
        const factor = Math.pow(10, maxDecimals);
        const rounded = Math.round(num * factor) / factor;
        const parts = rounded.toString().split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return parts.join('.');
    }

    const parts = strVal.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return parts.length > 1 ? `${parts[0]}.${parts[1]}` : parts[0];
}

export function formatCurrency(value, options = {}) {
    if (value === null || value === undefined || value === '') return '';

    const {
        unit = 'VND',
        showUnit = true,
        minimumFractionDigits = 0,
        maximumFractionDigits = 0,
    } = options;

    const normalizedValue = value.toString().replace(/\./g, '').replace(',', '.');
    const number = Number(normalizedValue);

    if (Number.isNaN(number)) return value;

    const formatted = new Intl.NumberFormat('vi-VN', {
        minimumFractionDigits,
        maximumFractionDigits,
    }).format(number);

    return showUnit && unit ? `${formatted} ${unit}` : formatted;
}

export const getGeometry = function (coordinates, transform = false, multiPolygon = true) {

	return new Promise(async (resolve) => {
		let geometry
		try {
			geometry = new MultiPolygon(coordinates)
			transform && (geometry = geometry.transform('EPSG:4326', 'EPSG:3857'))
		} catch (e) { }
		if (!geometry || [Infinity, 0].includes(geometry.getExtent()[0])) {
			if (multiPolygon) {
				resolve(getGeometry(coordinates.length == 1 ? [coordinates] : [[coordinates]], transform, false))
			}
		}
		resolve(geometry)
	});
}

const CommonFunction = {
    toThousandFilter,
    toThousandFilter_Chart,
    formatPhone,
    formatThousands,
    formatNumber,
    formatCurrency,
    formatDateTime,
    formatDateDDMMYYYY,
    getCurrentDateHCM,
    scrollToClass(className) {
        if ($('.' + className).length) {
            $('html, body').animate({
                scrollTop: $("." + className)[0].scrollIntoView({ behavior: 'smooth', block: "end", inline: "nearest" }),
            }, 1000);
        }
    },
    scrollToElement(element, position = 'end') {
        if ($(element).length) {
            $('html, body').animate({
                scrollTop: $(element)[0].scrollIntoView({ behavior: 'smooth', top: -1000, block: position, inline: "nearest" }),
            }, 1000);
        }
    },
    elementReady(selector) {
        return new Promise((resolve, reject) => {
            const element = document.querySelector(selector);
            if (element) {
                resolve(element);
            } else {
                const observer = new MutationObserver(mutations => {
                    const element = document.querySelector(selector);
                    if (element) {
                        observer.disconnect();
                        resolve(element);
                    }
                });
                observer.observe(document.documentElement, { childList: true, subtree: true });
            }
        });
    },
    removeHtmlTags(html) {
        return html.replace(/<[^>]*>/g, '')
    },
    iconSquareLegend(color) {
        return '<div style="margin-right:10px; margin-left:3px; width: 12px; height: 12px; background-color: ' + color + '; display: flex; align-items: center;"></div>';
    },

    iconLineLegend(color) {
        return '<div style="margin-right:10px; margin-left:5px; width: 10px; height: 10px; background-color: ' + color + '; display: flex; align-items: center; border-radius: 20px;"></div><div style="left:10px; width: 20px; height: 2px; background-color: ' + color + ';display: flex;align-items: center; border-radius: 20px;position:absolute"></div>';
    },
    checkStringUrl(text) {
        const urlPattern = new RegExp('^(https?:\\/\\/)?' + // protocol
          '((([a-zA-Z\\d]([a-zA-Z\\d-]*[a-zA-Z\\d])*)\\.)+[a-zA-Z]{2,}|' + // domain name
          '((\\d{1,3}\\.){3}\\d{1,3}))' + // OR ip (v4) address
          '(\\:\\d+)?(\\/[-a-zA-Z\\d%_.~+]*)*' + // port and path
          '(\\?[;&a-zA-Z\\d%_.~+=-]*)?' + // query string
          '(\\#[-a-zA-Z\\d_]*)?$', 'i'); // fragment locator
        return urlPattern.test(text);
    }
}

export default CommonFunction;
