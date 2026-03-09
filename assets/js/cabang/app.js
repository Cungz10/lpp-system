/**
 * app.js — Entry point Kelola Cabang (cabang.php)
 * Hanya handle konfirmasi delete via event listener
 * (mengganti inline onclick="return confirm(...)")
 */

function initCabangPage() {
    if (!document.querySelector('a.btn-danger[href*="delete="]')) return;
    initDeleteConfirm();
}

document.addEventListener('DOMContentLoaded', initCabangPage);
window.addEventListener('lpp:page-loaded', e => {
    if (e.detail?.page === 'cabang') initCabangPage();
});

function initDeleteConfirm() {
    // Cari semua link hapus (href="?delete=...")
    document.querySelectorAll('a.btn-danger[href*="delete="]').forEach(link => {
        link.removeAttribute('onclick');
        link.addEventListener('click', e => {
            if (!confirm('Yakin ingin hapus cabang ini?')) {
                e.preventDefault();
            }
        });
    });
}