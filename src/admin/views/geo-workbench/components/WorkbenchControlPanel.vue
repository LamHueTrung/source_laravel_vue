<template>
    <aside class="gwp-panel">
        <!-- 4-Step Segmented Tabs -->
        <div class="gwp-tabs">
            <button
                v-for="tab in steps"
                :key="tab.id"
                type="button"
                class="gwp-tab"
                :class="{ 'is-active': activeStep === tab.id }"
                @click="activeStep = tab.id"
            >
                <component :is="tab.icon" :size="15" />
                <span>{{ tab.label }}</span>
            </button>
        </div>

        <!-- Step Content -->
        <div class="gwp-body">
            <!-- STEP 1: INPUT -->
            <template v-if="activeStep === 1">
                <div class="gwp-section">
                    <div class="gwp-label">Hệ tọa độ đầu ra</div>
                    <div class="gwp-grid-2">
                        <button
                            v-for="mode in crsModes"
                            :key="mode.value"
                            type="button"
                            class="gwp-choice"
                            :class="{ 'is-selected': (store.activeProject?.crs || 'EPSG:4326') === mode.value }"
                            @click="$emit('update-crs', mode.value)"
                        >
                            <div class="gwp-choice-title">{{ mode.label }}</div>
                            <div class="gwp-choice-desc">{{ mode.desc }}</div>
                        </button>
                    </div>
                </div>

                <div class="gwp-section">
                    <div class="gwp-label">Tải dữ liệu đầu vào</div>
                    <div class="gwp-upload-list">
                        <div v-for="item in uploadFields" :key="item.kind" class="gwp-upload-card">
                            <div class="gwp-upload-row">
                                <div class="gwp-upload-info">
                                    <div class="gwp-upload-title">{{ item.title }}</div>
                                    <div class="gwp-upload-sub">{{ item.acceptLabel }}</div>
                                </div>
                                <label class="gwp-upload-btn">
                                    <Upload :size="13" />
                                    <span>Chọn file</span>
                                    <input
                                        type="file"
                                        class="gwp-file-hidden"
                                        :accept="item.accept"
                                        @change="(e) => onFileChange(item.kind, e)"
                                    />
                                </label>
                            </div>
                            <div v-if="store.activeProject?.[item.pathField]" class="gwp-upload-done">
                                ✓ {{ store.activeProject[item.pathField] }}
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- STEP 2: FASTSAM + OBIA -->
            <template v-else-if="activeStep === 2">
                <div class="gwp-section">
                    <div class="gwp-label">Preset OBIA đối tượng</div>
                    <div class="gwp-grid-2">
                        <button
                            v-for="preset in store.presets"
                            :key="preset.key"
                            type="button"
                            class="gwp-preset"
                            :class="{ 'is-selected': store.controlConfig.preset === preset.key }"
                            @click="store.applyPreset(preset.key)"
                        >
                            <span class="gwp-dot" :style="{ backgroundColor: preset.color }"></span>
                            <span class="gwp-preset-name">{{ preset.label }}</span>
                        </button>
                    </div>
                </div>

                <div class="gwp-section">
                    <div class="gwp-label">Hình học đầu ra</div>
                    <div class="gwp-grid-2">
                        <button
                            v-for="gtype in ['Polygon', 'LineString']"
                            :key="gtype"
                            type="button"
                            class="gwp-seg-btn"
                            :class="{ 'is-selected': store.controlConfig.geometry_type === gtype }"
                            @click="store.controlConfig.geometry_type = gtype"
                        >
                            {{ gtype === 'Polygon' ? 'Polygon (Vùng)' : 'Polyline (Tuyến)' }}
                        </button>
                    </div>
                </div>

                <div class="gwp-section gwp-sliders">
                    <div class="gwp-slider-item">
                        <div class="gwp-slider-head">
                            <span>Diện tích tối thiểu (px)</span>
                            <span class="gwp-mono-badge">{{ store.controlConfig.min_area_px }}</span>
                        </div>
                        <input
                            v-model.number="store.controlConfig.min_area_px"
                            type="range"
                            min="20"
                            max="5000"
                            step="10"
                            class="gwp-range"
                        />
                    </div>

                    <div class="gwp-slider-item">
                        <div class="gwp-slider-head">
                            <span>Độ làm mượt biên (Simplify)</span>
                            <span class="gwp-mono-badge">{{ store.controlConfig.simplify_tolerance }}</span>
                        </div>
                        <input
                            v-model.number="store.controlConfig.simplify_tolerance"
                            type="range"
                            min="0.5"
                            max="10"
                            step="0.5"
                            class="gwp-range"
                        />
                    </div>

                    <div class="gwp-slider-item">
                        <div class="gwp-slider-head">
                            <span>Độ mảnh tối thiểu (Elongation)</span>
                            <span class="gwp-mono-badge">{{ store.controlConfig.min_elongation }}</span>
                        </div>
                        <input
                            v-model.number="store.controlConfig.min_elongation"
                            type="range"
                            min="1"
                            max="6"
                            step="0.2"
                            class="gwp-range"
                        />
                    </div>
                </div>
            </template>

            <!-- STEP 3: DENOISE & OSM -->
            <template v-else-if="activeStep === 3">
                <div class="gwp-osm-card">
                    <label class="gwp-switch-row">
                        <div>
                            <div class="gwp-osm-title">Lọc nhiễu sông ngòi 2 bước + OSM</div>
                            <div class="gwp-osm-desc">Xác thực mặt nước bằng FastSAM rồi clip & gán tên theo OSM</div>
                        </div>
                        <input v-model="store.controlConfig.enable_river_osm_clean" type="checkbox" class="gwp-check" />
                    </label>

                    <div v-if="store.controlConfig.enable_river_osm_clean" class="gwp-osm-sub">
                        <label class="gwp-switch-row">
                            <span class="gwp-sub-label">Đối chiếu & cắt theo OSM (Overpass + cache)</span>
                            <input v-model="store.controlConfig.use_osm" type="checkbox" class="gwp-check" />
                        </label>

                        <div class="gwp-slider-item">
                            <div class="gwp-slider-head">
                                <span>Vùng đệm OSM Buffer (mét)</span>
                                <span class="gwp-mono-badge">{{ store.controlConfig.osm_buffer_meters }}m</span>
                            </div>
                            <input
                                v-model.number="store.controlConfig.osm_buffer_meters"
                                type="range"
                                min="10"
                                max="150"
                                step="5"
                                class="gwp-range"
                            />
                        </div>

                        <label class="gwp-switch-row">
                            <span class="gwp-sub-label">Chỉ giữ đoạn sông có tên trên OSM</span>
                            <input v-model="store.controlConfig.require_osm_name" type="checkbox" class="gwp-check" />
                        </label>
                    </div>
                </div>
            </template>

            <!-- STEP 4: LAYERS & EXPORT -->
            <template v-else-if="activeStep === 4">
                <div class="gwp-section">
                    <div class="gwp-label">Các lớp kết quả ({{ store.layers.length }})</div>
                    <div v-if="store.layers.length === 0" class="gwp-empty-box">
                        Chưa có layer nào. Hãy chạy phân tích AI ở nút bên dưới.
                    </div>
                    <div v-for="layer in store.layers" :key="layer.id" class="gwp-layer-card">
                        <input v-model="layer.is_visible" type="checkbox" class="gwp-check" />
                        <span
                            class="gwp-dot"
                            :style="{ backgroundColor: layer.style_json?.stroke || '#0EA5E9' }"
                        ></span>
                        <div class="gwp-layer-info">
                            <div class="gwp-layer-name">{{ layer.name }}</div>
                            <div class="gwp-layer-meta">{{ layer.geometry_type }} · {{ layer.feature_count }} đối tượng</div>
                        </div>
                    </div>
                </div>

                <div class="gwp-grid-2">
                    <button type="button" class="gwp-export-btn is-dark" @click="store.downloadExport('geojson')">
                        <Download :size="14" />
                        <span>Xuất GeoJSON</span>
                    </button>
                    <button type="button" class="gwp-export-btn" @click="store.downloadExport('json')">
                        <FileJson :size="14" />
                        <span>Xuất JSON</span>
                    </button>
                </div>
            </template>
        </div>

        <!-- Sticky Run AI Footer -->
        <div class="gwp-footer">
            <button
                type="button"
                class="gwp-run-btn"
                :disabled="!store.activeProject || store.running"
                @click="$emit('run-ai')"
            >
                <Sparkles :size="16" />
                <span>{{ store.running ? `Đang chạy AI (${store.jobProgress}%)...` : 'Chạy phân tích FastSAM-OBIA' }}</span>
            </button>
        </div>
    </aside>
</template>

<script setup>
import { ref } from 'vue';
import { Upload, Sliders, Filter, Layers, Sparkles, Download, FileJson } from 'lucide-vue-next';
import { useGeoWorkbenchStore } from '@/stores/geoWorkbench';

const emit = defineEmits(['run-ai', 'update-crs', 'uploaded']);
const store = useGeoWorkbenchStore();
const activeStep = ref(1);

const steps = [
    { id: 1, label: 'Đầu vào', icon: Upload },
    { id: 2, label: 'OBIA AI', icon: Sliders },
    { id: 3, label: 'Lọc/OSM', icon: Filter },
    { id: 4, label: 'Xuất', icon: Layers },
];

const crsModes = [
    { value: 'EPSG:4326', label: 'GeoJSON (4326)', desc: 'Có tọa độ bản đồ' },
    { value: 'PIXEL', label: 'Pixel JSON', desc: 'Ảnh thường không tọa độ' },
];

const uploadFields = [
    {
        kind: 'image',
        title: 'Ảnh phân tích',
        acceptLabel: '.tif, .png, .jpg',
        accept: '.tif,.tiff,.png,.jpg,.jpeg',
        pathField: 'source_image_path',
    },
    {
        kind: 'boundary',
        title: 'Ranh giới Clip (tùy chọn)',
        acceptLabel: '.geojson, .json',
        accept: '.geojson,.json',
        pathField: 'boundary_geojson_path',
    },
    {
        kind: 'vector',
        title: 'Lớp sông nhiễu đầu vào',
        acceptLabel: '.geojson, .json',
        accept: '.geojson,.json',
        pathField: 'input_vector_path',
    },
    {
        kind: 'osm',
        title: 'OSM Offline (tùy chọn)',
        acceptLabel: '.geojson, .json',
        accept: '.geojson,.json',
        pathField: 'osm_offline_path',
    },
];

async function onFileChange(kind, evt) {
    const file = evt.target.files?.[0];
    if (!file) return;
    await store.uploadFile(kind, file);
    emit('uploaded', kind);
    evt.target.value = '';
}
</script>

<style scoped>
.gwp-panel {
    width: 350px;
    flex-shrink: 0;
    height: 100%;
    display: flex;
    flex-direction: column;
    background: #ffffff;
    border-right: 1px solid #e2e8f0;
    overflow: hidden;
}

.gwp-tabs {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}

.gwp-tab {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    padding: 10px 4px;
    font-size: 11px;
    font-weight: 600;
    color: #64748b;
    background: transparent;
    border: none;
    border-bottom: 2px solid transparent;
    cursor: pointer;
    transition: all 0.15s ease;
}

.gwp-tab:hover {
    color: #1e293b;
}

.gwp-tab.is-active {
    color: #2563eb;
    background: #ffffff;
    border-bottom-color: #2563eb;
}

.gwp-body {
    flex: 1;
    overflow-y: auto;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.gwp-section {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.gwp-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
}

.gwp-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 8px;
}

.gwp-choice {
    padding: 10px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    text-align: left;
    cursor: pointer;
    transition: all 0.15s ease;
}

.gwp-choice:hover {
    border-color: #93c5fd;
}

.gwp-choice.is-selected {
    border-color: #2563eb;
    background: #eff6ff;
}

.gwp-choice-title {
    font-size: 12px;
    font-weight: 700;
    color: #0f172a;
}

.gwp-choice-desc {
    font-size: 11px;
    color: #64748b;
    margin-top: 2px;
}

.gwp-upload-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.gwp-upload-card {
    padding: 10px 12px;
    border-radius: 10px;
    border: 1px dashed #cbd5e1;
    background: #f8fafc;
    transition: border-color 0.15s ease;
}

.gwp-upload-card:hover {
    border-color: #2563eb;
    background: #f0f9ff;
}

.gwp-upload-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.gwp-upload-title {
    font-size: 12px;
    font-weight: 600;
    color: #1e293b;
}

.gwp-upload-sub {
    font-size: 11px;
    color: #64748b;
}

.gwp-upload-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 10px;
    border-radius: 7px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    flex-shrink: 0;
    transition: all 0.15s ease;
}

.gwp-upload-btn:hover {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
}

.gwp-file-hidden {
    display: none !important;
}

.gwp-upload-done {
    margin-top: 6px;
    font-size: 11px;
    font-family: 'Fira Code', monospace;
    color: #059669;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.gwp-preset {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    text-align: left;
    cursor: pointer;
    transition: all 0.15s ease;
}

.gwp-preset.is-selected {
    border-color: #2563eb;
    background: #eff6ff;
}

.gwp-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}

.gwp-preset-name {
    font-size: 12px;
    font-weight: 600;
    color: #1e293b;
    line-height: 1.25;
}

.gwp-seg-btn {
    padding: 8px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #334155;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.gwp-seg-btn.is-selected {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
}

.gwp-sliders {
    gap: 12px;
}

.gwp-slider-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.gwp-slider-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    color: #334155;
}

.gwp-mono-badge {
    font-family: 'Fira Code', monospace;
    font-size: 11px;
    font-weight: 600;
    background: #f1f5f9;
    color: #0f172a;
    padding: 2px 6px;
    border-radius: 5px;
}

.gwp-range {
    width: 100%;
    accent-color: #2563eb;
    cursor: pointer;
}

.gwp-osm-card {
    padding: 12px;
    border-radius: 12px;
    background: #f0f9ff;
    border: 1px solid #bae6fd;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.gwp-switch-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    cursor: pointer;
}

.gwp-osm-title {
    font-size: 12px;
    font-weight: 700;
    color: #0369a1;
}

.gwp-osm-desc {
    font-size: 11px;
    color: #0284c7;
    margin-top: 2px;
}

.gwp-osm-sub {
    padding-top: 10px;
    border-top: 1px solid #bae6fd;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.gwp-sub-label {
    font-size: 12px;
    color: #0f172a;
}

.gwp-check {
    width: 16px;
    height: 16px;
    accent-color: #2563eb;
    cursor: pointer;
    flex-shrink: 0;
}

.gwp-empty-box {
    padding: 16px;
    text-align: center;
    font-size: 12px;
    color: #64748b;
    border: 1px dashed #cbd5e1;
    border-radius: 10px;
}

.gwp-layer-card {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 9px 10px;
    border-radius: 9px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
}

.gwp-layer-info {
    min-width: 0;
}

.gwp-layer-name {
    font-size: 12px;
    font-weight: 600;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.gwp-layer-meta {
    font-size: 11px;
    font-family: 'Fira Code', monospace;
    color: #64748b;
}

.gwp-export-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 9px 10px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1e293b;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.gwp-export-btn.is-dark {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
}

.gwp-footer {
    padding: 12px 14px;
    border-top: 1px solid #e2e8f0;
    background: #f8fafc;
}

.gwp-run-btn {
    width: 100%;
    height: 40px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(135deg, #2563eb, #7c3aed);
    color: #ffffff;
    font-size: 13px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    box-shadow: 0 3px 10px rgba(37, 99, 235, 0.28);
    transition: opacity 0.15s ease;
}

.gwp-run-btn:hover:not(:disabled) {
    opacity: 0.92;
}

.gwp-run-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}
</style>
