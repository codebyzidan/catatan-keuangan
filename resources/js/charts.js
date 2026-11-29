import Chart from 'chart.js/auto';

const initCharts = () => {
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        if (canvas.dataset.initialized === 'true') {
            return;
        }

        let config = {};

        try {
            config = JSON.parse(canvas.dataset.chartConfig || '{}');
        } catch {
            return;
        }

        new Chart(canvas, config);
        canvas.dataset.initialized = 'true';
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCharts);
} else {
    initCharts();
}
