// Chart.js configurations
function initDashboardCharts(topProductsData, categoryData, leastSoldData, peakHoursData) {
    // Top Products Chart
    const ctxTop = document.getElementById('topProductosChart').getContext('2d');
    new Chart(ctxTop, {
        type: 'bar',
        data: {
            labels: topProductsData.labels,
            datasets: [{
                label: 'Unidades Vendidas',
                data: topProductsData.data,
                backgroundColor: 'rgba(54, 162, 235, 0.6)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                title: { display: true, text: 'Más Vendidos' }
            }
        }
    });

    // Categories Chart
    const ctxCat = document.getElementById('categoriasChart').getContext('2d');
    new Chart(ctxCat, {
        type: 'doughnut',
        data: {
            labels: categoryData.labels,
            datasets: [{
                data: categoryData.data,
                backgroundColor: [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            cutout: '70%',
            plugins: {
                legend: { position: 'right' }
            }
        }
    });

    // Least Sold Chart
    const ctxLeast = document.getElementById('leastSoldChart').getContext('2d');
    new Chart(ctxLeast, {
        type: 'bar',
        data: {
            labels: leastSoldData.labels,
            datasets: [{
                label: 'Unidades Vendidas',
                data: leastSoldData.data,
                backgroundColor: 'rgba(255, 99, 132, 0.6)',
                borderColor: 'rgba(255, 99, 132, 1)',
                borderWidth: 1,
                borderRadius: 5
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: {
                legend: { display: false }
            }
        }
    });

    // Peak Hours Chart
    const ctxPeak = document.getElementById('peakHoursChart').getContext('2d');
    new Chart(ctxPeak, {
        type: 'line',
        data: {
            labels: peakHoursData.labels,
            datasets: [{
                label: 'Transacciones',
                data: peakHoursData.data,
                borderColor: '#9966FF',
                backgroundColor: 'rgba(153, 102, 255, 0.2)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
}
