
document.addEventListener('DOMContentLoaded', function () {
    const data = window.PC_PEDIATRICIAN_DASHBOARD_DATA;
    const element = document.getElementById('pediatricianIncomeChart');
    if (!data || !element || typeof ApexCharts === 'undefined') {
        return;
    }

    const income = data.monthlyIncome || {};
    const series = (income.income || []).map(function (value) { return Number(value) || 0; });
    if (series.reduce(function (sum, value) { return sum + value; }, 0) <= 0) {
        const parent = element.parentElement;
        if (parent) {
            const empty = document.createElement('div');
            empty.className = 'pediatrician-dashboard-income-chart-empty';
            empty.textContent = 'No payments collected yet in the last six months.';
            parent.appendChild(empty);
        }
        return;
    }

    const chart = new ApexCharts(element, {
        series: [{ name: 'Income (' + ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + ')', data: series }],
        chart: {
            type: 'bar',
            height: 220,
            width: '100%',
            toolbar: { show: false },
            zoom: { enabled: false },
            fontFamily: 'Inter, sans-serif'
        },
        colors: ['#0284c7'],
        dataLabels: { enabled: false },
        plotOptions: {
            bar: { borderRadius: 6, columnWidth: '55%' }
        },
        xaxis: {
            categories: income.labels || [],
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
        grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
        tooltip: {
            theme: 'light',
            y: {
                formatter: function (value) {
                    return ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + Number(value).toLocaleString(undefined, { minimumFractionDigits: 2 });
                }
            }
        }
    });
    chart.render();

    const container = element.parentElement;
    if (container && typeof ResizeObserver !== 'undefined') {
        let currentWidth = 0;
        new ResizeObserver(function () {
            const width = Math.floor(container.getBoundingClientRect().width);
            if (width <= 0 || width === currentWidth) {
                return;
            }
            currentWidth = width;
            chart.updateOptions({ chart: { width: width } }, false, false, false);
        }).observe(container);
    }
});
