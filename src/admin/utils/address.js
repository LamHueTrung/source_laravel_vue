// Ghép địa chỉ đầy đủ "địa chỉ, phường/xã, tỉnh/thành" — dùng chung desktop + web mobile.
// Server trả thô 2 trường độc lập: address (chuỗi) và listfullprovince ([{ Level, ProvinceCode, ProvinceName }]).

export const HCM_PROVINCE_CODE = '79';

// listfullprovince có thể là mảng hoặc chuỗi JSON
export function decodeProvinceList(value) {
  if (Array.isArray(value)) return value;

  if (typeof value === 'string' && value.trim() !== '') {
    try {
      const decoded = JSON.parse(value);
      return Array.isArray(decoded) ? decoded : [];
    } catch (e) {
      return [];
    }
  }

  return [];
}

const UNIT_PREFIX_RE = /^(phuong|xa|thi tran|thanh pho|tp\.?|tinh|p\.|x\.|city\.?|ward|commune)\s*/;
function fold(s) {
  return String(s || '')
    .normalize('NFD').replace(/[̀-ͯ]/g, '')
    .replace(/đ/g, 'd').replace(/Đ/g, 'D')
    .toLowerCase()
    .replace(UNIT_PREFIX_RE, '')
    .replace(/\s+/g, ' ')
    .trim();
}

/**
 * @param {string} address            địa chỉ gốc
 * @param {Array|string} listfullprovince
 * @param {object} [options]
 * @param {(code: string) => string} [options.nameOf]  tên đơn vị theo mã, đúng ngôn ngữ đang dùng
 *        (dữ liệu listfullprovince lưu lẫn tên Việt/Anh); không có thì dùng ProvinceName lưu sẵn
 * @param {string|null} [options.defaultProvinceCode]  tỉnh/thành điền thêm khi bản ghi chưa có (mặc định không điền, giống trang danh mục)
 * @returns {string}
 */
export function formatFullAddress(address, listfullprovince, options = {}) {
  const { nameOf = null, defaultProvinceCode = null } = options;

  const street = String(address || '').replace(/\s+/g, ' ').replace(/^[\s,]+|[\s,]+$/g, '');

  const levels = decodeProvinceList(listfullprovince).filter((l) => l && typeof l === 'object');
  if (defaultProvinceCode && !levels.some((l) => Number(l.Level) === 1)) {
    levels.push({ Level: 1, ProvinceCode: defaultProvinceCode });
  }
  // Cấp nhỏ trước: phường/xã rồi tới tỉnh/thành
  levels.sort((a, b) => Number(b.Level || 0) - Number(a.Level || 0));

  const parts = street ? [street] : [];
  const foldedStreet = fold(street);
  levels.forEach((level) => {
    const code = String(level.ProvinceCode || '');
    const name = String((code && nameOf && nameOf(code)) || level.ProvinceName || '').trim();
    const key = fold(name);
    // Bỏ phần đã có sẵn trong địa chỉ để không ghép lặp
    if (!key || foldedStreet.includes(key)) return;
    parts.push(name);
  });

  return parts.join(', ');
}
