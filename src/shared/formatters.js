import dayjs from 'dayjs';

export function formatNumber(value, decimals = 0) {
    if (value === null || value === undefined || value === '') return '0';
    return new Intl.NumberFormat('vi-VN', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(Number(value));
}

export function formatDateTime(value) {
    if (!value) return '-';
    return dayjs(value).format('DD/MM/YYYY HH:mm');
}
