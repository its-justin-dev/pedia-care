document.addEventListener('DOMContentLoaded', function () {
    const data = window.PC_PEDIATRICIAN_DASHBOARD_DATA || {};
    const activity = data.monthlyActivity || {};
    const types = data.services || {};
    const activityElement = document.getElementById('pediatricianActivityChart');
    const typesElement = document.getElementById('pediatricianServicesChart');

    if (!activityElement && !typesElement) {
        return;
    }

    if (typeof ApexCharts === 'undefined') {
        [activityElement, typesElement].filter(Boolean).forEach(function (element) {
            element.textContent = 'Analytics charts could not be loaded. Refresh the page to try again.';
            element.classList.add('pediatrician-dashboard-chart-error');
        });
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

    if (activityElement) {
        const chart = new ApexCharts(activityElement, {
            series: [
                { name: 'Appointments', data: activity.appointments || [] },
                { name: 'Clinical encounters', data: activity.encounters || [] }
            ],
            chart: {
                type: 'area',
                height: 300,
                width: '100%',
                toolbar: { show: false },
                zoom: { enabled: false },
                fontFamily: 'Inter, sans-serif'
            },
            colors: ['#0284c7', '#10b981'],
            dataLabels: { enabled: false },
            stroke: { curve: 'smooth', width: 3 },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.35,
                    opacityTo: 0.04,
                    stops: [0, 95, 100]
                }
            },
            xaxis: {
                categories: activity.labels || [],
                labels: { style: { colors: '#64748b', fontSize: '11px' } },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                min: 0,
                forceNiceScale: true,
                labels: { style: { colors: '#64748b', fontSize: '11px' } }
            },
            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
            legend: { position: 'bottom', labels: { colors: '#475569' } },
            tooltip: { theme: 'light' },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: { height: 270 },
                    xaxis: { labels: { rotate: -30, style: { fontSize: '9px' } } }
                }
            }]
        });
        chart.render().then(function () {
            fitChartToContainer(chart, activityElement);
        });
    }

    if (typesElement) {
        const chart = new ApexCharts(typesElement, {
            series: types.series || [],
            labels: types.labels || [],
            chart: {
                type: 'donut',
                height: 300,
                width: '100%',
                fontFamily: 'Inter, sans-serif'
            },
            colors: ['#0284c7', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4', '#f97316'],
            dataLabels: { enabled: false },
            stroke: { width: 2, colors: ['#ffffff'] },
            legend: {
                position: 'bottom',
                fontSize: '12px',
                labels: { colors: '#475569' },
                itemMargin: { horizontal: 8, vertical: 4 }
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '68%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Appointments',
                                color: '#64748b',
                                formatter: function (chartContext) {
                                    return chartContext.globals.seriesTotals.reduce(function (total, value) {
                                        return total + value;
                                    }, 0);
                                }
                            },
                            value: { color: '#0f172a', fontSize: '20px', fontWeight: 700 }
                        }
                    }
                }
            },
            tooltip: {
                theme: 'light',
                y: { formatter: function (value) { return value + ' appointment(s)'; } }
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: { height: 270 },
                    legend: { fontSize: '10px', itemMargin: { horizontal: 4, vertical: 3 } }
                }
            }]
        });
        chart.render().then(function () {
            fitChartToContainer(chart, typesElement);
        });
    }
});
