import axios from '@/plugins/axios';

const BASE = '/geo-workbench';

export const geoWorkbenchService = {
    getPresets() {
        return axios.get(`${BASE}/presets`);
    },
    listProjects() {
        return axios.get(`${BASE}/projects`);
    },
    createProject(payload) {
        return axios.post(`${BASE}/projects`, payload);
    },
    getProject(id) {
        return axios.get(`${BASE}/projects/${id}`);
    },
    updateProject(id, payload) {
        return axios.put(`${BASE}/projects/${id}`, payload);
    },
    deleteProject(id) {
        return axios.delete(`${BASE}/projects/${id}`);
    },
    uploadFile(projectId, kind, file) {
        const form = new FormData();
        form.append('kind', kind);
        form.append('file', file);
        return axios.post(`${BASE}/projects/${projectId}/upload`, form, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
    },
    runJob(projectId, config) {
        return axios.post(`${BASE}/projects/${projectId}/run`, { config });
    },
    getJobStatus(projectId) {
        return axios.get(`${BASE}/projects/${projectId}/status`);
    },
    exportProject(projectId, format = 'geojson') {
        return axios.get(`${BASE}/projects/${projectId}/export`, { params: { format } });
    },
    createFeature(layerId, payload) {
        return axios.post(`${BASE}/layers/${layerId}/features`, payload);
    },
    updateFeature(featureId, payload) {
        return axios.put(`${BASE}/features/${featureId}`, payload);
    },
    deleteFeature(featureId) {
        return axios.delete(`${BASE}/features/${featureId}`);
    },
};
