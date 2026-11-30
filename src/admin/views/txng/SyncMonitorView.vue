<template>
    <div>
        <div class="d-flex align-center justify-space-between mb-4">
            <div>
                <div class="text-h6 font-weight-bold">Giám sát & Lịch sử Thông điệp M-VAN</div>
                <div class="text-caption text-medium-emphasis">Theo dõi trạng thái gửi/nhận, xem XML chi tiết và đối soát kết quả từ CoreTXNG</div>
            </div>
            <v-btn color="primary" variant="tonal" prepend-icon="mdi-refresh" :loading="loading" @click="load">Làm mới</v-btn>
        </div>

        <v-card class="pa-4" style="border-color: #D1E7D8;">
            <v-table density="comfortable">
                <thead>
                    <tr class="bg-surface-variant">
                        <th>Thời gian</th>
                        <th>Chiều</th>
                        <th>Mã loại</th>
                        <th>Khóa bản ghi</th>
                        <th>Hình thức</th>
                        <th>HTTP / Kết quả</th>
                        <th>Thông báo</th>
                        <th class="text-right">XML</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!items.length">
                        <td colspan="8" class="text-center py-8 text-medium-emphasis">Chưa có thông điệp đồng bộ nào.</td>
                    </tr>
                    <tr v-for="m in items" :key="m.id">
                        <td class="text-caption">{{ m.request_at || m.created_at }}</td>
                        <td><v-chip size="x-small" :color="m.direction === 'OUT' ? 'primary' : 'secondary'" variant="tonal">{{ m.direction }}</v-chip></td>
                        <td class="font-weight-bold">{{ m.type_code }}</td>
                        <td style="font-family: 'Fira Code', monospace;">{{ m.entity_key || '—' }}</td>
                        <td>{{ m.hinh_thuc }}</td>
                        <td>
                            <v-chip size="x-small" :color="m.status === 'success' ? 'success' : 'error'" variant="tonal">
                                {{ m.http_status || '—' }} · {{ m.result || m.status }}
                            </v-chip>
                        </td>
                        <td class="text-caption">{{ m.response_message || '—' }}</td>
                        <td class="text-right">
                            <v-btn size="x-small" variant="text" color="primary" prepend-icon="mdi-code-tags" @click="viewXml(m)">Xem</v-btn>
                        </td>
                    </tr>
                </tbody>
            </v-table>
        </v-card>

        <v-dialog v-model="xmlDialog" max-width="860">
            <v-card class="pa-5">
                <div class="text-subtitle-1 font-weight-bold mb-3">Chi tiết XML Thông điệp #{{ selected?.id }}</div>
                <div class="text-caption font-weight-bold mb-1">Request XML:</div>
                <pre class="pa-3 rounded-lg bg-surface-variant text-caption overflow-auto mb-3" style="max-height: 260px; font-family: 'Fira Code', monospace;">{{ selected?.request_xml || 'Không có' }}</pre>
                <div class="text-caption font-weight-bold mb-1">Response XML từ CoreTXNG:</div>
                <pre class="pa-3 rounded-lg bg-surface-variant text-caption overflow-auto" style="max-height: 220px; font-family: 'Fira Code', monospace;">{{ selected?.response_xml_from_core || 'Chưa có phản hồi XML' }}</pre>
                <div class="text-right mt-3"><v-btn color="primary" @click="xmlDialog = false">Đóng</v-btn></div>
            </v-card>
        </v-dialog>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { txngService } from '@/services/txng.service';

const items = ref([]);
const loading = ref(false);
const xmlDialog = ref(false);
const selected = ref(null);

async function load() {
    loading.value = true;
    try {
        const { data } = await txngService.listMessages();
        items.value = data.data || [];
    } finally {
        loading.value = false;
    }
}

function viewXml(msg) {
    selected.value = msg;
    xmlDialog.value = true;
}

onMounted(load);
</script>
