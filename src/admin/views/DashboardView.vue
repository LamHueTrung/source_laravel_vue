<template>
    <div>
        <h1 class="text-h5 font-weight-bold mb-4">{{ t('menu.dashboard') }}</h1>

        <v-row class="mb-4">
            <v-col v-for="card in kpiCards" :key="card.label" cols="12" sm="6" md="3">
                <v-card rounded="lg" elevation="1" class="pa-4">
                    <div class="d-flex align-center justify-space-between">
                        <div>
                            <div class="text-caption text-medium-emphasis">{{ card.label }}</div>
                            <div class="text-h4 font-weight-bold mt-1">{{ card.value }}</div>
                        </div>
                        <v-avatar :color="card.color" variant="tonal" size="46">
                            <v-icon :icon="card.icon" size="26" />
                        </v-avatar>
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <v-row>
            <v-col cols="12" md="6">
                <v-card rounded="lg" elevation="1" class="pa-4">
                    <div class="text-subtitle-1 font-weight-bold mb-2">Công trình thủy lợi theo loại</div>
                    <div ref="worksChartEl" style="height: 320px; width: 100%" />
                </v-card>
            </v-col>
            <v-col cols="12" md="6">
                <v-card rounded="lg" elevation="1" class="pa-4">
                    <div class="text-subtitle-1 font-weight-bold mb-2">Hiện trạng kênh rạch</div>
                    <div ref="canalsChartEl" style="height: 320px; width: 100%" />
                </v-card>
            </v-col>
        </v-row>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import { useI18n } from 'vue-i18n';
import * as echarts from 'echarts';
import api from '@/plugins/axios';

const { t } = useI18n();
const kpi = ref({ enterprises: 0, works: 0, canals: 0, canal_length_km: 0 });
const worksChartEl = ref(null);
const canalsChartEl = ref(null);
const worksChart = shallowRef(null);
const canalsChart = shallowRef(null);
let resizeObserver = null;

const kpiCards = computed(() => [
    { label: t('menu.enterprises'), value: kpi.value.enterprises, icon: 'mdi-domain', color: 'primary' },
    { label: t('menu.works'), value: kpi.value.works, icon: 'mdi-water-pump', color: 'secondary' },
    { label: t('menu.canals'), value: kpi.value.canals, icon: 'mdi-waves', color: 'info' },
    { label: 'Tổng chiều dài kênh (km)', value: kpi.value.canal_length_km, icon: 'mdi-map-marker-distance', color: 'success' },
]);

async function loadOverview() {
    const { data } = await api.get('/dashboard/overview');
    kpi.value = data.data.kpi;

    if (worksChartEl.value) {
        worksChart.value?.dispose();
        worksChart.value = echarts.init(worksChartEl.value);
        worksChart.value.setOption({
            tooltip: { trigger: 'item' },
            legend: { bottom: 0 },
            series: [{
                type: 'pie',
                radius: ['42%', '70%'],
                data: (data.data.charts.works_by_type || []).map((i) => ({ name: i.loai_cong_trinh, value: Number(i.total) })),
            }],
        });
    }

    if (canalsChartEl.value) {
        canalsChart.value?.dispose();
        canalsChart.value = echarts.init(canalsChartEl.value);
        canalsChart.value.setOption({
            tooltip: { trigger: 'axis' },
            xAxis: { type: 'category', data: (data.data.charts.canals_by_status || []).map((i) => i.trang_thai) },
            yAxis: { type: 'value', minInterval: 1 },
            series: [{
                type: 'bar',
                barWidth: '45%',
                itemStyle: { color: '#0F62FE', borderRadius: [6, 6, 0, 0] },
                data: (data.data.charts.canals_by_status || []).map((i) => Number(i.total)),
            }],
        });
    }
}

onMounted(async () => {
    await loadOverview();
    resizeObserver = new ResizeObserver(() => {
        worksChart.value?.resize();
        canalsChart.value?.resize();
    });
    if (worksChartEl.value) resizeObserver.observe(worksChartEl.value);
    if (canalsChartEl.value) resizeObserver.observe(canalsChartEl.value);
});

onBeforeUnmount(() => {
    resizeObserver?.disconnect();
    worksChart.value?.dispose();
    canalsChart.value?.dispose();
});
</script>
