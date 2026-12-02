
document.addEventListener('DOMContentLoaded', function () {
    const data = window.PC_DASHBOARD_DATA || {};
    if (typeof ApexCharts === 'undefined') {
        return;
    }

    const fitChartToContainer = function (chart, element) {
        const container = element.parentElement;
        if (!container || typeof ResizeObserver === 'undefined') {
            return;
        }

        let currentWidth = 0;
        const resizeObserver = new ResizeObserver(function () {
            const width = Math.floor(container.getBoundingClientRect().width);
            if (width <= 0 || width === currentWidth) {
                return;
            }

            currentWidth = width;
            chart.updateOptions({ chart: { width: width } }, false, false, false);
        });
        resizeObserver.observe(container);
    };

    const render = function (element, options) {
        const chart = new ApexCharts(element, Object.assign({
            chart: { toolbar: { show: false }, zoom: { enabled: false }, fontFamily: 'Inter, sans-serif', width: '100%' },
            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
            tooltip: { theme: 'light' },
            dataLabels: { enabled: false }
        }, options));
        chart.render().then(function () {
            fitChartToContainer(chart, element);
        });
    };

    const growthEl = document.querySelector('#patientGrowthChart');
    if (growthEl) {
        const weights = data.weights || [];
        const heights = data.heights || [];
        const series = [];
        const colors = [];
        if (weights.some((value) => value !== null)) {
            series.push({ name: 'Weight (kg)', data: weights });
            colors.push('#0284c7');
        }
        if (heights.some((value) => value !== null)) {
            series.push({ name: 'Height (cm)', data: heights });
            colors.push('#10b981');
        }

        render(growthEl, {
            series: series,
            chart: { type: 'line', height: 260 },
            colors: colors,
            stroke: { curve: 'smooth', width: 3 },
            markers: { size: 5, strokeWidth: 2, hover: { size: 7 } },
            xaxis: {
                categories: data.growthLabels || [],
                labels: { style: { colors: '#64748b', fontSize: '11px', fontWeight: 500 } },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                labels: {
                    formatter: function (value) { return Number(value).toFixed(1); },
                    style: { colors: '#64748b', fontSize: '11px', fontWeight: 500 }
                }
            },
            legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px', labels: { colors: '#475569' } }
        });
    }

    const spendEl = document.querySelector('#patientFamilySpendChart');
    if (spendEl) {
        render(spendEl, {
            series: [{ name: 'Paid (' + ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + ')', data: data.spendSeries || [] }],
            chart: { type: 'bar', height: 240 },
            colors: ['#0284c7'],
            plotOptions: { bar: { borderRadius: 6, columnWidth: '55%' } },
            xaxis: {
                categories: data.spendLabels || [],
                labels: { style: { colors: '#64748b', fontSize: '11px', fontWeight: 500 } },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                labels: {
                    formatter: function (value) {
                        return ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + Number(value).toLocaleString(undefined, { minimumFractionDigits: 0 });
                    },
                    style: { colors: '#64748b', fontSize: '11px', fontWeight: 500 }
                }
            },
            tooltip: {
                theme: 'light',
                y: {
                    formatter: function (value) {
                        return ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + Number(value).toLocaleString(undefined, { minimumFractionDigits: 2 });
                    }
                }
            }
        });
    }
});
