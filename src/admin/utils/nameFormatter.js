/**
 * Chuẩn hóa họ tên về dạng viết hoa chữ cái đầu mỗi từ.
 *
 * Ví dụ:
 * - HỨA THANH BÌNH -> Hứa Thanh Bình
 * -  nguyễn   văn an  -> Nguyễn Văn An
 * - TRẦN-THỊ O'NEIL -> Trần-Thị O'Neil
 */
export function formatPersonName(value) {
    const normalizedValue = String(value || "")
        .replace(/\s+/g, " ")
        .trim()
        .toLocaleLowerCase("vi-VN");

    if (!normalizedValue) {
        return "";
    }

    return normalizedValue.replace(
        /(^|[\s'-])([^\s'-])/gu,
        (match, separator, character) => (
            separator + character.toLocaleUpperCase("vi-VN")
        )
    );
}
