import api from '@/plugins/axios';

export const ApiService = {
    async get(url, params = {}) {
        const { data } = await api.get(url, { params });
        return data;
    },

    async create(url, payload) {
        const { data } = await api.post(url, payload);
        return data;
    },

    async update(url, id, payload) {
        const { data } = await api.put(`${url}/${id}`, payload);
        return data;
    },

    async remove(url, id) {
        const { data } = await api.delete(`${url}/${id}`);
        return data;
    },

    async exportBlob(url, params = {}, filename = 'export.csv') {
        const response = await api.get(url, { params, responseType: 'blob' });
        const blobUrl = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = blobUrl;
        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(blobUrl);
    },

    async importRows(url, rows) {
        const { data } = await api.post(url, { rows });
        return data;
    },

    extractErrorMessage(error, fallback = 'Đã xảy ra lỗi, vui lòng thử lại.') {
        const data = error?.response?.data;
        if (data?.errors) {
            const firstKey = Object.keys(data.errors)[0];
            if (firstKey && Array.isArray(data.errors[firstKey])) {
                return data.errors[firstKey][0];
            }
        }
        return data?.message || fallback;
    },
};

export default ApiService;
