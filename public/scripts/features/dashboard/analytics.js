
document.addEventListener('DOMContentLoaded', function () {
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

    if (window.PC_DASHBOARD_DATA && typeof ApexCharts !== 'undefined') {
        const pData = window.PC_DASHBOARD_DATA;
        const timelineLabels = pData.timelineLabels || [];
        const timelineFees   = pData.timelineFees   || [];
        const catLabels      = pData.catLabels      || [];
        const catSeries      = pData.catSeries      || [];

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
                grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                tooltip: {
                    theme: 'light',
                    y: {
                        formatter: function (val) {
                            return ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + Number(val).toLocaleString(undefined, { minimumFractionDigits: 2 });
                        }
                    }
                }
            });
            timelineChart.render();
            fitChartToContainer(timelineChart, timelineEl);
        }

        const visitEl = document.querySelector('#patientVisitTypeChart');
        if (visitEl && catSeries.length > 0) {
            const visitChart = new ApexCharts(visitEl, {
                series: catSeries,
                chart: {
                    type: 'donut',
                    height: 290,
                    fontFamily: 'Inter, sans-serif'
                },
                labels: catLabels,
                colors: ['#0284c7', '#38bdf8', '#0ea5e9', '#7dd3fc', '#bae6fd'],
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                name:  { fontSize: '12px', color: '#64748b', fontWeight: 500 },
                                value: { fontSize: '20px', color: '#0f172a', fontWeight: 700 },
                                total: {
                                    show: true,
                                    label: 'Visits',
                                    color: '#64748b',
                                    fontSize: '11px',
                                    fontWeight: 500
                                }
                            }
                        }
                    }
                },
                dataLabels: { enabled: false },
                legend: {
                    position: 'bottom',
                    fontSize: '11px',
                    labels: { colors: '#64748b' },
                    markers: { radius: 3 }
                },
                tooltip: { theme: 'light' }
            });
            visitChart.render();
            fitChartToContainer(visitChart, visitEl);
        }
    }

    if (window.PC_PEDIATRICIAN_DASHBOARD_DATA && typeof ApexCharts !== 'undefined') {
        const pedData = window.PC_PEDIATRICIAN_DASHBOARD_DATA;
        const activity = pedData.monthlyActivity || {};
        const types = pedData.services || {};
        const activityElement = document.getElementById('pediatricianActivityChart');
        const typesElement = document.getElementById('pediatricianServicesChart');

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
                        opacityTo: 0.05,
                        stops: [0, 95, 100]
                    }
                },
                xaxis: {
                    categories: activity.labels || [],
                    labels: { style: { colors: '#64748b', fontSize: '12px' } },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    labels: {
                        formatter: function (value) { return Math.round(value); },
                        style: { colors: '#64748b', fontSize: '12px' }
                    }
                },
                grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                legend: {
                    position: 'top',
                    horizontalAlign: 'right',
                    fontSize: '12px',
                    labels: { colors: '#64748b' }
                },
                tooltip: {
                    theme: 'light',
                    y: { formatter: function (value) { return value + ' patient(s)'; } }
                }
            });
            chart.render();
            fitChartToContainer(chart, activityElement);
        }

        if (typesElement) {
            const chart = new ApexCharts(typesElement, {
                series: types.series || [],
                chart: {
                    type: 'donut',
                    height: 300,
                    width: '100%',
                    fontFamily: 'Inter, sans-serif'
                },
                labels: types.labels || [],
                colors: ['#0284c7', '#0ea5e9', '#38bdf8', '#7dd3fc', '#10b981', '#f59e0b'],
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                name: { fontSize: '12px', color: '#64748b' },
                                value: { fontSize: '20px', color: '#0f172a', fontWeight: 700 },
                                total: {
                                    show: true,
                                    label: 'Visits',
                                    color: '#64748b',
                                    fontSize: '12px'
                                }
                            }
                        }
                    }
                },
                dataLabels: { enabled: false },
                legend: {
                    position: 'bottom',
                    fontSize: '12px',
                    labels: { colors: '#64748b' }
                },
                tooltip: {
                    theme: 'light',
                    y: { formatter: function (value) { return value + ' appointment(s)'; } }
                }
            });
            chart.render();
            fitChartToContainer(chart, typesElement);
        }
    }

    if (window.PC_ADMIN_DASHBOARD_DATA && typeof ApexCharts !== 'undefined') {
        const adminData = window.PC_ADMIN_DASHBOARD_DATA;
        const income = adminData.monthlyIncome || {};
        const status = adminData.statusBreakdown || {};
        const ages = adminData.ageBrackets || {};
        const adminServices = adminData.services || {};

        const incomeElement = document.getElementById('adminIncomeChart');
        if (incomeElement && (income.series || []).length > 0) {
            const chart = new ApexCharts(incomeElement, {
                series: [{ name: 'Collected income', data: income.series }],
                chart: {
                    type: 'bar',
                    height: 300,
                    width: '100%',
                    toolbar: { show: false },
                    zoom: { enabled: false },
                    fontFamily: 'Inter, sans-serif'
                },
                colors: ['#10b981'],
                plotOptions: {
                    bar: { borderRadius: 6, columnWidth: '55%' }
                },
                dataLabels: { enabled: false },
                xaxis: {
                    categories: income.labels || [],
                    labels: { style: { colors: '#64748b', fontSize: '12px' } },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    labels: {
                        formatter: function (value) {
                            return ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + Number(value).toLocaleString(undefined, { minimumFractionDigits: 0 });
                        },
                        style: { colors: '#64748b', fontSize: '12px' }
                    }
                },
                grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                legend: { show: false },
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
            fitChartToContainer(chart, incomeElement);
        }

        const statusElement = document.getElementById('adminStatusChart');
        if (statusElement && (status.series || []).some(function (value) { return value > 0; })) {
            const statusChart = new ApexCharts(statusElement, {
                series: status.series,
                chart: {
                    type: 'donut',
                    height: 300,
                    width: '100%',
                    fontFamily: 'Inter, sans-serif'
                },
                labels: status.labels || [],
                colors: ['#0284c7', '#94a3b8', '#10b981', '#ef4444', '#f59e0b'],
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                name: { fontSize: '12px', color: '#64748b' },
                                value: { fontSize: '20px', color: '#0f172a', fontWeight: 700 },
                                total: {
                                    show: true,
                                    label: 'Bookings',
                                    color: '#64748b',
                                    fontSize: '12px'
                                }
                            }
                        }
                    }
                },
                dataLabels: { enabled: false },
                legend: {
                    position: 'bottom',
                    fontSize: '12px',
                    labels: { colors: '#64748b' }
                },
                tooltip: {
                    theme: 'light',
                    y: { formatter: function (value) { return value + ' appointment(s)'; } }
                }
            });
            statusChart.render();
            fitChartToContainer(statusChart, statusElement);
        }

        const ageElement = document.getElementById('adminAgeChart');
        if (ageElement && (ages.series || []).some(function (value) { return value > 0; })) {
            const ageChart = new ApexCharts(ageElement, {
                series: [{ name: 'Patients', data: ages.series }],
                chart: {
                    type: 'bar',
                    height: 300,
                    width: '100%',
                    toolbar: { show: false },
                    fontFamily: 'Inter, sans-serif'
                },
                colors: ['#0284c7'],
                plotOptions: {
                    bar: { horizontal: true, borderRadius: 6, barHeight: '60%' }
                },
                dataLabels: { enabled: false },
                xaxis: {
                    categories: ages.labels || [],
                    labels: { style: { colors: '#64748b', fontSize: '11px' } }
                },
                yaxis: {
                    labels: { style: { colors: '#475569', fontSize: '11px' } }
                },
                grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                legend: { show: false },
                tooltip: {
                    theme: 'light',
                    y: { formatter: function (value) { return value + ' patient(s)'; } }
                }
            });
            ageChart.render();
            fitChartToContainer(ageChart, ageElement);
        }

        const servicesElement = document.getElementById('adminServicesChart');
        if (servicesElement && (adminServices.series || []).length > 0) {
            const servicesChart = new ApexCharts(servicesElement, {
                series: adminServices.series,
                chart: {
                    type: 'donut',
                    height: 300,
                    width: '100%',
                    fontFamily: 'Inter, sans-serif'
                },
                labels: adminServices.labels || [],
                colors: ['#0284c7', '#0ea5e9', '#38bdf8', '#7dd3fc', '#10b981', '#f59e0b'],
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                name: { fontSize: '12px', color: '#64748b' },
                                value: { fontSize: '20px', color: '#0f172a', fontWeight: 700 },
                                total: {
                                    show: true,
                                    label: 'Visits',
                                    color: '#64748b',
                                    fontSize: '12px'
                                }
                            }
                        }
                    }
                },
                dataLabels: { enabled: false },
                legend: {
                    position: 'bottom',
                    fontSize: '12px',
                    labels: { colors: '#64748b' }
                },
                tooltip: {
                    theme: 'light',
                    y: { formatter: function (value) { return value + ' appointment(s)'; } }
                }
            });
            servicesChart.render();
            fitChartToContainer(servicesChart, servicesElement);
        }

        const activity = adminData.monthlyActivity || {};
        const activityElement = document.getElementById('adminActivityChart');
        if (activityElement && ((activity.appointments || []).some(function (v) { return v > 0; }) || (activity.encounters || []).some(function (v) { return v > 0; }))) {
            const activityChart = new ApexCharts(activityElement, {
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
                    gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05, stops: [0, 95, 100] }
                },
                xaxis: {
                    categories: activity.labels || [],
                    labels: { style: { colors: '#64748b', fontSize: '12px' } },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    labels: {
                        formatter: function (value) { return Math.round(value); },
                        style: { colors: '#64748b', fontSize: '12px' }
                    }
                },
                grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px', labels: { colors: '#64748b' } },
                tooltip: { theme: 'light', y: { formatter: function (value) { return value + ' visit(s)'; } } }
            });
            activityChart.render();
            fitChartToContainer(activityChart, activityElement);
        }

        const bookingChannel = adminData.bookingTypes || {};
        const bookingElement = document.getElementById('adminBookingChannelChart');
        if (bookingElement && (bookingChannel.series || []).some(function (v) { return v > 0; })) {
            const bookingChart = new ApexCharts(bookingElement, {
                series: bookingChannel.series,
                chart: {
                    type: 'donut',
                    height: 300,
                    width: '100%',
                    fontFamily: 'Inter, sans-serif'
                },
                labels: bookingChannel.labels || [],
                colors: ['#0284c7', '#f59e0b'],
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                name: { fontSize: '12px', color: '#64748b' },
                                value: { fontSize: '20px', color: '#0f172a', fontWeight: 700 },
                                total: { show: true, label: 'Bookings', color: '#64748b', fontSize: '12px' }
                            }
                        }
                    }
                },
                dataLabels: { enabled: false },
                legend: { position: 'bottom', fontSize: '12px', labels: { colors: '#64748b' } },
                tooltip: { theme: 'light', y: { formatter: function (value) { return value + ' appointment(s)'; } } }
            });
            bookingChart.render();
            fitChartToContainer(bookingChart, bookingElement);
        }

        const schedule = adminData.scheduleUtilization || {};
        const scheduleElement = document.getElementById('adminScheduleChart');
        if (scheduleElement && ((schedule.capacity || []).some(function (v) { return v > 0; }))) {
            const scheduleChart = new ApexCharts(scheduleElement, {
                series: [
                    { name: 'Booked', data: schedule.booked || [] },
                    { name: 'Open capacity', data: schedule.capacity || [] }
                ],
                chart: {
                    type: 'bar',
                    height: 300,
                    width: '100%',
                    toolbar: { show: false },
                    zoom: { enabled: false },
                    fontFamily: 'Inter, sans-serif'
                },
                colors: ['#0284c7', '#bae6fd'],
                plotOptions: { bar: { borderRadius: 5, columnWidth: '65%' } },
                dataLabels: { enabled: false },
                xaxis: {
                    categories: schedule.labels || [],
                    labels: { style: { colors: '#64748b', fontSize: '11px' } },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    labels: {
                        formatter: function (value) { return Math.round(value); },
                        style: { colors: '#64748b', fontSize: '12px' }
                    }
                },
                grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px', labels: { colors: '#64748b' } },
                tooltip: { theme: 'light', y: { formatter: function (value) { return value + ' slot(s)'; } } }
            });
            scheduleChart.render();
            fitChartToContainer(scheduleChart, scheduleElement);
        }

        const workload = adminData.doctorLoad || {};
        const workloadElement = document.getElementById('adminWorkloadChart');
        if (workloadElement && (workload.series || []).some(function (v) { return v > 0; })) {
            const workloadChart = new ApexCharts(workloadElement, {
                series: [{ name: 'Appointments today', data: workload.series }],
                chart: {
                    type: 'bar',
                    height: 300,
                    width: '100%',
                    toolbar: { show: false },
                    fontFamily: 'Inter, sans-serif'
                },
                colors: ['#0ea5e9'],
                plotOptions: { bar: { horizontal: true, borderRadius: 6, barHeight: '55%' } },
                dataLabels: { enabled: false },
                xaxis: { labels: { style: { colors: '#64748b', fontSize: '11px' } } },
                yaxis: {
                    labels: {
                        style: { colors: '#475569', fontSize: '11px' },
                        formatter: function (value) {
                            return value && value.length > 18 ? value.slice(0, 17) + '…' : value;
                        }
                    }
                },
                grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                legend: { show: false },
                tooltip: { theme: 'light', y: { formatter: function (value) { return value + ' appointment(s)'; } } }
            });
            workloadChart.render();
            fitChartToContainer(workloadChart, workloadElement);
        }
    }

    const clinicDashboard = window.PC_CLINIC_DASHBOARD;
    if (clinicDashboard && clinicDashboard.charts && typeof ApexCharts !== 'undefined') {
        const clinicCharts = clinicDashboard.charts;
        const axisText = { colors: '#64748b', fontSize: '12px' };
        const chartGrid = { borderColor: '#f1f5f9', strokeDashArray: 4 };
        const hasValues = function (series) {
            return (series || []).some(function (value) { return Number(value) > 0; });
        };
        const peso = function (value, decimals) {
            return ((window.PC_APP_CONFIG && window.PC_APP_CONFIG.currencySymbol) || '') + Number(value).toLocaleString(undefined, { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        };
        const clinicBlock = function (key) { return clinicCharts[key] || {}; };
        const categoryAxis = function (labels, fontSize) {
            return {
                categories: labels || [],
                labels: { style: { colors: '#64748b', fontSize: fontSize || '12px' } },
                axisBorder: { show: false },
                axisTicks: { show: false }
            };
        };

        const donutOptions = function (key, colors, totalLabel, valueFormatter) {
            return function () {
                const data = clinicBlock(key);
                if (!hasValues(data.series)) {
                    return null;
                }

                return {
                    series: data.series,
                    chart: { type: 'donut', height: 300, width: '100%', fontFamily: 'Inter, sans-serif' },
                    labels: data.labels || [],
                    colors: colors,
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '68%',
                                labels: {
                                    show: true,
                                    name: { fontSize: '12px', color: '#64748b' },
                                    value: { fontSize: '20px', color: '#0f172a', fontWeight: 700 },
                                    total: { show: true, label: totalLabel, color: '#64748b', fontSize: '12px' }
                                }
                            }
                        }
                    },
                    dataLabels: { enabled: false },
                    legend: { position: 'bottom', fontSize: '12px', labels: { colors: '#64748b' } },
                    tooltip: { theme: 'light', y: { formatter: valueFormatter } }
                };
            };
        };

        const areaOptions = function (key, seriesName, names, colors) {
            return function () {
                const data = clinicBlock(key);
                if (!hasValues(data[seriesName[0]]) && !hasValues(data[seriesName[1]])) {
                    return null;
                }

                return {
                    series: seriesName.map(function (field, index) {
                        return { name: names[index], data: data[field] || [] };
                    }),
                    chart: {
                        type: 'area',
                        height: 300,
                        width: '100%',
                        toolbar: { show: false },
                        zoom: { enabled: false },
                        fontFamily: 'Inter, sans-serif'
                    },
                    colors: colors,
                    dataLabels: { enabled: false },
                    stroke: { curve: 'smooth', width: 3 },
                    fill: {
                        type: 'gradient',
                        gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05, stops: [0, 95, 100] }
                    },
                    xaxis: categoryAxis(data.labels),
                    yaxis: {
                        labels: { formatter: function (value) { return Math.round(value); }, style: axisText }
                    },
                    grid: chartGrid,
                    legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px', labels: { colors: '#64748b' } },
                    tooltip: { theme: 'light', y: { formatter: function (value) { return Math.round(value) + ' visit(s)'; } } }
                };
            };
        };

        const columnOptions = function (key, seriesName, names, colors, options) {
            const config = options || {};
            return function () {
                const data = clinicBlock(key);
                const series = config.singleValue
                    ? (hasValues(data.series) ? data.series : [])
                    : seriesName.map(function (field) { return data[field] || []; }).reduce(function (carry, values) { return carry.concat(values); }, []);
                if (!hasValues(series)) {
                    return null;
                }

                return {
                    series: config.singleValue
                        ? [{ name: names[0], data: data.series || [] }]
                        : seriesName.map(function (field, index) {
                            return { name: names[index], data: data[field] || [] };
                        }),
                    chart: {
                        type: 'bar',
                        height: 300,
                        width: '100%',
                        toolbar: { show: false },
                        zoom: { enabled: false },
                        fontFamily: 'Inter, sans-serif'
                    },
                    colors: colors,
                    plotOptions: {
                        bar: Object.assign({ borderRadius: 6, columnWidth: '55%' }, config.bar || {})
                    },
                    dataLabels: { enabled: false },
                    xaxis: config.horizontal
                        ? {
                            categories: data.labels || [],
                            labels: { style: { colors: '#64748b', fontSize: '11px' } },
                            axisBorder: { show: false },
                            axisTicks: { show: false }
                        }
                        : categoryAxis(data.labels, config.compactAxis ? '11px' : '12px'),
                    yaxis: {
                        labels: {
                            formatter: config.horizontal
                                ? undefined
                                : (config.pesoAxis
                                    ? function (value) { return peso(value, 0); }
                                    : function (value) { return Math.round(value); }),
                            style: config.horizontal ? { colors: '#475569', fontSize: '11px' } : axisText
                        }
                    },
                    grid: chartGrid,
                    legend: config.singleValue
                        ? { show: false }
                        : { position: 'top', horizontalAlign: 'right', fontSize: '12px', labels: { colors: '#64748b' } },
                    tooltip: { theme: 'light', y: { formatter: config.valueFormatter } }
                };
            };
        };

        const clinicChartBuilders = {
            income: columnOptions('income', ['series'], ['Collected income'], ['#10b981'], {
                singleValue: true,
                pesoAxis: true,
                valueFormatter: function (value) { return peso(value, 2); }
            }),
            activity: areaOptions('activity', ['appointments', 'encounters'], ['Appointments', 'Encounters'], ['#0284c7', '#10b981']),
            queue: donutOptions('queue', ['#f59e0b', '#0284c7', '#10b981', '#ef4444'], 'Tickets', function (value) { return value + ' ticket(s)'; }),
            hourly: columnOptions('hourly', ['series'], ['Bookings'], ['#0284c7'], {
                singleValue: true,
                compactAxis: true,
                valueFormatter: function (value) { return value + ' appointment(s)'; }
            }),
            attendance: donutOptions('attendance', ['#10b981', '#0284c7', '#ef4444', '#f59e0b'], 'Visits', function (value) { return value + ' appointment(s)'; }),
            payments: donutOptions('payments', ['#10b981', '#0284c7', '#38bdf8', '#f59e0b', '#94a3b8'], 'Collected', function (value) {
                return peso(value, 2);
            }),
            services: donutOptions('services', ['#0284c7', '#0ea5e9', '#38bdf8', '#7dd3fc', '#10b981', '#f59e0b'], 'Visits', function (value) {
                return value + ' appointment(s)';
            }),
            milestones: columnOptions('milestones', ['encounters', 'doses'], ['Well-child encounters', 'Vaccine doses'], ['#0284c7', '#10b981'], {
                compactAxis: true,
                valueFormatter: function (value) { return value + ' record(s)'; }
            }),
            doctors: columnOptions('doctors', ['booked', 'open'], ['Booked slots', 'Open capacity'], ['#0284c7', '#bae6fd'], {
                compactAxis: true,
                bar: { columnWidth: '65%' },
                valueFormatter: function (value) { return value + ' slot(s)'; }
            }),
            sex: donutOptions('sex', ['#0ea5e9', '#f472b6', '#94a3b8'], 'Patients', function (value) { return value + ' patient(s)'; }),
            ages: columnOptions('ages', ['series'], ['Patients'], ['#0284c7'], {
                singleValue: true,
                horizontal: true,
                bar: { horizontal: true, barHeight: '60%' },
                valueFormatter: function (value) { return value + ' patient(s)'; }
            }),
            gauges: function () {
                const rows = (clinicCharts.gauges || []).filter(function (gauge) { return Number(gauge.value) > 0; });
                if (rows.length === 0) {
                    return null;
                }

                return {
                    series: rows.map(function (gauge) { return Math.min(100, Math.round(Number(gauge.value) * 10) / 10); }),
                    chart: { type: 'radialBar', height: 300, width: '100%', fontFamily: 'Inter, sans-serif' },
                    labels: rows.map(function (gauge) { return String(gauge.label); }),
                    colors: ['#0284c7', '#10b981', '#7dd3fc', '#f59e0b'],
                    plotOptions: {
                        radialBar: {
                            hollow: { size: '38%' },
                            dataLabels: {
                                name: { fontSize: '12px', color: '#64748b' },
                                value: {
                                    fontSize: '17px',
                                    color: '#0f172a',
                                    fontWeight: 700,
                                    formatter: function (value) { return value + '%'; }
                                },
                                total: {
                                    show: true,
                                    label: 'Average',
                                    fontSize: '12px',
                                    color: '#64748b',
                                    formatter: function (w) {
                                        const totals = w.globals.seriesTotals;
                                        if (!totals.length) {
                                            return '0%';
                                        }
                                        const mean = totals.reduce(function (sum, value) { return sum + value; }, 0) / totals.length;
                                        return mean.toFixed(1) + '%';
                                    }
                                }
                            }
                        }
                    },
                    legend: { position: 'bottom', fontSize: '12px', labels: { colors: '#64748b' } },
                    tooltip: { theme: 'light', y: { formatter: function (value) { return value + '%'; } } }
                };
            }
        };

        Array.prototype.forEach.call(document.querySelectorAll('[data-chart]'), function (element) {
            const builder = clinicChartBuilders[element.getAttribute('data-chart')];
            if (typeof builder !== 'function') {
                return;
            }

            const options = builder();
            if (!options) {
                return;
            }

            const chart = new ApexCharts(element, options);
            chart.render();
            fitChartToContainer(chart, element);
        });
    }
});
