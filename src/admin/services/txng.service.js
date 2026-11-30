import api from '@/plugins/axios';

export const txngService = {
    getOverview: () => api.get('/txng/overview'),
    resetCircuit: () => api.post('/txng/circuit-reset'),

    // Connections
    listConnections: () => api.get('/txng/connections'),
    createConnection: (data) => api.post('/txng/connections', data),
    updateConnection: (id, data) => api.put(`/txng/connections/${id}`, data),
    generateKey: (id, force = false) => api.post(`/txng/connections/${id}/keygen`, { force }),
    pingConnection: (id) => api.post(`/txng/connections/${id}/ping`),

    // Data Sources
    listDataSources: () => api.get('/txng/data-sources'),
    createDataSource: (data) => api.post('/txng/data-sources', data),
    updateDataSource: (id, data) => api.put(`/txng/data-sources/${id}`, data),
    deleteDataSource: (id) => api.delete(`/txng/data-sources/${id}`),
    testDataSource: (id) => api.post(`/txng/data-sources/${id}/test`),

    // Message Templates
    listTemplates: () => api.get('/txng/message-templates'),
    createTemplate: (data) => api.post('/txng/message-templates', data),
    updateTemplate: (id, data) => api.put(`/txng/message-templates/${id}`, data),
    deleteTemplate: (id) => api.delete(`/txng/message-templates/${id}`),

    // Mapping Profiles
    listMappings: () => api.get('/txng/mapping-profiles'),
    createMapping: (data) => api.post('/txng/mapping-profiles', data),
    updateMapping: (id, data) => api.put(`/txng/mapping-profiles/${id}`, data),
    dryRun: (id, limit = 5) => api.post(`/txng/mapping-profiles/${id}/dry-run`, { limit }),
    triggerSync: (id, payload = {}) => api.post(`/txng/mapping-profiles/${id}/sync`, payload),

    // Dictionaries
    listDictionaries: (params = {}) => api.get('/txng/dictionaries', { params }),
    saveDictionary: (data) => api.post('/txng/dictionaries', data),
    deleteDictionary: (id) => api.delete(`/txng/dictionaries/${id}`),

    // Messages
    listMessages: (params = {}) => api.get('/txng/messages', { params }),
};
