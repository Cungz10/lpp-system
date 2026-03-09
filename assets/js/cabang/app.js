/**
 * app.js — Entry point Kelola Cabang (cabang.php)
 * Hanya handle konfirmasi delete via event listener
 * (mengganti inline onclick="return confirm(...)")
 */

document.addEventListener('DOMContentLoaded', () => {
    initDeleteConfirm();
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