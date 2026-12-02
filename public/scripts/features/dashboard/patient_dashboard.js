
document.addEventListener('DOMContentLoaded', function () {
    const data = window.PC_DASHBOARD_DATA || {};
    const timelineLabels = data.timelineLabels || [];
    const timelineFees   = data.timelineFees   || [];
    const catLabels      = data.catLabels      || [];
    const catSeries      = data.catSeries      || [];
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

    const timelineEl = document.querySelector('#patientCareTimelineChart');
    if (timelineEl) {
        const timelineChart = new ApexCharts(timelineEl, {
            series: [{ name: 'Consultation Fee (' + ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + ')', data: timelineFees }],
            chart: {
                type: 'area',
                height: 290,
                width: '100%',
                toolbar: { show: false },
                zoom: { enabled: false },
                fontFamily: 'Inter, sans-serif'
            },
            colors: ['#0284c7'],
            dataLabels: { enabled: false },
            stroke: { curve: 'smooth', width: 3 },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.45,
                    opacityTo: 0.05,
                    stops: [0, 95, 100],
                    colorStops: [
                        { offset: 0,   color: '#0284c7', opacity: 0.4  },
                        { offset: 100, color: '#e0f2fe', opacity: 0.05 }
                    ]
                }
            },
            xaxis: {
                categories: timelineLabels,
                labels: { style: { colors: '#64748b', fontSize: '11px', fontWeight: 500 } },
                axisBorder: { show: false },
                axisTicks:  { show: false }
            },
            yaxis: {
                labels: {
                    formatter: function (val) {
                        return ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + Number(val).toLocaleString(undefined, { minimumFractionDigits: 0 });
                    },
                    style: { colors: '#64748b', fontSize: '11px', fontWeight: 500 }
                }
            },
            grid:    { borderColor: '#f1f5f9', strokeDashArray: 4 },
            tooltip: {
                theme: 'light',
                y: {
                    formatter: function (val) {
                        return ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + Number(val).toLocaleString(undefined, { minimumFractionDigits: 2 });
                    }
                }
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: { height: 250 },
                    xaxis: {
                        labels: {
                            rotate: -35,
                            rotateAlways: true,
                            style: { fontSize: '9px' }
                        }
                    }
                }
            }]
        });
        timelineChart.render().then(function () {
            fitChartToContainer(timelineChart, timelineEl);
        });
    }

    const donutEl = document.querySelector('#patientVisitTypeChart');
    if (donutEl) {
        const visitTypeChart = new ApexCharts(donutEl, {
            series: catSeries,
            labels: catLabels,
            chart: { type: 'donut', height: 290, width: '100%', fontFamily: 'Inter, sans-serif' },
            colors: ['#0284c7', '#10b981', '#f59e0b', '#8b5cf6'],
            plotOptions: {
                pie: {
                    donut: {
                        size: '68%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total Visits',
                                fontSize: '12px',
                                fontWeight: 600,
                                color: '#64748b',
                                formatter: function (w) {
                                    return w.globals.seriesTotals.reduce(function (a, b) { return a + b; }, 0);
                                }
                            },
                            value: { fontSize: '20px', fontWeight: 800, color: '#0f172a' }
                        }
                    }
                }
            },
            dataLabels: { enabled: false },
            legend: {
                position: 'bottom',
                fontSize: '12px',
                labels: { colors: '#475569' },
                itemMargin: { horizontal: 8, vertical: 4 }
            },
            stroke:  { width: 2, colors: ['#ffffff'] },
            tooltip: {
                theme: 'light',
                y: { formatter: function (val) { return val + ' consultation(s)'; } }
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    chart: { height: 260 },
                    legend: {
                        fontSize: '10px',
                        itemMargin: { horizontal: 4, vertical: 3 }
                    }
                }
            }]
        });
        visitTypeChart.render().then(function () {
            fitChartToContainer(visitTypeChart, donutEl);
        });
    }
});
