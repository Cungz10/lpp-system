/**
 * filters.js — Filter state management + populate dropdowns
 * Bertanggung jawab atas: cabang, periode, kategori, bopbtk, plu, nama_barang
 */

import { getMasterData } from './api.js';
import { showError } from './ui.js';

// ── Populate helpers ─────────────────────────────────────────────

export function populateCabang(list = []) {
    const sel = document.getElementById('cabang_id');
    // Pertahankan 2 option pertama (placeholder + "Semua Cabang")
    while (sel.options.length > 2) sel.remove(2);

    list.forEach(c => {
        const opt = new Option(c.nama_cabang, c.id);
        sel.appendChild(opt);
    });
}

export function populateKategori(list = []) {
    const sel = document.getElementById('kategori_id');
    while (sel.options.length > 1) sel.remove(1); // simpan "All categories"

    list.forEach(k => {
        sel.appendChild(new Option(k.nama_kategori, k.id));
    });
}

export function populatePeriode(list = []) {
    const sel = document.getElementById('periode_id');
    sel.innerHTML = '<option value="">Pilih Periode...</option>';

    if (!list.length) {
        sel.innerHTML = '<option value="">Tidak ada periode tersedia</option>';
        return;
    }

    list.forEach(p => {
        const label = formatPeriodeLabel(p.periode_start, p.periode_end, p.bopbtk_periode);
        sel.appendChild(new Option(label, p.id));
    });
}

// ── Reload periode berdasarkan cabang + bopbtk ──────────────────

export async function reloadPeriode() {
    const cabangId     = document.getElementById('cabang_id').value;
    const bopbtkPeriode = document.getElementById('bopbtk_periode').value;

    const sel = document.getElementById('periode_id');
    sel.innerHTML = '<option value="">Memuat periode...</option>';

    if (!cabangId) {
        sel.innerHTML = '<option value="">Pilih Periode...</option>';
        return;
    }

    try {
        const params = {};
        if (cabangId !== 'all') params.cabang_id = cabangId;
        if (bopbtkPeriode)      params.bopbtk_periode = bopbtkPeriode;

        const result = await getMasterData(params);
        populatePeriode(result.periode ?? []);
    } catch (err) {
        sel.innerHTML = '<option value="">Gagal memuat</option>';
        showError('Gagal memuat periode: ' + err.message);
    }
}

// ── Ambil semua nilai filter dari DOM ───────────────────────────

export function getFilterValues() {
    const cabangIdValue = document.getElementById('cabang_id').value;

    // Kumpulkan semua cabang_id kalau pilih "all"
    let cabangIds = [];
    if (cabangIdValue === 'all') {
        document.querySelectorAll('#cabang_id option').forEach(opt => {
            if (opt.value && opt.value !== '' && opt.value !== 'all') {
                cabangIds.push(opt.value);
            }
        });
    } else if (cabangIdValue) {
        cabangIds = [cabangIdValue];
    }

    return {
        cabang_ids:     cabangIds,
        cabangIdRaw:    cabangIdValue,           // 'all' atau id tunggal
        periode_id:     document.getElementById('periode_id').value,
        kategori_id:    document.getElementById('kategori_id').value,
        plu:            document.getElementById('plu').value.trim(),
        nama_barang:    document.getElementById('nama_barang').value.trim(),
        bopbtk_periode: document.getElementById('bopbtk_periode').value,
    };
}

export function validateFilters(filters) {
    if (!filters.cabangIdRaw)  return 'Silakan pilih Cabang';
    if (!filters.periode_id)   return 'Silakan pilih Periode';
    return null; // valid
}

// ── Reset semua filter ───────────────────────────────────────────

export function resetAllFilters() {
    document.getElementById('cabang_id').value     = '';
    document.getElementById('bopbtk_periode').value = '';  // fix bug lama: ini ketinggalan
    document.getElementById('periode_id').innerHTML = '<option value="">Pilih Periode...</option>';
    document.getElementById('kategori_id').value   = '';
    document.getElementById('plu').value           = '';
    document.getElementById('nama_barang').value   = '';
    document.getElementById('aggregation_select').value = 'detail';
}

// ── Format label periode ─────────────────────────────────────────

function formatPeriodeLabel(startDate, endDate, bopbtk) {
    const bulan = [
        'Januari','Februari','Maret','April','Mei','Juni',
        'Juli','Agustus','September','Oktober','November','Desember',
    ];
    try {
        const [year, month] = startDate.split('-');
        const nama = bulan[parseInt(month, 10) - 1] ?? month;
        return `${nama} ${year}${bopbtk ? ` (${bopbtk})` : ''}`;
    } catch {
        return `${startDate} s/d ${endDate}${bopbtk ? ` (${bopbtk})` : ''}`;
    }
}
