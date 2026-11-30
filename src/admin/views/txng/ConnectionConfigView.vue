<template>
    <div>
        <div class="d-flex align-center justify-space-between mb-4">
            <div>
                <div class="text-h6 font-weight-bold">Hồ sơ Kết nối M-VAN & Tham số Địa phương</div>
                <div class="text-caption text-medium-emphasis">Quản lý Key ID, cặp khóa RSA-2048, kinh tuyến trục VN-2000 và kiểm tra kết nối</div>
            </div>
            <v-btn color="primary" prepend-icon="mdi-plus" @click="openDialog()">Thêm hồ sơ kết nối</v-btn>
        </div>

        <v-row>
            <v-col v-for="conn in items" :key="conn.id" cols="12" lg="6">
                <v-card class="pa-5" style="border-color: #D1E7D8;">
                    <div class="d-flex align-center justify-space-between mb-3">
                        <div>
                            <div class="text-subtitle-1 font-weight-bold">{{ conn.name }}</div>
                            <div class="text-caption text-medium-emphasis">
                                {{ conn.province_name }} (Mã {{ conn.province_code }}) · VN-2000 trục {{ conn.vn2000_meridian }}°
                            </div>
                        </div>
                        <v-chip :color="conn.environment === 'prod' ? 'error' : 'primary'" size="small" variant="tonal">
                            {{ conn.environment.toUpperCase() }}
                        </v-chip>
                    </div>

                    <v-list density="compact" class="bg-surface-variant rounded-lg pa-2 mb-3">
                        <v-list-item title="Gateway URL" :subtitle="conn.base_url" />
                        <v-list-item title="X-Key-Id" :subtitle="conn.key_id || 'Chưa khai báo'" />
                        <v-list-item title="MST đơn vị kết nối" :subtitle="conn.sender_tax_code || 'Chưa khai báo'" />
                        <v-list-item title="Khóa ký số RSA-2048" :subtitle="conn.has_public_key ? 'Đã sinh cặp khóa' : 'Chưa tạo khóa'" />
                    </v-list>

                    <div class="d-flex flex-wrap ga-2">
                        <v-btn size="small" color="primary" prepend-icon="mdi-lan-check" :loading="pingingId === conn.id" @click="handlePing(conn)">
                            Kiểm tra kết nối
                        </v-btn>
                        <v-btn size="small" variant="tonal" color="secondary" prepend-icon="mdi-key-plus" @click="handleKeygen(conn)">
                            {{ conn.has_public_key ? 'Tạo lại khóa RSA' : 'Sinh khóa RSA' }}
                        </v-btn>
                        <v-btn v-if="conn.has_public_key" size="small" variant="outlined" color="primary" prepend-icon="mdi-content-copy" @click="copyPublicKey(conn.public_key_pem)">
                            Copy Public Key
                        </v-btn>
                        <v-btn size="small" variant="text" prepend-icon="mdi-pencil" @click="openDialog(conn)">Sửa</v-btn>
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <!-- Ping Result Dialog -->
        <v-dialog v-model="pingDialog" max-width="560">
            <v-card class="pa-5">
                <div class="text-subtitle-1 font-weight-bold mb-3">Kết quả Kiểm tra kết nối M-VAN</div>
                <v-list density="compact">
                    <v-list-item v-for="s in pingSteps" :key="s.step">
                        <template #prepend>
                            <v-icon :icon="s.ok ? 'mdi-check-circle' : 'mdi-close-circle'" :color="s.ok ? 'success' : 'error'" />
                        </template>
                        <v-list-item-title class="font-weight-medium">{{ s.label }}</v-list-item-title>
                        <v-list-item-subtitle>{{ s.message }}</v-list-item-subtitle>
                    </v-list-item>
                </v-list>
                <div class="text-right mt-3">
                    <v-btn color="primary" @click="pingDialog = false">Đóng</v-btn>
                </div>
            </v-card>
        </v-dialog>

        <!-- Create/Edit Dialog -->
        <v-dialog v-model="dialog" max-width="680">
            <v-card class="pa-5">
                <div class="text-subtitle-1 font-weight-bold mb-4">{{ editingId ? 'Cập nhật kết nối' : 'Thêm hồ sơ kết nối M-VAN' }}</div>
                <v-row dense>
                    <v-col cols="12" sm="8"><v-text-field v-model="form.name" label="Tên hồ sơ kết nối *" /></v-col>
                    <v-col cols="12" sm="4">
                        <v-select v-model="form.environment" :items="['uat', 'prod']" label="Môi trường *" />
                    </v-col>
                    <v-col cols="12" sm="4"><v-text-field v-model="form.province_code" label="Mã tỉnh (VD: 87)" /></v-col>
                    <v-col cols="12" sm="4"><v-text-field v-model="form.province_name" label="Tên tỉnh (VD: Đồng Tháp)" /></v-col>
                    <v-col cols="12" sm="4">
                        <v-text-field v-model.number="form.vn2000_meridian" type="number" step="0.25" label="Kinh tuyến trục VN-2000" hint="Đồng Tháp: 105.0 | Đắk Lắk: 108.5" persistent-hint />
                    </v-col>
                    <v-col cols="12"><v-text-field v-model="form.base_url" label="M-VAN Base URL *" /></v-col>
                    <v-col cols="12" sm="6"><v-text-field v-model="form.key_id" label="X-Key-Id (do M-VAN cấp)" /></v-col>
                    <v-col cols="12" sm="6"><v-text-field v-model="form.sender_tax_code" label="MST đơn vị kết nối" /></v-col>
                    <v-col cols="12"><v-text-field v-model="form.sender_name" label="Tên đơn vị kết nối" /></v-col>
                    <v-col cols="12" sm="6"><v-text-field v-model="form.callback_username" label="Callback Basic Auth User" /></v-col>
                    <v-col cols="12" sm="6"><v-text-field v-model="form.callback_password" type="password" label="Callback Basic Auth Password" /></v-col>
                </v-row>
                <div class="d-flex justify-end ga-2 mt-4">
                    <v-btn variant="text" @click="dialog = false">Hủy</v-btn>
                    <v-btn color="primary" :loading="saving" @click="save">Lưu cấu hình</v-btn>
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
const pingDialog = ref(false);
const pingSteps = ref([]);
const pingingId = ref(null);
const saving = ref(false);
const editingId = ref(null);
const snack = ref({ show: false, text: '', color: 'success' });

const defaultForm = () => ({
    name: 'Kết nối M-VAN UAT — Tỉnh Đồng Tháp',
    province_code: '87',
    province_name: 'Đồng Tháp',
    environment: 'uat',
    base_url: 'https://uat-txngmvan.netacom.vn',
    key_id: '',
    sender_tax_code: '',
    sender_name: '',
    callback_username: '',
    callback_password: '',
    vn2000_meridian: 105.0,
    is_active: true,
});
const form = ref(defaultForm());

const notify = (text, color = 'success') => {
    snack.value = { show: true, text, color };
};

async function load() {
    const { data } = await txngService.listConnections();
    items.value = data.data || [];
}

function openDialog(conn = null) {
    editingId.value = conn?.id || null;
    form.value = conn ? { ...conn, callback_password: '' } : defaultForm();
    dialog.value = true;
}

async function save() {
    saving.value = true;
    try {
        if (editingId.value) {
            await txngService.updateConnection(editingId.value, form.value);
        } else {
            await txngService.createConnection(form.value);
        }
        dialog.value = false;
        notify('Đã lưu hồ sơ kết nối M-VAN.');
        await load();
    } catch (e) {
        notify(e.response?.data?.message || 'Lỗi lưu cấu hình', 'error');
    } finally {
        saving.value = false;
    }
}

async function handleKeygen(conn) {
    try {
        await txngService.generateKey(conn.id, conn.has_public_key);
        notify('Đã sinh cặp khóa RSA-2048 thành công.');
        await load();
    } catch (e) {
        notify(e.response?.data?.message || 'Không sinh được khóa', 'error');
    }
}

async function handlePing(conn) {
    pingingId.value = conn.id;
    try {
        const { data } = await txngService.pingConnection(conn.id);
        pingSteps.value = data.steps || [];
        pingDialog.value = true;
        await load();
    } finally {
        pingingId.value = null;
    }
}

async function copyPublicKey(pem) {
    if (!pem) {
        notify('Chưa có Public Key. Vui lòng bấm "Tạo lại khóa RSA" trước.', 'warning');
        return;
    }

    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(pem);
        } else {
            const textarea = document.createElement('textarea');
            textarea.value = pem;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.focus();
            textarea.select();
            const ok = document.execCommand('copy');
            document.body.removeChild(textarea);
            if (!ok) throw new Error('execCommand failed');
        }
        notify('Đã sao chép Public Key PEM vào clipboard.');
    } catch {
        notify('Trình duyệt chặn tự động copy. Vui lòng dùng HTTPS hoặc localhost.', 'error');
    }
}

onMounted(load);
</script>
