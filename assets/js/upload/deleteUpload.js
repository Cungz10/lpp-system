/**
 * deleteUpload.js — Konfirmasi + submit delete via hidden form
 */

/**
 * @param {number} periodeId
 * @param {string} cabangName
 */
export function deleteUpload(periodeId, cabangName) {
    const ok1 = confirm(
        `⚠️ Yakin mau hapus data upload untuk cabang "${cabangName}"?\n\nData yang sudah dihapus tidak bisa dipulihkan!`
    );
    if (!ok1) return;

    const ok2 = confirm('Sekali lagi untuk konfirmasi: Hapus data ini?');
    if (!ok2) return;

    // Buat form POST dinamis
    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';

    const fields = { action: 'delete', periode_id: periodeId };
    for (const [name, value] of Object.entries(fields)) {
        const input = document.createElement('input');
        input.type  = 'hidden';
        input.name  = name;
        input.value = value;
        form.appendChild(input);
    }

    document.body.appendChild(form);
    form.submit();
}