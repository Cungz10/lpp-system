/**
 * app.js — Entry point Manage Users (manage-users.php)
 * Modal: add user (open, close, click-outside)
 */

function initManageUsersPage() {
    if (!document.getElementById('addUserModal')) return;
    initModal();
    initDeleteConfirm();
}

document.addEventListener('DOMContentLoaded', initManageUsersPage);
window.addEventListener('lpp:page-loaded', e => {
    if (e.detail?.page === 'manage-users') initManageUsersPage();
});

// ── Modal ────────────────────────────────────────────────────────
function initModal() {
    const modal   = document.getElementById('addUserModal');
    const btnOpen = document.getElementById('btnAddUser');
    if (!modal) return;

    // Tombol "Tambah Pengguna Baru"
    btnOpen?.addEventListener('click', () => openModal());

    // Tombol close (×) di dalam modal
    modal.querySelector('.modal-close')
        ?.addEventListener('click', () => closeModal());

    // Klik di luar modal content → tutup
    modal.addEventListener('click', e => {
        if (e.target === modal) closeModal();
    });

    // ESC key
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeModal();
    });
}

function openModal() {
    document.getElementById('addUserModal')?.classList.add('active');
}

function closeModal() {
    document.getElementById('addUserModal')?.classList.remove('active');
}

// ── Delete confirm ───────────────────────────────────────────────
function initDeleteConfirm() {
    // Submit intercept buat form delete (yang ada name="delete_user")
    document.querySelectorAll('button[name="delete_user"]').forEach(btn => {
        // Hapus inline onclick confirm bawaan, ganti dengan event listener
        btn.removeAttribute('onclick');
        btn.addEventListener('click', e => {
            if (!confirm('Yakin ingin menghapus user ini?')) {
                e.preventDefault();
            }
        });
    });
}

// Expose ke inline onclick (fallback jika PHP render sudah include onclick)
window.openAddUserModal  = openModal;
window.closeAddUserModal = closeModal;