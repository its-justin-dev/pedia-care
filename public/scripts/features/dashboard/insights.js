
document.addEventListener('DOMContentLoaded', function () {
    const data = window.PC_PEDIATRICIAN_DASHBOARD_DATA;
    if (!data || typeof ApexCharts === 'undefined') {
        return;
    }

    const renderChart = function (elementId, options) {
        const element = document.getElementById(elementId);
        if (!element) {
            return;
        }
        const chart = new ApexCharts(element, options);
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
    };

    const donutOptions = function (labels, series, colors, legendLabel) {
        return {
            series: series,
            chart: { type: 'donut', height: 290, fontFamily: 'Inter, sans-serif' },
            labels: labels,
            colors: colors,
            dataLabels: { enabled: false },
            plotOptions: {
                pie: {
                    donut: {
                        size: '68%',
                        labels: {
                            show: true,
                            name: { fontSize: '12px', color: '#64748b' },
                            value: { fontSize: '20px', color: '#0f172a', fontWeight: 700 },
                            total: { show: true, label: legendLabel, color: '#64748b', fontSize: '12px' }
                        }
                    }
                }
            },
            legend: { position: 'bottom', fontSize: '12px', labels: { colors: '#64748b' } },
            tooltip: { theme: 'light' }
        };
    };

    const status = data.statusBreakdown || {};
    renderChart('pediatricianStatusChart', donutOptions(
        status.labels || [],
        status.series || [],
        ['#0284c7', '#f59e0b', '#10b981', '#94a3b8', '#ef4444', '#8b5cf6'],
        'Appointments'
    ));

    const milestones = data.milestones || {};
    renderChart('pediatricianMilestoneChart', donutOptions(
        milestones.labels || [],
        milestones.series || [],
        ['#0284c7', '#0ea5e9', '#38bdf8', '#10b981', '#f59e0b', '#8b5cf6'],
        'Encounters'
    ));

    const ages = data.ageGroups || {};
    if (document.getElementById('pediatricianAgeChart')) {
        renderChart('pediatricianAgeChart', {
            series: [{ name: 'Patients', data: ages.series || [] }],
            chart: {
                type: 'bar',
                height: 290,
                width: '100%',
                toolbar: { show: false },
                zoom: { enabled: false },
                fontFamily: 'Inter, sans-serif'
            },
            colors: ['#0284c7'],
            dataLabels: { enabled: false },
            plotOptions: { bar: { borderRadius: 6, columnWidth: '55%' } },
            xaxis: {
                categories: ages.labels || [],
                labels: { style: { colors: '#64748b', fontSize: '11px' }, show: true },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                labels: {
                    formatter: function (value) { return Math.round(value); },
                    style: { colors: '#64748b', fontSize: '11px' }
                }
            },
            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
            legend: { show: false },
            tooltip: { theme: 'light', y: { formatter: function (value) { return value + ' patient(s)'; } } }
        });
    }
});
