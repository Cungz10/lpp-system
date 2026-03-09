(function () {
    const appEl = document.getElementById('app');
    if (!appEl) return;

    const VALID_PAGES = new Set(['dashboard', 'analisis', 'comparison', 'upload', 'cabang', 'manage-users']);

    function resolvePageFromHash() {
        const hash = (window.location.hash || '').replace(/^#/, '');
        const page = hash || appEl.dataset.defaultPage || 'dashboard';
        return VALID_PAGES.has(page) ? page : 'dashboard';
    }

    function setActiveMenu(page) {
        document.querySelectorAll('.sidebar .menu-item').forEach(item => item.classList.remove('active'));
        const link = document.querySelector(`.sidebar a[data-page="${page}"]`);
        link?.closest('.menu-item')?.classList.add('active');
    }

    function executeScripts(container) {
        const scripts = Array.from(container.querySelectorAll('script'));
        scripts.forEach(oldScript => {
            const newScript = document.createElement('script');
            Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
            newScript.textContent = oldScript.textContent;
            oldScript.replaceWith(newScript);
        });
    }

    async function loadPage(page, pushHash = true) {
        if (!VALID_PAGES.has(page)) page = 'dashboard';

        try {
            const res = await fetch(`views/${page}.php`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);

            const html = await res.text();
            appEl.innerHTML = html;
            executeScripts(appEl);
            setActiveMenu(page);

            if (pushHash && window.location.hash !== `#${page}`) {
                window.location.hash = page;
            }

            window.dispatchEvent(new CustomEvent('lpp:page-loaded', { detail: { page } }));
        } catch (err) {
            appEl.innerHTML = `<div class="alert alert-error">Gagal memuat halaman: ${err.message}</div>`;
        }
    }

    window.loadPage = function (page) {
        loadPage(page, true);
    };

    window.addEventListener('hashchange', () => loadPage(resolvePageFromHash(), false));
    loadPage(resolvePageFromHash(), false);
})();
