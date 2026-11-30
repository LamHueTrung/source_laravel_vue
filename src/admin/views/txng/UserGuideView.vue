<template>
    <div>
        <v-card class="pa-5 mb-4 bg-surface-variant" style="border-color: #D1E7D8;">
            <v-row align="center">
                <v-col cols="12" md="7">
                    <div class="text-h5 font-weight-bold text-primary mb-1">Trung tâm Hướng dẫn sử dụng TXNG Sync Hub</div>
                    <div class="text-body-2 text-medium-emphasis">
                        Hướng dẫn từng bước thiết lập kết nối M-VAN, cấu hình nguồn dữ liệu, Mapping XML và tra cứu xử lý lỗi ngay trong hệ thống.
                    </div>
                </v-col>
                <v-col cols="12" md="5">
                    <v-text-field
                        v-model="search"
                        placeholder="Tìm hướng dẫn, mã lỗi (VD: 401, VN-2000, XSD, Mapping)..."
                        prepend-inner-icon="mdi-magnify"
                        bg-color="white"
                        clearable
                    />
                </v-col>
            </v-row>
        </v-card>

        <v-row>
            <!-- Mục lục bên trái -->
            <v-col cols="12" md="3">
                <v-card class="pa-3" style="border-color: #D1E7D8; position: sticky; top: 80px;">
                    <div class="text-caption font-weight-bold text-uppercase text-medium-emphasis px-3 py-2">Mục lục hướng dẫn</div>
                    <v-list density="compact" nav>
                        <v-list-item
                            v-for="ch in filteredChapters"
                            :key="ch.id"
                            :prepend-icon="ch.icon"
                            :title="ch.title"
                            :active="activeId === ch.id"
                            active-color="primary"
                            rounded="lg"
                            @click="activeId = ch.id"
                        />
                    </v-list>

                    <v-divider class="my-3" />
                    <div class="px-3 pb-2">
                        <div class="text-caption font-weight-bold text-primary mb-2">Trạng thái sẵn sàng hiện tại</div>
                        <div v-for="item in readiness" :key="item.key" class="d-flex align-center ga-2 mb-1 text-caption">
                            <v-icon :icon="item.done ? 'mdi-check-circle' : 'mdi-circle-outline'" :color="item.done ? 'success' : 'grey'" size="15" />
                            <router-link :to="item.route" class="text-decoration-none text-high-emphasis">{{ item.title }}</router-link>
                        </div>
                    </div>
                </v-card>
            </v-col>

            <!-- Nội dung chi tiết bên phải -->
            <v-col cols="12" md="9">
                <v-card v-if="currentChapter" class="pa-6 mb-4" style="border-color: #D1E7D8;">
                    <div class="d-flex align-center justify-space-between flex-wrap ga-2 mb-3">
                        <div class="d-flex align-center ga-3">
                            <v-avatar color="surface-variant" size="42" rounded="lg">
                                <v-icon :icon="currentChapter.icon" color="primary" />
                            </v-avatar>
                            <div>
                                <div class="text-h6 font-weight-bold">{{ currentChapter.title }}</div>
                                <div class="text-caption text-medium-emphasis">{{ currentChapter.summary }}</div>
                            </div>
                        </div>
                        <v-btn color="primary" variant="tonal" size="small" :to="currentChapter.route" append-icon="mdi-arrow-right">
                            Mở chức năng này
                        </v-btn>
                    </div>

                    <v-divider class="mb-4" />

                    <v-timeline density="compact" side="end" align="start" line-color="#D1E7D8">
                        <v-timeline-item
                            v-for="(step, idx) in currentChapter.steps"
                            :key="idx"
                            dot-color="primary"
                            size="small"
                        >
                            <div class="text-body-2">{{ step }}</div>
                        </v-timeline-item>
                    </v-timeline>

                    <div v-if="currentChapter.codeSample" class="mt-4">
                        <div class="d-flex align-center justify-space-between mb-1">
                            <span class="text-caption font-weight-bold text-primary">Ví dụ cấu hình / Cú pháp mẫu:</span>
                            <v-btn size="x-small" variant="text" color="primary" prepend-icon="mdi-content-copy" @click="copyCode(currentChapter.codeSample)">
                                Sao chép
                            </v-btn>
                        </div>
                        <pre class="pa-4 rounded-lg bg-surface-variant text-caption overflow-auto" style="font-family: 'Fira Code', monospace;">{{ currentChapter.codeSample }}</pre>
                    </div>
                </v-card>

                <!-- Bảng tra cứu mã lỗi M-VAN -->
                <v-card class="pa-6" style="border-color: #D1E7D8;">
                    <div class="text-subtitle-1 font-weight-bold mb-3">Bảng tra cứu nhanh Mã lỗi M-VAN & Cách xử lý</div>
                    <v-table density="comfortable">
                        <thead>
                            <tr class="bg-surface-variant">
                                <th>Mã lỗi</th>
                                <th>Nguyên nhân</th>
                                <th>Cách khắc phục</th>
                                <th />
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="err in filteredErrors" :key="err.code">
                                <td><v-chip size="x-small" color="error" variant="tonal" style="font-family: 'Fira Code', monospace;">{{ err.code }}</v-chip></td>
                                <td class="text-body-2">{{ err.meaning }}</td>
                                <td class="text-body-2">{{ err.action }}</td>
                                <td><v-btn size="x-small" variant="text" color="primary" :to="err.route">Đi tới</v-btn></td>
                            </tr>
                        </tbody>
                    </v-table>
                </v-card>
            </v-col>
        </v-row>

        <v-snackbar v-model="copied" color="success">Đã sao chép đoạn mẫu vào clipboard.</v-snackbar>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { GUIDE_CHAPTERS, MVAN_ERROR_CODES } from './guideContent';
import { txngService } from '@/services/txng.service';

const search = ref('');
const activeId = ref('overview');
const readiness = ref([]);
const copied = ref(false);

const filteredChapters = computed(() => {
    const q = (search.value || '').toLowerCase().trim();
    if (!q) return GUIDE_CHAPTERS;
    return GUIDE_CHAPTERS.filter(
        (c) => c.title.toLowerCase().includes(q)
            || c.summary.toLowerCase().includes(q)
            || c.steps.some((s) => s.toLowerCase().includes(q))
    );
});

const filteredErrors = computed(() => {
    const q = (search.value || '').toLowerCase().trim();
    if (!q) return MVAN_ERROR_CODES;
    return MVAN_ERROR_CODES.filter(
        (e) => e.code.toLowerCase().includes(q) || e.meaning.toLowerCase().includes(q) || e.action.toLowerCase().includes(q)
    );
});

const currentChapter = computed(() => {
    return filteredChapters.value.find((c) => c.id === activeId.value) || filteredChapters.value[0] || null;
});

async function copyCode(text) {
    await navigator.clipboard.writeText(text);
    copied.value = true;
}

onMounted(async () => {
    try {
        const { data } = await txngService.getOverview();
        readiness.value = data.readiness || [];
    } catch {
        // Ignore if not yet migrated
    }
});
</script>
