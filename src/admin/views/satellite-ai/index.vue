<template>
    <div class="d-flex flex-column ga-4">
        <v-card class="rounded-lg elevation-1 pa-4">
            <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-4">
                <div>
                    <h2 class="text-h6 font-weight-bold">Nhận diện Vệ tinh AI (mt1 + Copernicus Sentinel-2)</h2>
                    <div class="text-body-2 text-medium-emphasis">
                        Phân tách tự động Công trình, Ao hồ, Thửa ruộng, Vườn cây theo từng xã và đồng bộ lên DB Release
                    </div>
                </div>
                <div class="d-flex ga-2">
                    <v-btn
                        variant="tonal"
                        color="primary"
                        prepend-icon="mdi-refresh"
                        :loading="loading"
                        @click="loadSummary"
                    >
                        Làm mới
                    </v-btn>
                    <v-btn
                        variant="tonal"
                        color="teal"
                        prepend-icon="mdi-palm-tree"
                        :loading="refiningVungDua || detectStatus.status === 'running'"
                        @click="handleRefineVungDua"
                    >
                        Tinh chỉnh Vùng dừa (FastSAM-x)
                    </v-btn>
                    <v-btn
                        variant="tonal"
                        color="warning"
                        prepend-icon="mdi-broom"
                        :loading="clearingCache"
                        @click="handleClearCache"
                    >
                        Xóa cache tile
                    </v-btn>
                    <v-btn
                        color="success"
                        prepend-icon="mdi-cloud-upload-outline"
                        :loading="syncingRelease"
                        @click="handleSyncRelease"
                    >
                        Đồng bộ Release
                    </v-btn>
                </div>
            </div>

            <v-alert v-if="notice.message" :type="notice.type" variant="tonal" closable class="mb-4" @click:close="notice.message = ''">
                {{ notice.message }}
            </v-alert>

            <v-row dense align="center">
                <v-col cols="12" md="4">
                    <v-autocomplete
                        v-model="form.ward_code"
                        :items="wards"
                        item-title="name"
                        item-value="code"
                        label="Chọn xã cần nhận diện (mỗi lần 1 xã)"
                        variant="outlined"
                        density="compact"
                        hide-details
                    />
                </v-col>
                <v-col cols="12" md="4">
                    <v-select
                        v-model="form.layers"
                        :items="layerOptions"
                        item-title="label"
                        item-value="key"
                        label="Loại đối tượng"
                        variant="outlined"
                        density="compact"
                        multiple
                        chips
                        hide-details
                    />
                </v-col>
                <v-col cols="6" md="2">
                    <v-select
                        v-model="form.zoom"
                        :items="[16, 17, 18]"
                        label="Zoom mt1"
                        variant="outlined"
                        density="compact"
                        hide-details
                    />
                </v-col>
                <v-col cols="6" md="2">
                    <v-btn
                        block
                        color="primary"
                        prepend-icon="mdi-satellite-variant"
                        :loading="detecting || detectStatus.status === 'running'"
                        @click="handleRunDetect"
                    >
                        Chạy nhận diện
                    </v-btn>
                </v-col>
            </v-row>

            <v-sheet
                v-if="detectStatus.status !== 'idle' || detectStatus.log"
                class="mt-4 pa-3 rounded-lg border satellite-log-panel"
                color="#f8fafc"
            >
                <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-2">
                    <div class="d-flex align-center ga-2">
                        <v-icon
                            size="18"
                            :color="detectStatus.status === 'completed' ? 'success' : (detectStatus.status === 'failed' ? 'error' : 'primary')"
                        >
                            {{ detectStatus.status === 'completed' ? 'mdi-check-circle' : (detectStatus.status === 'failed' ? 'mdi-alert-circle' : 'mdi-console') }}
                        </v-icon>
                        <span class="text-subtitle-2 font-weight-bold text-grey-darken-4">Tiến độ & Nhật ký chạy nền</span>
                        <v-chip
                            size="x-small"
                            variant="flat"
                            :color="detectStatus.status === 'completed' ? 'success' : (detectStatus.status === 'failed' ? 'error' : 'primary')"
                        >
                            {{ detectStatusLabel }}
                        </v-chip>
                    </div>
                    <div class="d-flex align-center ga-2">
                        <span v-if="detectStatus.updated_at" class="text-caption text-medium-emphasis">
                            Cập nhật: {{ detectStatus.updated_at }}
                        </span>
                        <v-btn
                            size="x-small"
                            variant="text"
                            color="primary"
                            :prepend-icon="logExpanded ? 'mdi-chevron-up' : 'mdi-chevron-down'"
                            @click="logExpanded = !logExpanded"
                        >
                            {{ logExpanded ? 'Thu gọn' : 'Xem log' }}
                        </v-btn>
                    </div>
                </div>
                <v-progress-linear
                    v-if="detectStatus.status === 'running'"
                    indeterminate
                    color="primary"
                    height="4"
                    rounded
                    class="mb-2"
                />
                <pre v-show="logExpanded" class="satellite-log-box">{{ detectStatus.log || 'Đang khởi tạo tiến trình...' }}</pre>
            </v-sheet>
        </v-card>

        <v-card class="rounded-lg elevation-1 pa-4">
            <div class="text-subtitle-1 font-weight-bold mb-3">Thống kê 4 bảng đối tượng (source_base)</div>
            <v-data-table
                :headers="headers"
                :items="layers"
                :loading="loading"
                hide-default-footer
                density="comfortable"
                class="border rounded"
            >
                <template #item.key="{ item }">
                    <code class="text-primary">{{ item.key }}</code>
                </template>
                <template #item.table_exists="{ item }">
                    <v-chip size="small" :color="item.table_exists ? 'success' : 'error'" variant="tonal">
                        {{ item.table_exists ? 'Đã tạo bảng' : 'Chưa migrate' }}
                    </v-chip>
                </template>
                <template #item.total_count="{ item }">
                    <strong>{{ item.total_count.toLocaleString() }}</strong>
                </template>
                <template #item.total_area_ha="{ item }">
                    {{ item.total_area_ha.toLocaleString() }} ha
                </template>
                <template #item.unsynced_count="{ item }">
                    <v-chip size="small" :color="item.unsynced_count > 0 ? 'warning' : 'success'" variant="tonal">
                        {{ item.unsynced_count > 0 ? `${item.unsynced_count.toLocaleString()} chưa đồng bộ` : 'Đã đồng bộ' }}
                    </v-chip>
                </template>
            </v-data-table>
        </v-card>
    </div>
</template>

<script>
import api from '@/plugins/axios';

export default {
    name: 'SatelliteAiView',

    data() {
        return {
            loading: false,
            detecting: false,
            refiningVungDua: false,
            syncingRelease: false,
            clearingCache: false,
            layers: [],
            wards: [],
            notice: { type: 'info', message: '' },
            detectStatus: {
                status: 'idle',
                log: '',
                updated_at: null,
            },
            logExpanded: true,
            pollTimer: null,
            form: {
                ward_code: null,
                layers: ['cong_trinh', 'ao_ho', 'thua_ruong', 'vuon_cay'],
                zoom: 17,
            },
            layerOptions: [
                { key: 'cong_trinh', label: 'Công trình / Nhà cửa' },
                { key: 'ao_ho', label: 'Ao, hồ, mặt nước' },
                { key: 'thua_ruong', label: 'Thửa ruộng / Đất lúa' },
                { key: 'vuon_cay', label: 'Vườn cây / Cây lâu năm' },
                { key: 'vung_duas', label: 'Vùng dừa (vung_duas)' },
            ],
            headers: [
                { title: 'Bảng DB', key: 'key' },
                { title: 'Loại đối tượng', key: 'label' },
                { title: 'Trạng thái bảng', key: 'table_exists' },
                { title: 'Số đối tượng', key: 'total_count', align: 'end' },
                { title: 'Tổng diện tích', key: 'total_area_ha', align: 'end' },
                { title: 'Đồng bộ Release', key: 'unsynced_count', align: 'end' },
            ],
        };
    },

    computed: {
        detectStatusLabel() {
            if (this.detectStatus.status === 'running') return 'Đang chạy...';
            if (this.detectStatus.status === 'completed') return 'Hoàn thành';
            if (this.detectStatus.status === 'failed') return 'Có lỗi';
            return 'Sẵn sàng';
        },
    },

    mounted() {
        this.loadSummary();
        this.pollDetectStatus();
    },

    beforeUnmount() {
        this.stopPolling();
    },

    methods: {
        async loadSummary() {
            this.loading = true;
            try {
                const { data } = await api.get('/satellite-ai/summary');
                this.layers = data?.data?.layers || [];
                this.wards = data?.data?.wards || [];
                if (!this.form.ward_code && this.wards.length > 0) {
                    this.form.ward_code = this.wards[0].code;
                }
            } catch (err) {
                this.notice = { type: 'error', message: err?.response?.data?.message || 'Không thể tải thống kê.' };
            } finally {
                this.loading = false;
            }
        },

        async handleRunDetect() {
            if (!this.form.ward_code) {
                this.notice = { type: 'warning', message: 'Vui lòng chọn xã cần nhận diện.' };
                return;
            }
            this.detecting = true;
            try {
                const { data } = await api.post('/satellite-ai/detect', this.form);
                this.notice = { type: 'success', message: data?.message || 'Đã khởi chạy tool nhận diện vệ tinh.' };
                this.detectStatus.status = 'running';
                this.startPolling();
                await this.pollDetectStatus();
            } catch (err) {
                this.notice = { type: 'error', message: err?.response?.data?.message || 'Lỗi khởi chạy nhận diện.' };
            } finally {
                this.detecting = false;
            }
        },

        startPolling() {
            this.stopPolling();
            this.pollTimer = setInterval(() => {
                this.pollDetectStatus();
            }, 3000);
        },

        stopPolling() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },

        async pollDetectStatus() {
            try {
                const { data } = await api.get('/satellite-ai/detect/status');
                const st = data?.data;
                if (!st) return;

                const prev = this.detectStatus.status;
                this.detectStatus = {
                    status: st.status || 'idle',
                    log: st.log || '',
                    updated_at: st.updated_at || null,
                };

                if (st.status === 'running' && !this.pollTimer) {
                    this.startPolling();
                } else if (st.status === 'completed' || st.status === 'failed') {
                    this.stopPolling();
                    if (prev === 'running' && st.status === 'completed') {
                        await this.loadSummary();
                    }
                }
            } catch {
                // Bỏ qua lỗi mạng tạm thời khi polling
            }
        },

        async handleRefineVungDua() {
            const ward = this.wards.find((w) => w.code === this.form.ward_code);
            const communeName = ward ? String(ward.name || '').replace(/^(Xã|Phường|Thị trấn)\s+/i, '').trim() : 'Tiểu Cần';
            this.refiningVungDua = true;
            try {
                const { data } = await api.post('/satellite-ai/refine-vung-dua', {
                    commune: communeName,
                    zoom: this.form.zoom,
                });
                this.notice = { type: 'success', message: data?.message || 'Đã khởi chạy tinh chỉnh Vùng dừa (FastSAM-x).' };
                this.detectStatus.status = 'running';
                this.startPolling();
                await this.pollDetectStatus();
            } catch (err) {
                this.notice = { type: 'error', message: err?.response?.data?.message || 'Lỗi khởi chạy tinh chỉnh Vùng dừa.' };
            } finally {
                this.refiningVungDua = false;
            }
        },

        async handleSyncRelease() {
            this.syncingRelease = true;
            try {
                const { data } = await api.post('/satellite-ai/sync-release', {
                    ward_code: this.form.ward_code,
                    layers: this.form.layers,
                });
                this.notice = { type: 'success', message: data?.message || 'Đồng bộ Release thành công.' };
                await this.loadSummary();
            } catch (err) {
                this.notice = { type: 'error', message: err?.response?.data?.message || 'Lỗi đồng bộ Release.' };
            } finally {
                this.syncingRelease = false;
            }
        },

        async handleClearCache() {
            this.clearingCache = true;
            try {
                const { data } = await api.post('/satellite-ai/tiles/clear-cache');
                this.notice = { type: 'success', message: data?.message || 'Đã xóa cache tile & Cache Index.' };
            } catch (err) {
                this.notice = { type: 'error', message: err?.response?.data?.message || 'Lỗi xóa cache.' };
            } finally {
                this.clearingCache = false;
            }
        },
    },
};
</script>

<style scoped>
.satellite-log-panel {
    border-color: #e2e8f0 !important;
}

.satellite-log-box {
    background: #ffffff !important;
    color: #1e293b !important;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 12px 14px;
    font-size: 12.5px;
    line-height: 1.6;
    max-height: 220px;
    overflow-y: auto;
    white-space: pre-wrap;
    word-break: break-word;
    font-family: Consolas, Monaco, 'Courier New', monospace;
}
</style>
