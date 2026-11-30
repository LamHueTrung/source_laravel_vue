<template>
    <div class="base-page">
        <div class="base-page-header">
            <div>
                <h1 class="base-page-title">{{ t('menu.security') }}</h1>
                <p class="base-page-subtitle">Theo dõi nhật ký thao tác hệ thống và lịch sử đăng nhập, cảnh báo khóa tài khoản</p>
            </div>
            <v-btn variant="tonal" color="primary" prepend-icon="mdi-refresh" :loading="loading" @click="loadAll">
                Làm mới
            </v-btn>
        </div>

        <v-row class="mb-4">
            <v-col cols="12" sm="6" md="3">
                <v-card rounded="lg" elevation="1" class="pa-4">
                    <div class="text-caption text-medium-emphasis">Thao tác hệ thống (7 ngày)</div>
                    <div class="text-h4 font-weight-bold text-primary mt-1">{{ summary.audit_logs_7d }}</div>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card rounded="lg" elevation="1" class="pa-4">
                    <div class="text-caption text-medium-emphasis">Đăng nhập thành công (7 ngày)</div>
                    <div class="text-h4 font-weight-bold text-success mt-1">{{ summary.login_success_7d }}</div>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card rounded="lg" elevation="1" class="pa-4">
                    <div class="text-caption text-medium-emphasis">Đăng nhập thất bại (7 ngày)</div>
                    <div class="text-h4 font-weight-bold text-warning mt-1">{{ summary.login_failed_7d }}</div>
                </v-card>
            </v-col>
            <v-col cols="12" sm="6" md="3">
                <v-card rounded="lg" elevation="1" class="pa-4">
                    <div class="text-caption text-medium-emphasis">Tài khoản bị khóa (7 ngày)</div>
                    <div class="text-h4 font-weight-bold text-error mt-1">{{ summary.login_locked_7d }}</div>
                </v-card>
            </v-col>
        </v-row>

        <v-card rounded="lg" elevation="1">
            <v-tabs v-model="tab" color="primary" class="border-b px-4">
                <v-tab value="audit" prepend-icon="mdi-history">Nhật ký thao tác</v-tab>
                <v-tab value="login" prepend-icon="mdi-shield-account-outline">Nhật ký đăng nhập</v-tab>
            </v-tabs>

            <v-window v-model="tab">
                <!-- Tab 1: Nhật ký thao tác -->
                <v-window-item value="audit">
                    <div class="pa-4">
                        <div class="d-flex flex-wrap align-center ga-3 mb-4">
                            <v-text-field
                                v-model="auditFilter.search"
                                placeholder="Tìm theo tài khoản, hành động, IP..."
                                prepend-inner-icon="mdi-magnify"
                                density="compact"
                                variant="outlined"
                                hide-details
                                clearable
                                style="min-width: 240px; max-width: 320px"
                                @keyup.enter="loadAuditLogs(1)"
                                @click:clear="loadAuditLogs(1)"
                            />
                            <v-select
                                v-model="auditFilter.module"
                                :items="moduleOptions"
                                item-title="title"
                                item-value="value"
                                placeholder="Tất cả phân hệ (Module)"
                                density="compact"
                                variant="outlined"
                                hide-details
                                clearable
                                style="min-width: 220px; max-width: 260px"
                                @update:model-value="loadAuditLogs(1)"
                            />
                            <v-btn color="primary" variant="tonal" prepend-icon="mdi-magnify" @click="loadAuditLogs(1)">
                                Tìm kiếm
                            </v-btn>
                        </div>

                        <v-data-table
                            :headers="auditHeaders"
                            :items="auditLogs"
                            :loading="loadingAudit"
                            item-value="id"
                            density="comfortable"
                        >
                            <template #item.created_at="{ item }">
                                {{ formatDateTime(item.created_at) }}
                            </template>
                            <template #item.module="{ item }">
                                <v-chip size="x-small" color="secondary" variant="tonal">
                                    {{ getModuleLabel(item.module) }}
                                </v-chip>
                            </template>
                            <template #item.action="{ item }">
                                <v-chip size="x-small" color="primary" variant="tonal">{{ item.action }}</v-chip>
                            </template>
                            <template #item.actions="{ item }">
                                <v-btn
                                    icon="mdi-eye-outline"
                                    size="small"
                                    variant="text"
                                    color="primary"
                                    title="Xem chi tiết"
                                    @click="openAuditDetail(item)"
                                />
                            </template>
                        </v-data-table>
                    </div>
                </v-window-item>

                <!-- Tab 2: Nhật ký đăng nhập -->
                <v-window-item value="login">
                    <div class="pa-4">
                        <div class="d-flex flex-wrap align-center ga-3 mb-4">
                            <v-select
                                v-model="loginFilter.status"
                                :items="loginStatusOptions"
                                item-title="title"
                                item-value="value"
                                placeholder="Tất cả trạng thái"
                                density="compact"
                                variant="outlined"
                                hide-details
                                clearable
                                style="max-width: 240px"
                                @update:model-value="loadLoginLogs(1)"
                            />
                            <v-btn color="primary" variant="tonal" prepend-icon="mdi-magnify" @click="loadLoginLogs(1)">
                                Tìm kiếm
                            </v-btn>
                        </div>

                        <v-data-table
                            :headers="loginHeaders"
                            :items="loginLogs"
                            :loading="loadingLogin"
                            item-value="id"
                            density="comfortable"
                        >
                            <template #item.created_at="{ item }">
                                {{ formatDateTime(item.created_at) }}
                            </template>
                            <template #item.status="{ item }">
                                <v-chip
                                    size="x-small"
                                    :color="item.status === 'success' ? 'success' : item.status === 'locked' ? 'warning' : 'error'"
                                    variant="tonal"
                                >
                                    {{ item.status }}
                                </v-chip>
                            </template>
                            <template #item.failure_reason="{ item }">
                                {{ item.failure_reason || '—' }}
                            </template>
                        </v-data-table>
                    </div>
                </v-window-item>
            </v-window>
        </v-card>

        <!-- Dialog Xem chi tiết nhật ký thao tác -->
        <v-dialog v-model="detailDialog" max-width="820">
            <v-card v-if="selectedAudit" rounded="lg">
                <v-card-title class="d-flex align-center justify-space-between pa-4 border-b">
                    <div class="d-flex align-center ga-2">
                        <v-icon icon="mdi-history" color="primary" />
                        <span class="text-subtitle-1 font-weight-bold">Chi tiết nhật ký thao tác #{{ selectedAudit.id }}</span>
                    </div>
                    <v-btn icon="mdi-close" size="small" variant="text" @click="detailDialog = false" />
                </v-card-title>

                <v-card-text class="pa-5">
                    <v-row dense class="mb-4">
                        <v-col cols="12" sm="6">
                            <div class="text-caption text-medium-emphasis">Thời gian</div>
                            <div class="text-body-2">{{ formatDateTime(selectedAudit.created_at) }}</div>
                        </v-col>
                        <v-col cols="12" sm="6">
                            <div class="text-caption text-medium-emphasis">Tài khoản thực hiện</div>
                            <div class="text-body-2">{{ selectedAudit.username || '—' }}</div>
                        </v-col>
                        <v-col cols="12" sm="6">
                            <div class="text-caption text-medium-emphasis">Phân hệ / Hành động</div>
                            <div class="d-flex align-center ga-2 mt-1">
                                <v-chip size="x-small" color="secondary" variant="tonal">{{ getModuleLabel(selectedAudit.module) }}</v-chip>
                                <v-chip size="x-small" color="primary" variant="tonal">{{ selectedAudit.action }}</v-chip>
                            </div>
                        </v-col>
                        <v-col cols="12" sm="6">
                            <div class="text-caption text-medium-emphasis">Địa chỉ IP</div>
                            <div class="text-body-2">{{ selectedAudit.ip_address || '—' }}</div>
                        </v-col>
                        <v-col v-if="selectedAudit.target_type" cols="12" sm="6">
                            <div class="text-caption text-medium-emphasis">Đối tượng tác động</div>
                            <div class="text-body-2">{{ selectedAudit.target_type }} (ID: {{ selectedAudit.target_id ?? '—' }})</div>
                        </v-col>
                        <v-col v-if="selectedAudit.user_agent" cols="12">
                            <div class="text-caption text-medium-emphasis">Trình duyệt / Thiết bị</div>
                            <div class="text-caption text-medium-emphasis">{{ selectedAudit.user_agent }}</div>
                        </v-col>
                    </v-row>

                    <v-divider class="mb-4" />

                    <v-row>
                        <v-col cols="12" md="6">
                            <div class="text-caption text-medium-emphasis mb-1">Dữ liệu trước thay đổi (Old)</div>
                            <pre class="audit-json-box">{{ formatJson(selectedAudit.old_values) }}</pre>
                        </v-col>
                        <v-col cols="12" md="6">
                            <div class="text-caption text-medium-emphasis mb-1">Dữ liệu sau thay đổi (New)</div>
                            <pre class="audit-json-box">{{ formatJson(selectedAudit.new_values) }}</pre>
                        </v-col>
                    </v-row>
                </v-card-text>

                <v-card-actions class="justify-end pa-4 border-t">
                    <v-btn color="primary" variant="tonal" @click="detailDialog = false">Đóng</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import dayjs from 'dayjs';
import api from '@/plugins/axios';
import { showRequestError } from '@/utils/swal';

const { t } = useI18n();
const tab = ref('audit');
const loading = ref(false);
const loadingAudit = ref(false);
const loadingLogin = ref(false);

const summary = ref({ audit_logs_7d: 0, login_success_7d: 0, login_failed_7d: 0, login_locked_7d: 0 });
const auditLogs = ref([]);
const loginLogs = ref([]);
const moduleOptions = ref([
    { title: 'Xác thực (auth)', value: 'auth' },
    { title: 'Quản lý tài khoản (users)', value: 'users' },
    { title: 'Phân quyền động (roles)', value: 'roles' },
    { title: 'Quản lý Module (modules)', value: 'modules' },
    { title: 'Quản lý Action (actions)', value: 'actions' },
    { title: 'Cấu hình hệ thống (system)', value: 'system' },
    { title: 'Đồng bộ TXNG (txng)', value: 'txng' },
]);

const auditFilter = reactive({ search: '', module: null });
const loginFilter = reactive({ status: null });

const detailDialog = ref(false);
const selectedAudit = ref(null);

const loginStatusOptions = [
    { title: 'Thành công (success)', value: 'success' },
    { title: 'Thất bại (failed)', value: 'failed' },
    { title: 'Bị khóa (locked)', value: 'locked' },
];

const auditHeaders = [
    { title: 'Thời gian', key: 'created_at', width: 170 },
    { title: 'Tài khoản', key: 'username', minWidth: 150 },
    { title: 'Phân hệ', key: 'module', minWidth: 160 },
    { title: 'Hành động', key: 'action', minWidth: 150 },
    { title: 'Địa chỉ IP', key: 'ip_address', width: 140 },
    { title: 'Chi tiết', key: 'actions', sortable: false, align: 'end', width: 100 },
];

const loginHeaders = [
    { title: 'Thời gian', key: 'created_at', width: 170 },
    { title: 'Tài khoản / Email', key: 'username', minWidth: 200 },
    { title: 'Trạng thái', key: 'status', width: 140 },
    { title: 'Địa chỉ IP', key: 'ip_address', width: 140 },
    { title: 'Lý do', key: 'failure_reason', minWidth: 220 },
];

function formatDateTime(val) {
    if (!val) return '—';
    const d = dayjs(val);
    return d.isValid() ? d.format('HH:mm:ss DD/MM/YYYY') : val;
}

function getModuleLabel(code) {
    const found = moduleOptions.value.find((m) => m.value === code);
    return found ? found.title : code || '—';
}

function formatJson(val) {
    if (val === null || val === undefined || val === '') return 'Không có dữ liệu';
    try {
        const obj = typeof val === 'string' ? JSON.parse(val) : val;
        return JSON.stringify(obj, null, 2);
    } catch {
        return String(val);
    }
}

function openAuditDetail(item) {
    selectedAudit.value = item;
    detailDialog.value = true;
}

async function loadModules() {
    try {
        const { data } = await api.get('/modules', { params: { per_page: 100 } });
        const list = data.data || [];
        const existing = new Map(moduleOptions.value.map((m) => [m.value, m]));
        for (const m of list) {
            if (m.code && !existing.has(m.code)) {
                existing.set(m.code, { title: `${m.name_vi} (${m.code})`, value: m.code });
            }
        }
        moduleOptions.value = [...existing.values()];
    } catch {
        // Fallback giữ danh sách mặc định
    }
}

async function loadAuditLogs(page = 1) {
    loadingAudit.value = true;
    try {
        const { data } = await api.get('/security/audit-logs', {
            params: {
                page,
                per_page: 50,
                module: auditFilter.module || undefined,
                search: auditFilter.search || undefined,
            },
        });
        auditLogs.value = data.data || [];
    } catch (e) {
        showRequestError(e, 'Tải dữ liệu thất bại', 'Không thể tải nhật ký thao tác.');
    } finally {
        loadingAudit.value = false;
    }
}

async function loadLoginLogs(page = 1) {
    loadingLogin.value = true;
    try {
        const { data } = await api.get('/security/login-logs', {
            params: { page, per_page: 50, status: loginFilter.status || undefined },
        });
        loginLogs.value = data.data || [];
    } catch (e) {
        showRequestError(e, 'Tải dữ liệu thất bại', 'Không thể tải nhật ký đăng nhập.');
    } finally {
        loadingLogin.value = false;
    }
}

async function loadAll() {
    loading.value = true;
    try {
        const [sumRes] = await Promise.all([
            api.get('/security/summary'),
            loadModules(),
            loadAuditLogs(1),
            loadLoginLogs(1),
        ]);
        summary.value = sumRes.data.data || summary.value;
    } catch (e) {
        showRequestError(e, 'Tải dữ liệu thất bại', 'Không thể tải tổng quan an toàn thông tin.');
    } finally {
        loading.value = false;
    }
}

onMounted(loadAll);
</script>

<style scoped>
.audit-json-box {
    background: #f4f8ff;
    border: 1px solid #dbe6f7;
    border-radius: 10px;
    padding: 12px;
    font-size: 12px;
    max-height: 260px;
    overflow: auto;
    white-space: pre-wrap;
    word-break: break-word;
    margin: 0;
}
</style>
