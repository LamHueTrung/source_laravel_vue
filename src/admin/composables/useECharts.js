import { onBeforeUnmount, shallowRef } from 'vue';
import * as echarts from 'echarts';

export function useECharts(containerRef) {
    const chartInstance = shallowRef(null);
    let resizeObserver = null;

    function initChart(option) {
        if (!containerRef.value) return;
        disposeChart();

        chartInstance.value = echarts.init(containerRef.value);
        if (option) {
            chartInstance.value.setOption(option);
        }

        resizeObserver = new ResizeObserver(() => {
            if (chartInstance.value && !chartInstance.value.isDisposed()) {
                chartInstance.value.resize();
            }
        });
        resizeObserver.observe(containerRef.value);
    }

    function setOption(option) {
        if (chartInstance.value && !chartInstance.value.isDisposed()) {
            chartInstance.value.setOption(option, true);
        }
    }

    function disposeChart() {
        if (resizeObserver) {
            resizeObserver.disconnect();
            resizeObserver = null;
        }
        if (chartInstance.value && !chartInstance.value.isDisposed()) {
            chartInstance.value.dispose();
        }
        chartInstance.value = null;
    }

    onBeforeUnmount(disposeChart);

    return { chartInstance, initChart, setOption, disposeChart };
}
