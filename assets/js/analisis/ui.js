/**
 * ui.js — UI state helpers
 * Loading spinner, error messages, toast notifikasi
 */

const EL = {
    loading:   () => document.getElementById('loading'),
    container: () => document.getElementById('data-container'),
    noData:    () => document.getElementById('no-data'),
    errorBox:  () => document.getElementById('error-container'),
};

// ── Loading ──────────────────────────────────────────────────────
export function showLoading() {
    EL.loading().classList.add('active');
    EL.container().style.display = 'none';
    EL.noData().style.display    = 'none';
    EL.errorBox().innerHTML      = '';
}

export function hideLoading() {
    EL.loading().classList.remove('active');
}

// ── Data states ──────────────────────────────────────────────────
export function showTable() {
    EL.container().style.display = 'block';
    EL.noData().style.display    = 'none';
}

export function showNoData(msg = 'Tidak ada data yang sesuai dengan filter.') {
    EL.noData().textContent      = msg;
    EL.noData().style.display    = 'block';
    EL.container().style.display = 'none';
}

export function resetDataView() {
    EL.container().style.display = 'none';
    EL.noData().style.display    = 'block';
    EL.noData().textContent      = 'Pilih filter dan klik "Load Data" untuk melihat hasil';
    EL.errorBox().innerHTML      = '';
}

// ── Error ────────────────────────────────────────────────────────
export function showError(msg) {
    EL.errorBox().innerHTML = `
        <div class="error-message">
            <i class="fa-solid fa-triangle-exclamation"></i> ${msg}
        </div>`;
    showNoData('');
}

export function clearError() {
    EL.errorBox().innerHTML = '';
}

// ── Toast ─────────────────────────────────────────────────────────
/**
 * @param {string} msg
 * @param {'success'|'error'|'info'} type
 * @param {number} duration ms
 */
export function toast(msg, type = 'success', duration = 3000) {
    // Buat container kalau belum ada
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.style.cssText = `
            position: fixed; bottom: 1.5rem; right: 1.5rem;
            z-index: 9999; display: flex; flex-direction: column; gap: .5rem;
        `;
        document.body.appendChild(container);
    }

    const colors = {
        success: { bg: '#10b981', icon: 'fa-circle-check' },
        error:   { bg: '#ef4444', icon: 'fa-circle-xmark' },
        info:    { bg: '#667eea', icon: 'fa-circle-info' },
    };
    const { bg, icon } = colors[type] ?? colors.info;

    const el = document.createElement('div');
    el.style.cssText = `
        background: ${bg}; color: #fff; padding: .75rem 1.25rem;
        border-radius: 8px; font-size: .9rem; font-weight: 600;
        display: flex; align-items: center; gap: .6rem;
        box-shadow: 0 4px 12px rgba(0,0,0,.15);
        transform: translateX(120%); transition: transform .3s ease;
        max-width: 320px;
    `;
    el.innerHTML = `<i class="fa-solid ${icon}"></i><span>${msg}</span>`;
    container.appendChild(el);

    // Slide in
    requestAnimationFrame(() => {
        requestAnimationFrame(() => { el.style.transform = 'translateX(0)'; });
    });

    // Slide out + remove
    setTimeout(() => {
        el.style.transform = 'translateX(120%)';
        el.addEventListener('transitionend', () => el.remove(), { once: true });
    }, duration);
}
