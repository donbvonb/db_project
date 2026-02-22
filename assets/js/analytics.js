/**
 * Marketing Calendar - Analytics Charts (Chart.js)
 */
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Chart === 'undefined' || typeof CHART_DATA === 'undefined') return;

        var isDark = document.documentElement.classList.contains('dark-mode');
        var textColor = isDark ? '#e0e0e0' : '#212529';
        var gridColor = isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)';

        Chart.defaults.color = textColor;

        // Events by Type (Doughnut)
        var ctx1 = document.getElementById('chartEventsByType');
        if (ctx1) {
            new Chart(ctx1, {
                type: 'doughnut',
                data: {
                    labels: CHART_DATA.eventsByType.labels,
                    datasets: [{
                        data: CHART_DATA.eventsByType.data,
                        backgroundColor: CHART_DATA.eventsByType.colors,
                        borderWidth: 2,
                        borderColor: isDark ? '#1f2940' : '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 12, font: { size: 11 } } }
                    }
                }
            });
        }

        // Events by Month (Bar)
        var ctx2 = document.getElementById('chartEventsByMonth');
        if (ctx2) {
            new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: CHART_DATA.eventsByMonth.labels,
                    datasets: [{
                        label: 'Events',
                        data: CHART_DATA.eventsByMonth.data,
                        backgroundColor: 'rgba(13, 110, 253, 0.7)',
                        borderColor: '#0d6efd',
                        borderWidth: 1,
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: gridColor } },
                        x: { grid: { display: false } }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        }

        // Marketing Potential (Pie)
        var ctx3 = document.getElementById('chartPotential');
        if (ctx3) {
            new Chart(ctx3, {
                type: 'pie',
                data: {
                    labels: CHART_DATA.potential.labels,
                    datasets: [{
                        data: CHART_DATA.potential.data,
                        backgroundColor: CHART_DATA.potential.colors,
                        borderWidth: 2,
                        borderColor: isDark ? '#1f2940' : '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 12, font: { size: 11 } } }
                    }
                }
            });
        }

        // Briefs by Month (Bar)
        var ctx4 = document.getElementById('chartBriefsByMonth');
        if (ctx4) {
            new Chart(ctx4, {
                type: 'bar',
                data: {
                    labels: CHART_DATA.briefsByMonth.labels,
                    datasets: [{
                        label: 'Briefs',
                        data: CHART_DATA.briefsByMonth.data,
                        backgroundColor: 'rgba(25, 135, 84, 0.7)',
                        borderColor: '#198754',
                        borderWidth: 1,
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: gridColor } },
                        x: { grid: { display: false } }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        }
    });
})();
