<template>
    <div>
        <div class="d-flex align-center justify-space-between mb-4 flex-wrap ga-2">
            <div>
                <div class="text-h6 font-weight-bold">Mapping Studio & Chạy thử (Dry-run)</div>
                <div class="text-caption text-medium-emphasis">Ánh xạ trường nguồn sang mẫu XML, áp dụng chuẩn hóa & xem trước kết quả XML trước khi đồng bộ</div>
            </div>
            <div class="d-flex ga-2">
                <v-btn variant="tonal" color="primary" prepend-icon="mdi-plus" @click="createNew">Hồ sơ mới</v-btn>
                <v-btn v-if="activeProfile?.id" color="secondary" prepend-icon="mdi-play-circle-outline" :loading="runningDry" @click="runDryRun">
                    Chạy thử (Dry-run)
                </v-btn>
                <v-btn v-if="activeProfile?.id" color="primary" prepend-icon="mdi-cloud-upload-outline" :loading="syncing" @click="runSync">
                    Đồng bộ ngay
                </v-btn>
            </div>
        </div>

        <v-row>
            <!-- Cột trái: Cấu hình Mapping -->
            <v-col cols="12" lg="7">
                <v-card class="pa-5" style="border-color: #D1E7D8;">
                    <v-select
                        v-model="selectedId"
                        :items="profiles"
                        item-title="name"
                        item-value="id"
                        label="Chọn Hồ sơ Mapping"
                        class="mb-4"
                        @update:model-value="selectProfile"
                    />

                    <v-row dense class="mb-3">
                        <v-col cols="12"><v-text-field v-model="form.name" label="Tên hồ sơ Mapping *" /></v-col>
                        <v-col cols="12" sm="4">
                            <v-select v-model="form.connection_id" :items="connections" item-title="name" item-value="id" label="Kết nối M-VAN *" />
                        </v-col>
                        <v-col cols="12" sm="4">
                            <v-select v-model="form.data_source_id" :items="sources" item-title="name" item-value="id" label="Nguồn dữ liệu *" />
                        </v-col>
                        <v-col cols="12" sm="4">
                            <v-select v-model="form.message_template_id" :items="templates" item-title="name" item-value="id" label="Mẫu XML *" />
                        </v-col>
                        <v-col cols="12" sm="6">
                            <v-text-field v-model="form.key_field" label="Cột khóa chính nguồn (VD: ma_ho, id) *" />
                        </v-col>
                    </v-row>

                    <div class="d-flex align-center justify-space-between mb-2">
                        <div class="text-subtitle-2 font-weight-bold">Bảng ánh xạ trường (Source → XML Variable)</div>
                        <v-btn size="x-small" variant="tonal" color="primary" prepend-icon="mdi-plus" @click="addRow">Thêm dòng</v-btn>
                    </div>

                    <v-table density="compact" class="border rounded-lg mb-4">
                        <thead>
                            <tr class="bg-surface-variant">
                                <th>Cột nguồn</th>
                                <th>Biến XML đích</th>
                                <th>Hàm chuẩn hóa</th>
                                <th>Tham số</th>
                                <th class="text-center">Bắt buộc</th>
                                <th />
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, i) in form.field_mappings" :key="i">
                                <td><v-text-field v-model="row.source" density="compact" variant="plain" placeholder="ten_cot" /></td>
                                <td><v-text-field v-model="row.target" density="compact" variant="plain" placeholder="bien_xml" /></td>
                                <td>
                                    <v-select v-model="row.transform" :items="transformOptions" density="compact" variant="plain" />
                                </td>
                                <td><v-text-field v-model="row.transform_arg" density="compact" variant="plain" placeholder="LOAI_CAY / 365" /></td>
                                <td class="text-center"><v-checkbox-btn v-model="row.required" color="primary" /></td>
                                <td><v-btn icon="mdi-close" size="x-small" variant="text" color="error" @click="form.field_mappings.splice(i, 1)" /></td>
                            </tr>
                        </tbody>
                    </v-table>

                    <div class="text-right">
                        <v-btn color="primary" prepend-icon="mdi-content-save" :loading="saving" @click="save">Lưu hồ sơ Mapping</v-btn>
                    </div>
                </v-card>
            </v-col>

            <!-- Cột phải: Xem trước Dry-run & XML -->
            <v-col cols="12" lg="5">
                <v-card class="pa-5 h-100" style="border-color: #D1E7D8;">
                    <div class="d-flex align-center justify-space-between mb-3">
                        <div class="text-subtitle-1 font-weight-bold">Xem trước Dry-run & XML</div>
                        <v-chip v-if="dryResult" color="primary" variant="tonal" size="small">
                            Đạt {{ dryResult.sendable_count }}/{{ dryResult.total_sampled }} mẫu
                        </v-chip>
                    </div>

                    <div v-if="!dryResult" class="text-center py-12 text-medium-emphasis">
                        <v-icon icon="mdi-file-xml-box" size="48" color="primary" class="mb-2" />
                        <div class="text-body-2">Bấm <strong>Chạy thử (Dry-run)</strong> để kiểm tra mapping, chuyển tọa độ VN-2000 và xem XML sinh ra.</div>
                    </div>

                    <div v-else>
                        <v-expansion-panels variant="accordion">
                            <v-expansion-panel v-for="(item, idx) in dryResult.items" :key="idx">
                                <v-expansion-panel-title>
                                    <div class="d-flex align-center ga-2">
                                        <v-icon :icon="item.sendable ? 'mdi-check-circle' : 'mdi-alert-circle'" :color="item.sendable ? 'success' : 'error'" size="18" />
                                        <span class="font-weight-medium">Bản ghi: {{ item.entity_key || `#${idx + 1}` }}</span>
                                    </div>
                                </v-expansion-panel-title>
                                <v-expansion-panel-text>
                                    <v-alert v-if="item.errors?.length" type="error" variant="tonal" density="compact" class="mb-2">
                                        <div v-for="(e, ei) in item.errors" :key="ei">{{ e.message }}</div>
                                    </v-alert>
                                    <pre class="pa-3 rounded-lg bg-surface-variant text-caption overflow-auto" style="max-height: 300px; font-family: 'Fira Code', monospace;">{{ item.xml }}</pre>
                                </v-expansion-panel-text>
                            </v-expansion-panel>
                        </v-expansion-panels>
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <v-snackbar v-model="snack.show" :color="snack.color">{{ snack.text }}</v-snackbar>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { txngService } from '@/services/txng.service';

const profiles = ref([]);
const connections = ref([]);
const sources = ref([]);
const templates = ref([]);
const selectedId = ref(null);
const dryResult = ref(null);
const saving = ref(false);
const runningDry = ref(false);
const syncing = ref(false);
const snack = ref({ show: false, text: '', color: 'success' });

const transformOptions = [
    'none', 'trim', 'uppercase', 'normalize_phone', 'normalize_cccd',
    'date_ymd', 'date_dmy', 'multiply', 'dictionary_lookup',
    'wgs84_to_vn2000_x', 'wgs84_to_vn2000_y',
];

const defaultForm = () => ({
    name: '',
    connection_id: connections.value[0]?.id || null,
    data_source_id: sources.value[0]?.id || null,
    message_template_id: templates.value[0]?.id || null,
    key_field: 'id',
    field_mappings: [{ source: '', target: '', transform: 'trim', transform_arg: '', required: true }],
    is_active: true,
});
const form = ref(defaultForm());
const activeProfile = computed(() => profiles.value.find((p) => p.id === selectedId.value) || null);

async function loadAll() {
    const [p, c, s, t] = await Promise.all([
        txngService.listMappings(),
        txngService.listConnections(),
        txngService.listDataSources(),
        txngService.listTemplates(),
    ]);
    profiles.value = p.data.data || [];
    connections.value = c.data.data || [];
    sources.value = s.data.data || [];
    templates.value = t.data.data || [];

    if (profiles.value.length && !selectedId.value) {
        selectedId.value = profiles.value[0].id;
        selectProfile(selectedId.value);
    }
}

function selectProfile(id) {
    const found = profiles.value.find((p) => p.id === id);
    if (!found) return;
    form.value = {
        name: found.name,
        connection_id: found.connection_id,
        data_source_id: found.data_source_id,
        message_template_id: found.message_template_id,
        key_field: found.key_field,
        field_mappings: JSON.parse(JSON.stringify(found.field_mappings || [])),
        is_active: found.is_active,
    };
    dryResult.value = null;
}

function createNew() {
    selectedId.value = null;
    form.value = defaultForm();
    dryResult.value = null;
}

function addRow() {
    form.value.field_mappings.push({ source: '', target: '', transform: 'none', transform_arg: '', required: false });
}

async function save() {
    saving.value = true;
    try {
        if (selectedId.value) {
            await txngService.updateMapping(selectedId.value, form.value);
        } else {
            const { data } = await txngService.createMapping(form.value);
            selectedId.value = data.data?.id;
        }
        snack.value = { show: true, text: 'Đã lưu hồ sơ Mapping.', color: 'success' };
        await loadAll();
    } catch (e) {
        snack.value = { show: true, text: e.response?.data?.message || 'Lỗi lưu Mapping', color: 'error' };
    } finally {
        saving.value = false;
    }
}

async function runDryRun() {
    runningDry.value = true;
    try {
        const { data } = await txngService.dryRun(selectedId.value, 5);
        dryResult.value = data;
    } catch (e) {
        snack.value = { show: true, text: e.response?.data?.message || 'Chạy thử thất bại', color: 'error' };
    } finally {
        runningDry.value = false;
    }
}

async function runSync() {
    syncing.value = true;
    try {
        const { data } = await txngService.triggerSync(selectedId.value, { limit: 50 });
        snack.value = {
            show: true,
            text: data.ok ? `Hoàn tất: gửi ${data.sent}, bỏ qua ${data.skipped}, lỗi ${data.failed}.` : data.message,
            color: data.ok ? 'success' : 'error',
        };
    } finally {
        syncing.value = false;
    }
}

onMounted(loadAll);
</script>
