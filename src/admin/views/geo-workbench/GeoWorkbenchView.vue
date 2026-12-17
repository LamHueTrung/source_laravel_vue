<template>
    <div class="gw-root">
        <!-- Top Workbench Toolbar -->
        <header class="gw-header">
            <div class="gw-header-left">
                <div class="gw-logo">
                    <Sparkles :size="18" />
                </div>
                <div class="gw-title-wrap">
                    <h1 class="gw-title">FastSAM-OBIA GeoWorkbench</h1>
                    <p class="gw-subtitle">Phân tích ảnh vệ tinh · Lọc nhiễu sông ngòi OSM · CRUD GeoJSON</p>
                </div>

                <div class="gw-divider"></div>

                <select
                    v-if="store.projects.length > 0"
                    :value="store.activeProject?.id"
                    class="gw-select"
                    @change="(e) => store.selectProject(Number(e.target.value))"
                >
                    <option v-for="p in store.projects" :key="p.id" :value="p.id">
                        {{ p.name }}
                    </option>
                </select>
                <span v-else class="gw-empty-pill">Chưa có project</span>

                <button type="button" class="gw-btn gw-btn-outline" @click="createQuickProject">
                    <Plus :size="15" />
                    <span>Project mới</span>
                </button>
            </div>

            <div class="gw-header-right">
                <button
                    type="button"
                    class="gw-btn gw-btn-secondary"
                    :disabled="!store.activeProject"
                    @click="store.downloadExport('json')"
                >
                    <FileJson :size="15" />
                    <span>Xuất JSON</span>
                </button>
                <button
                    type="button"
                    class="gw-btn gw-btn-primary"
                    :disabled="!store.activeProject"
                    @click="store.downloadExport('geojson')"
                >
                    <Download :size="15" />
                    <span>Xuất GeoJSON</span>
                </button>
            </div>
        </header>

        <!-- Main 3-Pane Body -->
        <div class="gw-body">
            <WorkbenchControlPanel @run-ai="handleRunAi" @update-crs="handleUpdateCrs" />

            <div class="gw-main">
                <div class="gw-map-wrap">
                    <WorkbenchMapCanvas ref="mapCanvasRef" />
                </div>
                <FeatureCrudDrawer @zoom-feature="(id) => mapCanvasRef?.zoomToFeature(id)" />
            </div>
        </div>
    </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Sparkles, Plus, Download, FileJson } from 'lucide-vue-next';
import { useGeoWorkbenchStore } from '@/stores/geoWorkbench';
import { geoWorkbenchService } from '@/services/geoWorkbench.service';
import WorkbenchControlPanel from './components/WorkbenchControlPanel.vue';
import WorkbenchMapCanvas from './components/WorkbenchMapCanvas.vue';
import FeatureCrudDrawer from './components/FeatureCrudDrawer.vue';

const store = useGeoWorkbenchStore();
const mapCanvasRef = ref(null);
let pollTimer = null;

async function createQuickProject() {
    const name = window.prompt(
        'Nhập tên Project GeoWorkbench:',
        `Phân tích bản đồ ${new Date().toLocaleDateString('vi-VN')}`
    );
    if (!name || !name.trim()) return;
    await store.createProject({ name: name.trim(), crs: 'EPSG:4326' });
}

async function handleUpdateCrs(crs) {
    if (!store.activeProject) return;
    await geoWorkbenchService.updateProject(store.activeProject.id, { crs });
    store.activeProject.crs = crs;
}

async function handleRunAi() {
    await store.runAnalysis();
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(async () => {
        const status = await store.pollStatus();
        if (status === 'completed' || status === 'failed') {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }, 2500);
}

onMounted(() => {
    store.init();
});

onBeforeUnmount(() => {
    if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
});
</script>

<style scoped>
.gw-root {
    display: flex;
    flex-direction: column;
    height: calc(100vh - 64px);
    min-height: 620px;
    background: #f1f5f9;
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    font-family: 'Inter', 'Fira Sans', system-ui, -apple-system, sans-serif;
    color: #0f172a;
}

.gw-header {
    height: 58px;
    flex-shrink: 0;
    padding: 0 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
}

.gw-header-left,
.gw-header-right {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.gw-logo {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);
}

.gw-title-wrap {
    min-width: 0;
}

.gw-title {
    font-size: 14px;
    font-weight: 700;
    margin: 0;
    line-height: 1.25;
    color: #0f172a;
}

.gw-subtitle {
    font-size: 11px;
    margin: 0;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.gw-divider {
    width: 1px;
    height: 24px;
    background: #e2e8f0;
    margin: 0 4px;
}

.gw-select {
    height: 34px;
    padding: 0 10px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #0f172a;
    font-size: 12px;
    font-weight: 500;
    max-width: 220px;
    cursor: pointer;
    outline: none;
}

.gw-select:focus {
    border-color: #2563eb;
}

.gw-empty-pill {
    font-size: 12px;
    color: #64748b;
    background: #f1f5f9;
    padding: 5px 10px;
    border-radius: 8px;
}

.gw-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 34px;
    padding: 0 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.gw-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.gw-btn-outline {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
}

.gw-btn-outline:hover:not(:disabled) {
    background: #dbeafe;
}

.gw-btn-secondary {
    background: #ffffff;
    border-color: #cbd5e1;
    color: #334155;
}

.gw-btn-secondary:hover:not(:disabled) {
    background: #f8fafc;
    border-color: #94a3b8;
}

.gw-btn-primary {
    background: #2563eb;
    color: #ffffff;
    box-shadow: 0 1px 4px rgba(37, 99, 235, 0.25);
}

.gw-btn-primary:hover:not(:disabled) {
    background: #1d4ed8;
}

.gw-body {
    flex: 1;
    display: flex;
    min-height: 0;
    overflow: hidden;
}

.gw-main {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
}

.gw-map-wrap {
    flex: 1;
    min-height: 320px;
    position: relative;
}
</style>
