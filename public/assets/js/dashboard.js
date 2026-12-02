/** Gráfica del tablero: datos cargados de forma asíncrona con Fetch. */
'use strict';

document.addEventListener('DOMContentLoaded', async () => {
    const canvas = document.getElementById('chart');
    if (!canvas || typeof Chart === 'undefined') return;

    let chart;
    const draw = data => {
        const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        const grid = dark ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.06)';
        const text = dark ? '#adb5bd' : '#6c757d';
        chart?.destroy();
        chart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    { label: 'Entradas', data: data.series.ENTRADA, backgroundColor: '#198754' },
                    { label: 'Salidas', data: data.series.SALIDA, backgroundColor: '#dc3545' },
                    { label: 'Transferencias', data: data.series.TRANSFERENCIA, backgroundColor: '#0dcaf0' },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { labels: { color: text } } },
                scales: {
                    x: { stacked: true, grid: { color: grid }, ticks: { color: text } },
                    y: { stacked: true, beginAtZero: true, grid: { color: grid }, ticks: { color: text, precision: 0 } },
                },
            },
        });
    };

    try {
        const data = await App.api('api/dashboard/grafica');
        draw(data);
        document.addEventListener('theme-changed', () => draw(data));
    } catch (e) {
        canvas.replaceWith(Object.assign(document.createElement('div'), { className: 'text-danger', textContent: e.message }));
    }
});
