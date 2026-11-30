<template>
    <div>
        <div class="d-flex align-center justify-space-between mb-4">
            <div>
                <div class="text-h6 font-weight-bold">Quản lý Nguồn dữ liệu (Data Sources)</div>
                <div class="text-caption text-medium-emphasis">Kết nối linh hoạt Database ngoài, REST API hoặc File CSV/JSON mẫu</div>
            </div>
            <v-btn color="primary" prepend-icon="mdi-plus" @click="openDialog()">Thêm nguồn dữ liệu</v-btn>
        </div>

        <v-row>
            <v-col v-for="src in items" :key="src.id" cols="12" md="6">
                <v-card class="pa-5" style="border-color: #D1E7D8;">
                    <div class="d-flex align-center justify-space-between mb-2">
                        <div class="text-subtitle-1 font-weight-bold">{{ src.name }}</div>
                        <v-chip color="primary" variant="tonal" size="small" class="text-uppercase">{{ src.driver }}</v-chip>
                    </div>
                    <div class="text-caption text-medium-emphasis mb-2">{{ src.description || src.query_or_endpoint }}</div>

                    <div v-if="src.sample_schema?.length" class="mb-3">
                        <div class="text-caption font-weight-bold mb-1">Các cột đã dò ({{ src.sample_schema.length }}):</div>
                        <div class="d-flex flex-wrap ga-1">
                            <v-chip v-for="col in src.sample_schema.slice(0, 10)" :key="col" size="x-small" variant="outlined" color="secondary">
                                {{ col }}
                            </v-chip>
                        </div>
                    </div>

                    <div class="d-flex ga-2">
                        <v-btn size="small" color="primary" prepend-icon="mdi-database-search" :loading="testingId === src.id" @click="testSource(src)">
                            Kiểm tra & Dò cột
                        </v-btn>
                        <v-btn size="small" variant="text" prepend-icon="mdi-pencil" @click="openDialog(src)">Sửa</v-btn>
                        <v-btn size="small" variant="text" color="error" prepend-icon="mdi-delete" @click="remove(src)">Xóa</v-btn>
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <!-- Test Result Dialog -->
        <v-dialog v-model="testDialog" max-width="820">
            <v-card class="pa-5">
                <div class="text-subtitle-1 font-weight-bold mb-2">Kết quả Dò nguồn dữ liệu</div>
                <v-alert :type="testResult?.ok ? 'success' : 'error'" variant="tonal" class="mb-3">
                    {{ testResult?.message }}
                </v-alert>
                <pre v-if="testResult?.sample?.length" class="pa-3 rounded-lg bg-surface-variant text-caption overflow-auto" style="max-height: 360px; font-family: 'Fira Code', monospace;">{{ JSON.stringify(testResult.sample, null, 2) }}</pre>
                <div class="text-right mt-3"><v-btn color="primary" @click="testDialog = false">Đóng</v-btn></div>
            </v-card>
        </v-dialog>

        <!-- Create/Edit Dialog -->
        <v-dialog v-model="dialog" max-width="640">
            <v-card class="pa-5">
                <div class="text-subtitle-1 font-weight-bold mb-4">{{ editingId ? 'Cập nhật nguồn dữ liệu' : 'Thêm nguồn dữ liệu mới' }}</div>
                <v-row dense>
                    <v-col cols="12" sm="8"><v-text-field v-model="form.name" label="Tên nguồn dữ liệu *" /></v-col>
                    <v-col cols="12" sm="4"><v-select v-model="form.driver" :items="['database', 'api', 'excel']" label="Loại nguồn *" /></v-col>

                    <template v-if="form.driver === 'database'">
                        <v-col cols="12" sm="4"><v-select v-model="form.config.db_type" :items="['mysql', 'pgsql', 'sqlsrv']" label="Hệ QTCSDL" /></v-col>
                        <v-col cols="12" sm="5"><v-text-field v-model="form.config.host" label="Host" /></v-col>
                        <v-col cols="12" sm="3"><v-text-field v-model="form.config.port" label="Port" /></v-col>
                        <v-col cols="12" sm="4"><v-text-field v-model="form.config.database" label="Database" /></v-col>
                        <v-col cols="12" sm="4"><v-text-field v-model="form.config.username" label="Username" /></v-col>
                        <v-col cols="12" sm="4"><v-text-field v-model="form.config.password" type="password" label="Password" /></v-col>
                        <v-col cols="12"><v-textarea v-model="form.query_or_endpoint" rows="3" label="Tên bảng hoặc câu SELECT (chỉ đọc)" /></v-col>
                    </template>

                    <template v-else-if="form.driver === 'api'">
                        <v-col cols="12"><v-text-field v-model="form.query_or_endpoint" label="URL Endpoint REST API *" /></v-col>
                        <v-col cols="12" sm="6"><v-text-field v-model="form.config.bearer_token" label="Bearer Token (tùy chọn)" /></v-col>
                        <v-col cols="12" sm="6"><v-text-field v-model="form.config.data_path" label="JSON Data Path (VD: data)" /></v-col>
                    </template>

                    <template v-else>
                        <v-col cols="12"><v-text-field v-model="form.query_or_endpoint" label="Đường dẫn file CSV/JSON trong storage/app/private/" /></v-col>
                    </template>

                    <v-col cols="12"><v-text-field v-model="form.description" label="Mô tả" /></v-col>
                </v-row>
                <div class="d-flex justify-end ga-2 mt-4">
                    <v-btn variant="text" @click="dialog = false">Hủy</v-btn>
                    <v-btn color="primary" :loading="saving" @click="save">Lưu nguồn</v-btn>
                </div>
            </v-card>
        </v-dialog>

        <v-snackbar v-model="snack.show" :color="snack.color">{{ snack.text }}</v-snackbar>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { txngService } from '@/services/txng.service';

const items = ref([]);
const dialog = ref(false);
const testDialog = ref(false);
const testResult = ref(null);
const testingId = ref(null);
const saving = ref(false);
const editingId = ref(null);
const snack = ref({ show: false, text: '', color: 'success' });

const defaultForm = () => ({
    name: '',
    driver: 'database',
    query_or_endpoint: '',
    description: '',
    config: { db_type: 'mysql', host: '127.0.0.1', port: 3306, database: '', username: '', password: '', bearer_token: '', data_path: 'data' },
    is_active: true,
});
const form = ref(defaultForm());

async function load() {
    const { data } = await txngService.listDataSources();
    items.value = data.data || [];
}

function openDialog(src = null) {
    editingId.value = src?.id || null;
    form.value = src ? { ...defaultForm(), ...src, config: defaultForm().config } : defaultForm();
    dialog.value = true;
}

async function save() {
    saving.value = true;
    try {
        if (editingId.value) {
            await txngService.updateDataSource(editingId.value, form.value);
        } else {
            await txngService.createDataSource(form.value);
        }
        dialog.value = false;
        snack.value = { show: true, text: 'Đã lưu nguồn dữ liệu.', color: 'success' };
        await load();
    } catch (e) {
        snack.value = { show: true, text: e.response?.data?.message || 'Lỗi lưu nguồn', color: 'error' };
    } finally {
        saving.value = false;
    }
}

async function testSource(src) {
    testingId.value = src.id;
    try {
        const { data } = await txngService.testDataSource(src.id);
        testResult.value = data;
        testDialog.value = true;
        await load();
    } finally {
        testingId.value = null;
    }
}

async function remove(src) {
    await txngService.deleteDataSource(src.id);
    await load();
}

onMounted(load);
</script>
