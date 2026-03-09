/**
 * api.js — Fetch layer ke php_dashboard/api/api.php
 * Semua komunikasi ke backend lewat sini
 */

const API_BASE = 'api/api.php';

/**
 * GET getMasterData
 * @param {Object} params - optional: { cabang_id, bopbtk_periode }
 */
export async function getMasterData(params = {}) {
    const qs = new URLSearchParams({ action: 'getMasterData', ...params });
    const res = await fetch(`${API_BASE}?${qs}`);

    if (res.status === 401) {
        window.location.href = 'login.php';
        throw new Error('Unauthorized');
    }
    if (!res.ok) throw new Error(`Server error: HTTP ${res.status}`);

    const json = await res.json();
    if (!json.success) throw new Error(json.error ?? 'Gagal mengambil master data');
    return json;
}

/**
 * POST getData
 * @param {Object} payload - filter + columns + aggregation
 */
export async function getInventoryData(payload = {}) {
    const form = new FormData();

    for (const [key, val] of Object.entries(payload)) {
        if (val === null || val === undefined || val === '') continue;
        // Array / object → JSON string
        form.append(key, typeof val === 'object' ? JSON.stringify(val) : val);
    }

    const res = await fetch(`${API_BASE}?action=getData`, {
        method: 'POST',
        body: form,
    });

    if (res.status === 401) {
        window.location.href = 'login.php';
        throw new Error('Unauthorized');
    }
    if (!res.ok) throw new Error(`Server error: HTTP ${res.status}`);

    const json = await res.json();
    if (!json.success) throw new Error(json.error ?? 'Gagal mengambil data inventory');
    return json;
}
