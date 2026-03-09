/**
 * fileUpload.js — Drag & drop + file input handler
 */

export function initFileUpload() {
    const area      = document.getElementById('fileUploadArea');
    const input     = document.getElementById('excel_file');
    const fileLabel = document.getElementById('fileName');

    if (!area || !input) return;

    // Klik area → trigger input file
    area.addEventListener('click', () => input.click());

    // File dipilih dari dialog
    input.addEventListener('change', e => {
        if (e.target.files.length > 0) {
            showFileName(e.target.files[0].name, fileLabel);
        }
    });

    // Drag over
    area.addEventListener('dragover', e => {
        e.preventDefault();
        area.classList.add('dragover');
    });

    area.addEventListener('dragleave', () => area.classList.remove('dragover'));

    // Drop
    area.addEventListener('drop', e => {
        e.preventDefault();
        area.classList.remove('dragover');

        const files = e.dataTransfer.files;
        if (files.length > 0) {
            // Assign ke input lewat DataTransfer
            try {
                input.files = files;
            } catch {
                // Fallback: tidak semua browser support assign input.files
            }
            showFileName(files[0].name, fileLabel);
        }
    });
}

function showFileName(name, el) {
    if (!el) return;
    el.textContent = '✅ ' + name;
}