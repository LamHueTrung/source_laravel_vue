<template>
    <div class="gwd-drawer" :class="{ 'is-collapsed': !expanded }">
        <!-- Header Bar -->
        <div class="gwd-header">
            <div class="gwd-tabs">
                <button
                    type="button"
                    class="gwd-tab"
                    :class="{ 'is-active': activeTab === 'table' }"
                    @click="activeTab = 'table'; expanded = true"
                >
                    Bảng thuộc tính CRUD ({{ store.allFeatures.length }})
                </button>
                <button
                    type="button"
                    class="gwd-tab"
                    :class="{ 'is-active': activeTab === 'log' }"
                    @click="activeTab = 'log'; expanded = true"
                >
                    Log AI ({{ store.jobProgress }}%)
                </button>
            </div>

            <button type="button" class="gwd-toggle" @click="expanded = !expanded">
                <ChevronDown v-if="expanded" :size="16" />
                <ChevronUp v-else :size="16" />
            </button>
        </div>

        <!-- Body -->
        <div v-if="expanded" class="gwd-body">
            <table v-if="activeTab === 'table'" class="gwd-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên đối tượng</th>
                        <th>Lớp</th>
                        <th>OSM ID</th>
                        <th class="is-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="feat in store.allFeatures"
                        :key="feat.id"
                        :class="{ 'is-selected': store.selectedFeatureId === feat.id }"
                        @click="$emit('zoom-feature', feat.id)"
                    >
                        <td class="gwd-mono">#{{ feat.id }}</td>
                        <td>
                            <input
                                :value="feat.name"
                                type="text"
                                class="gwd-inline-input"
                                @click.stop
                                @change="(e) => store.updateFeature(feat.id, { name: e.target.value })"
                            />
                        </td>
                        <td>{{ feat.layer_name }}</td>
                        <td class="gwd-osm">{{ feat.external_osm_id || '—' }}</td>
                        <td class="is-right">
                            <button type="button" class="gwd-del-btn" @click.stop="store.deleteFeature(feat.id)">
                                Xóa
                            </button>
                        </td>
                    </tr>
                    <tr v-if="store.allFeatures.length === 0">
                        <td colspan="5" class="gwd-empty">
                            Chưa có đối tượng nào. Hãy tạo project, tải ảnh và chạy AI hoặc dùng công cụ vẽ trên bản đồ.
                        </td>
                    </tr>
                </tbody>
            </table>

            <pre v-else class="gwd-log">{{ store.jobLog || 'Chưa có log chạy AI.' }}</pre>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { ChevronDown, ChevronUp } from 'lucide-vue-next';
import { useGeoWorkbenchStore } from '@/stores/geoWorkbench';

defineEmits(['zoom-feature']);
const store = useGeoWorkbenchStore();
const expanded = ref(true);
const activeTab = ref('table');
</script>

<style scoped>
.gwd-drawer {
    height: 210px;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    background: #ffffff;
    border-top: 1px solid #e2e8f0;
    transition: height 0.18s ease;
}

.gwd-drawer.is-collapsed {
    height: 40px;
}

.gwd-header {
    height: 40px;
    flex-shrink: 0;
    padding: 0 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}

.gwd-tabs {
    display: flex;
    align-items: center;
    gap: 6px;
}

.gwd-tab {
    padding: 5px 10px;
    border-radius: 6px;
    border: none;
    background: transparent;
    color: #64748b;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.gwd-tab.is-active {
    background: #dbeafe;
    color: #1d4ed8;
}

.gwd-toggle {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    border: none;
    background: transparent;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.gwd-toggle:hover {
    background: #e2e8f0;
}

.gwd-body {
    flex: 1;
    overflow: auto;
}

.gwd-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}

.gwd-table th {
    position: sticky;
    top: 0;
    background: #f8fafc;
    color: #475569;
    font-weight: 700;
    text-align: left;
    padding: 8px 12px;
    border-bottom: 1px solid #e2e8f0;
}

.gwd-table td {
    padding: 6px 12px;
    border-bottom: 1px solid #f1f5f9;
    color: #1e293b;
}

.gwd-table tbody tr {
    cursor: pointer;
}

.gwd-table tbody tr:hover {
    background: #f8fafc;
}

.gwd-table tbody tr.is-selected {
    background: #eff6ff;
}

.is-right {
    text-align: right !important;
}

.gwd-mono {
    font-family: 'Fira Code', monospace;
    color: #64748b;
}

.gwd-osm {
    font-family: 'Fira Code', monospace;
    color: #0284c7;
}

.gwd-inline-input {
    width: 100%;
    padding: 3px 6px;
    border: 1px solid transparent;
    border-radius: 5px;
    background: transparent;
    font-size: 12px;
    outline: none;
}

.gwd-inline-input:hover {
    border-color: #cbd5e1;
}

.gwd-inline-input:focus {
    border-color: #2563eb;
    background: #ffffff;
}

.gwd-del-btn {
    border: none;
    background: transparent;
    color: #dc2626;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.gwd-del-btn:hover {
    text-decoration: underline;
}

.gwd-empty {
    text-align: center;
    color: #94a3b8;
    padding: 24px !important;
}

.gwd-log {
    margin: 0;
    padding: 12px;
    font-family: 'Fira Code', monospace;
    font-size: 11px;
    color: #334155;
    white-space: pre-wrap;
    line-height: 1.5;
}
</style>
