import { defineStore } from 'pinia';
import { geoWorkbenchService } from '@/services/geoWorkbench.service';

export const useGeoWorkbenchStore = defineStore('geoWorkbench', {
    state: () => ({
        presets: [],
        projects: [],
        activeProject: null,
        selectedFeatureId: null,
        activeTool: 'select', // select | draw-polygon | draw-line | modify
        basemap: 'satellite', // satellite | osm | none
        loading: false,
        running: false,
        jobProgress: 0,
        jobLog: '',
        controlConfig: {
            preset: 'river',
            geometry_type: 'Polygon',
            min_area_px: 150,
            max_area_px: 5000000,
            min_elongation: 1.0,
            simplify_tolerance: 1.5,
            use_fastsam: true,
            enable_river_osm_clean: false,
            use_osm: true,
            osm_buffer_meters: 35,
            require_osm_name: false,
        },
    }),

    getters: {
        layers: (state) => state.activeProject?.layers || [],
        allFeatures: (state) => {
            const list = [];
            for (const layer of state.activeProject?.layers || []) {
                for (const feat of layer.features || []) {
                    list.push({
                        ...feat,
                        layer_name: layer.name,
                        layer_type: layer.layer_type,
                        layer_visible: layer.is_visible,
                        layer_style: layer.style_json,
                    });
                }
            }
            return list;
        },
    },

    actions: {
        async init() {
            this.loading = true;
            try {
                const [presetsRes, projectsRes] = await Promise.all([
                    geoWorkbenchService.getPresets(),
                    geoWorkbenchService.listProjects(),
                ]);
                this.presets = presetsRes.data?.data || [];
                this.projects = projectsRes.data?.data || [];
                if (this.projects.length > 0 && !this.activeProject) {
                    await this.selectProject(this.projects[0].id);
                }
            } finally {
                this.loading = false;
            }
        },

        async selectProject(id) {
            this.loading = true;
            try {
                const res = await geoWorkbenchService.getProject(id);
                this.activeProject = res.data?.data || null;
                if (this.activeProject?.config_json) {
                    this.controlConfig = { ...this.controlConfig, ...this.activeProject.config_json };
                }
                this.selectedFeatureId = null;
            } finally {
                this.loading = false;
            }
        },

        async createProject(payload) {
            const res = await geoWorkbenchService.createProject(payload);
            const created = res.data?.data;
            if (created) {
                this.projects.unshift(created);
                await this.selectProject(created.id);
            }
            return created;
        },

        applyPreset(presetKey) {
            const found = this.presets.find((p) => p.key === presetKey);
            if (!found) return;
            this.controlConfig = {
                ...this.controlConfig,
                preset: found.key,
                geometry_type: found.geometry_type,
                min_area_px: found.min_area_px,
                max_area_px: found.max_area_px,
                min_elongation: found.min_elongation,
                simplify_tolerance: found.simplify_tolerance,
                enable_river_osm_clean: found.key === 'river',
            };
        },

        async uploadFile(kind, file) {
            if (!this.activeProject) return null;
            const res = await geoWorkbenchService.uploadFile(this.activeProject.id, kind, file);
            if (res.data?.data?.project) {
                this.activeProject = { ...this.activeProject, ...res.data.data.project };
            }
            return res.data?.data;
        },

        async runAnalysis() {
            if (!this.activeProject) return;
            this.running = true;
            this.jobProgress = 5;
            this.jobLog = 'Đang gửi yêu cầu chạy FastSAM-OBIA...\n';
            await geoWorkbenchService.runJob(this.activeProject.id, this.controlConfig);
        },

        async pollStatus() {
            if (!this.activeProject) return 'idle';
            const res = await geoWorkbenchService.getJobStatus(this.activeProject.id);
            const data = res.data?.data || {};
            this.jobProgress = data.progress ?? this.jobProgress;
            this.jobLog = data.log ?? this.jobLog;
            if (data.status === 'completed' || data.status === 'failed') {
                this.running = false;
                if (data.status === 'completed') {
                    await this.selectProject(this.activeProject.id);
                }
            }
            return data.status || 'idle';
        },

        async saveNewFeature(layerId, geometryObj, name = 'Đối tượng mới') {
            const res = await geoWorkbenchService.createFeature(layerId, {
                name,
                geometry_json: JSON.stringify(geometryObj),
                properties_json: { source: 'manual_draw' },
            });
            if (this.activeProject) {
                await this.selectProject(this.activeProject.id);
            }
            return res.data?.data;
        },

        async updateFeature(featureId, payload) {
            const res = await geoWorkbenchService.updateFeature(featureId, payload);
            if (this.activeProject) {
                await this.selectProject(this.activeProject.id);
            }
            return res.data?.data;
        },

        async deleteFeature(featureId) {
            await geoWorkbenchService.deleteFeature(featureId);
            if (this.selectedFeatureId === featureId) {
                this.selectedFeatureId = null;
            }
            if (this.activeProject) {
                await this.selectProject(this.activeProject.id);
            }
        },

        async downloadExport(format = 'geojson') {
            if (!this.activeProject) return;
            const res = await geoWorkbenchService.exportProject(this.activeProject.id, format);
            const blob = new Blob([JSON.stringify(res.data, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `workbench_${this.activeProject.id}.${format}`;
            a.click();
            URL.revokeObjectURL(url);
        },
    },
});
