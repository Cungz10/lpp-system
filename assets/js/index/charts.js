/**
 * charts.js — Inisialisasi semua Chart.js di Dashboard
 * Data dibaca dari <script id="dashboard-data" type="application/json"> di HTML
 * sehingga tidak ada data PHP yang inline di sini
 */

// ── Shared formatter ─────────────────────────────────────────────
const fmt = new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', minimumFractionDigits: 0,
});
const fmtAxis = v => {
    if (v >= 1e9) return (v / 1e9).toFixed(1) + 'B';
    if (v >= 1e6) return (v / 1e6).toFixed(1) + 'M';
    if (v >= 1e3) return (v / 1e3).toFixed(0) + 'K';
    return v;
};

// ── Read data island ──────────────────────────────────────────────
function getChartData() {
    const el = document.getElementById('dashboard-data');
    if (!el) return null;
    try {
        return JSON.parse(el.textContent);
    } catch {
        console.error('dashboard-data JSON parse error');
        return null;
    }
}

// ── NKL Doughnut ─────────────────────────────────────────────────
function initNklChart(nkl) {
    const canvas = document.getElementById('nklChart');
    if (!canvas) return;

    new Chart(canvas.getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['Retur', 'Rusak', 'Lain-lain', 'NKL'],
            datasets: [{
                data: [
                    Math.abs(nkl.total_retur    ?? 0),
                    Math.abs(nkl.total_rusak    ?? 0),
                    Math.abs(nkl.total_lainlain ?? 0),
                    Math.abs(nkl.total_nkl      ?? 0),
                ],
                backgroundColor: ['#f87171', '#fbbf24', '#60a5fa', '#a78bfa'],
                borderWidth: 0,
                hoverOffset: 8,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => ctx.label + ': ' + fmt.format(ctx.parsed),
                    },
                },
            },
        },
    });
}

// ── Top 10 Kategori Horizontal Bar ───────────────────────────────
function initTopKategoriChart(topKategori) {
    const canvas = document.getElementById('topKategoriChart');
    if (!canvas) return;

    const labels = topKategori.map(k => k.nama_kategori);
    const values = topKategori.map(k => parseFloat(k.total_saldo_akhir));

    new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Saldo Akhir',
                data: values,
                backgroundColor: [
                    '#667eea','#764ba2','#f093fb','#f5576c','#4facfe',
                    '#00f2fe','#43e97b','#fa709a','#fee140','#30cfd0',
                ],
                borderRadius: 6,
                borderSkipped: false,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: { label: ctx => fmt.format(ctx.parsed.x) },
                },
            },
            scales: {
                x: {
                    ticks: { callback: fmtAxis, font: { family: 'Inter' } },
                    grid: { color: 'rgba(0,0,0,0.05)' },
                },
                y: {
                    ticks: { font: { family: 'Inter', size: 11 } },
                    grid: { display: false },
                },
            },
        },
    });
}

// ── Saldo Awal vs Akhir Grouped Bar ──────────────────────────────
function initSaldoComparisonChart(topKategori) {
    const canvas = document.getElementById('saldoComparisonChart');
    if (!canvas) return;

    const labels  = topKategori.map(k => k.nama_kategori);
    const awal    = topKategori.map(k => parseFloat(k.total_saldo_awal));
    const akhir   = topKategori.map(k => parseFloat(k.total_saldo_akhir));

    new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Saldo Awal',
                    data: awal,
                    backgroundColor: 'rgba(102, 126, 234, 0.7)',
                    borderColor: '#667eea',
                    borderWidth: 1,
                    borderRadius: 4,
                },
                {
                    label: 'Saldo Akhir',
                    data: akhir,
                    backgroundColor: 'rgba(139, 92, 246, 0.7)',
                    borderColor: '#8b5cf6',
                    borderWidth: 1,
                    borderRadius: 4,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: { font: { family: 'Inter', weight: '600' }, usePointStyle: true },
                },
                tooltip: {
                    callbacks: {
                        label: ctx => ctx.dataset.label + ': ' + fmt.format(ctx.parsed.y),
                    },
                },
            },
            scales: {
                y: {
                    ticks: { callback: fmtAxis, font: { family: 'Inter' } },
                    grid: { color: 'rgba(0,0,0,0.05)' },
                },
                x: {
                    ticks: { font: { family: 'Inter', size: 10 } },
                    grid: { display: false },
                },
            },
        },
    });
}

// ── Init all ─────────────────────────────────────────────────────
export function initCharts() {
    const data = getChartData();
    if (!data) return; // tidak ada data (periode belum dipilih)

    initNklChart(data.nkl);
    initTopKategoriChart(data.topKategori);
    initSaldoComparisonChart(data.topKategori);
}