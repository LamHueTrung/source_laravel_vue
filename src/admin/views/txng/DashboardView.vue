<template>
    <div class="base-page">
        <!-- Hero Header Banner -->
        <div class="neo-card pa-5 mb-5 d-flex align-center justify-space-between flex-wrap ga-3">
            <div>
                <h1 class="base-page-title">{{ t('menu.dashboard') }}</h1>
                <p class="base-page-subtitle">
                    {{ overview?.connection?.name ? `Hồ sơ kết nối: ${overview.connection.name}` : t('app.subtitle') }}
                </p>
            </div>
            <v-btn class="neo-pill-btn px-5" height="42" prepend-icon="mdi-refresh" :loading="loading" @click="loadData">
                Làm mới dữ liệu
            </v-btn>
        </div>

        <v-alert
            v-if="overview?.circuit_open"
            type="error"
            variant="tonal"
            rounded="xl"
            class="mb-4"
            border="start"
        >
            <div class="d-flex align-center justify-space-between flex-wrap ga-2">
                <span>Hệ thống đang tạm ngắt mạch do lỗi xác thực 401/403 từ M-VAN. Kiểm tra lại Key ID / Khóa RSA trước khi mở lại.</span>
                <v-btn size="small" color="error" rounded="pill" @click="handleResetCircuit">Mở lại mạch đồng bộ</v-btn>
            </div>
        </v-alert>

        <!-- Layout 2 Columns cân đối -->
        <v-row>
            <!-- Cột Trái: KPI 2x2 + Lộ trình thiết lập -->
            <v-col cols="12" lg="6">
                <v-row dense class="mb-4">
                    <v-col v-for="card in kpiCards" :key="card.title" cols="12" sm="6">
                        <v-card class="neo-card neo-card-hover pa-4 h-100">
                            <div class="d-flex align-center justify-space-between">
                                <div>
                                    <div class="text-caption font-weight-bold text-uppercase" style="color: var(--color-text-secondary); letter-spacing: 0.5px;">
                                        {{ card.title }}
                                    </div>
                                    <div class="text-h5 font-weight-bold mt-1" :style="{ color: card.color }">
                                        {{ card.value }}
                                    </div>
                                    <div class="text-caption mt-1" style="color: var(--color-text-muted);">{{ card.subtitle }}</div>
                                </div>
                                <div class="neo-squircle" style="width: 46px; height: 46px;">
                                    <v-icon :icon="card.icon" :color="card.color" size="22" />
                                </div>
                            </div>
                        </v-card>
                    </v-col>
                </v-row>

                <v-card class="neo-card pa-5">
                    <div class="d-flex align-center justify-space-between mb-3">
                        <div>
                            <div class="text-subtitle-1 font-weight-bold">Lộ trình thiết lập sẵn sàng</div>
                            <div class="text-caption" style="color: var(--color-text-secondary);">Hoàn thành 6 bước để đồng bộ lên TXNG Quốc gia</div>
                        </div>
                        <v-chip color="primary" variant="tonal" size="small" class="font-weight-bold">
                            {{ doneCount }}/{{ readiness.length }} bước
                        </v-chip>
                    </div>

                    <v-progress-linear
                        :model-value="readiness.length ? (doneCount / readiness.length) * 100 : 0"
                        color="primary"
                        height="8"
                        rounded="pill"
                        class="mb-3"
                    />

                    <v-list density="compact" class="pa-0 bg-transparent">
                        <v-list-item
                            v-for="(item, idx) in readiness"
                            :key="item.key"
                            :to="item.route"
                            rounded="xl"
                            class="mb-1"
                        >
                            <template #prepend>
                                <v-icon
                                    :icon="item.done ? 'mdi-check-circle' : 'mdi-circle-outline'"
                                    :color="item.done ? 'success' : 'primary'"
                                />
                            </template>
                            <v-list-item-title class="text-body-2 font-weight-medium" :class="{ 'text-decoration-line-through text-medium-emphasis': item.done }">
                                {{ idx + 1 }}. {{ item.title }}
                            </v-list-item-title>
                            <template #append>
                                <v-icon icon="mdi-chevron-right" size="18" color="grey" />
                            </template>
                        </v-list-item>
                    </v-list>
                </v-card>
            </v-col>

            <!-- Cột Phải: Biểu đồ ECharts 7 ngày -->
            <v-col cols="12" lg="6">
                <v-card class="neo-card pa-5 h-100 d-flex flex-column">
                    <div class="d-flex align-center justify-space-between mb-3">
                        <div>
                            <div class="text-subtitle-1 font-weight-bold">Lưu lượng thông điệp 7 ngày gần nhất</div>
                            <div class="text-caption" style="color: var(--color-text-secondary);">
                                Hồ sơ đang bật: {{ overview?.connection?.name || 'Chưa cấu hình' }}
                            </div>
                        </div>
                        <div class="neo-squircle" style="width: 38px; height: 38px;">
                            <v-icon icon="mdi-chart-bar" color="primary" size="20" />
                        </div>
                    </div>
                    <div ref="chartRef" class="flex-grow-1" style="min-height: 420px; width: 100%;" />
                </v-card>
            </v-col>
        </v-row>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import * as echarts from 'echarts';
import { txngService } from '@/services/txng.service';

const { t } = useI18n();
const loading = ref(false);
const overview = ref(null);
const chartRef = ref(null);
let chartInstance = null;

const readiness = computed(() => overview.value?.readiness || []);
const doneCount = computed(() => readiness.value.filter((i) => i.done).length);

const kpiCards = computed(() => {
    const k = overview.value?.kpi || {};
    return [
        { title: 'Hồ sơ Mapping', value: k.profiles ?? 0, subtitle: `${k.data_sources ?? 0} nguồn · ${k.templates ?? 0} mẫu XML`, icon: 'mdi-vector-link', color: '#1d5fe8' },
        { title: 'Đã Core duyệt', value: k.approved ?? 0, subtitle: `Tổng ${k.entities_total ?? 0} bản ghi đã theo dõi`, icon: 'mdi-check-decagram-outline', color: '#16a34a' },
        { title: 'Đang chờ duyệt', value: k.pending ?? 0, subtitle: 'Tự động poll mỗi 15 phút', icon: 'mdi-clock-outline', color: '#0284c7' },
        { title: 'Cần xử lý lỗi', value: k.errors ?? 0, subtitle: 'Từ chối nghiệp vụ / lỗi kỹ thuật', icon: 'mdi-alert-circle-outline', color: '#e11d48' },
    ];
});

function renderChart() {
    if (!chartRef.value) return;
    if (!chartInstance) {
        chartInstance = echarts.init(chartRef.value);
    }
    const trend = overview.value?.daily_trend || [];
    chartInstance.setOption({
        tooltip: { trigger: 'axis' },
        grid: { left: 40, right: 20, top: 20, bottom: 30 },
        xAxis: {
            type: 'category',
            data: trend.length ? trend.map((r) => r.day) : ['Chưa có dữ liệu'],
            axisLine: { lineStyle: { color: '#cbd5e1' } },
            axisLabel: { color: '#53647e' },
        },
        yAxis: {
            type: 'value',
            splitLine: { lineStyle: { color: '#e2ecfc', type: 'dashed' } },
            axisLabel: { color: '#53647e' },
        },
        series: [
            {
                name: 'Thông điệp',
                type: 'bar',
                barWidth: '38%',
                data: trend.length ? trend.map((r) => r.total) : [0],
                itemStyle: {
                    borderRadius: [10, 10, 4, 4],
                    color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                        { offset: 0, color: '#22a7ff' },
                        { offset: 0.6, color: '#1d5fe8' },
                        { offset: 1, color: '#3b38d9' },
                    ]),
                },
            },
        ],
    });
}

async function loadData() {
    loading.value = true;
    try {
        const { data } = await txngService.getOverview();
        overview.value = data;
        renderChart();
    } finally {
        loading.value = false;
    }
}

async function handleResetCircuit() {
    await txngService.resetCircuit();
    await loadData();
}

const onResize = () => chartInstance?.resize();

onMounted(() => {
    loadData();
    window.addEventListener('resize', onResize);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', onResize);
    if (chartInstance) {
        chartInstance.dispose();
        chartInstance = null;
    }
});
</script>
