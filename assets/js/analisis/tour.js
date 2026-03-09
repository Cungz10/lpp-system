/**
 * LPP System - Guided Tour Engine (Refactored)
 *
 * Fix list:
 * 1. Spotlight timing — sekarang nunggu scroll selesai dulu
 * 2. Scroll/resize handler pakai requestAnimationFrame (throttled)
 * 3. Step skip ada guard infinite loop + console.warn
 * 4. updateButtonLabels() di-extract jadi fungsi tersendiri
 * 5. Cleanup activeElement lebih konsisten
 */

document.addEventListener('DOMContentLoaded', function () {

    // ─── Sidebar Toggle ───────────────────────────────────────────────────────
    const burger = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.sidebar');

    if (burger && sidebar) {
        burger.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            burger.classList.toggle('active');

            if (window.innerWidth <= 1024) {
                sidebar.classList.toggle('open');
            } else {
                document.body.classList.toggle('sidebar-collapsed');
            }
        });

        document.querySelectorAll('.menu-item a').forEach(link => {
            link.addEventListener('click', function () {
                if (window.innerWidth <= 1024) {
                    burger.classList.remove('active');
                    sidebar.classList.remove('open');
                }
            });
        });

        document.addEventListener('click', function (e) {
            if (window.innerWidth <= 1024) {
                if (!sidebar.contains(e.target) && !burger.contains(e.target)) {
                    burger.classList.remove('active');
                    sidebar.classList.remove('open');
                }
            }
        });
    }

    // ─── User Menu Dropdown ───────────────────────────────────────────────────
    const userMenuToggle = document.getElementById('userMenuToggle');
    const userMenuDropdown = document.getElementById('userMenuDropdown');

    if (userMenuToggle && userMenuDropdown) {
        userMenuToggle.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            userMenuDropdown.classList.toggle('active');
        });

        document.addEventListener('click', function (e) {
            if (!userMenuToggle.contains(e.target) && !userMenuDropdown.contains(e.target)) {
                userMenuDropdown.classList.remove('active');
            }
        });

        userMenuDropdown.querySelectorAll('.user-menu-item').forEach(item => {
            item.addEventListener('click', function () {
                if (item.id !== 'openAppTour') {
                    userMenuDropdown.classList.remove('active');
                }
            });
        });
    }

    // ─── Guided Tour Engine ───────────────────────────────────────────────────
    const tourOverlay = document.getElementById('tourOverlay');
    const tourWelcome = document.getElementById('tourWelcome');
    const tourWelcomeStart = document.getElementById('tourWelcomeStart');
    const tourWelcomeSkip = document.getElementById('tourWelcomeSkip');
    const tourTooltip = document.getElementById('tourTooltip');
    const tourSpotlight = document.getElementById('tourSpotlight');
    const tourTitle = document.getElementById('tourTitle');
    const tourDesc = document.getElementById('tourDesc');
    const tourStepLabel = document.getElementById('tourStepLabel');
    const tourNext = document.getElementById('tourNext');
    const tourSkip = document.getElementById('tourSkip');
    const tourClose = document.getElementById('tourClose');
    const openAppTourBtn = document.getElementById('openAppTour');

    const TOUR_ACTIVE_KEY = 'lpp_tour_active';
    const TOUR_STEP_KEY = 'lpp_tour_step';
    const TOUR_DONE_KEY = 'lpp_tour_done';

    // shouldAutoStart di-inject dari PHP — fallback false kalau undefined
    const shouldAutoStart = (typeof window.__lppShowOnboarding !== 'undefined')
        ? window.__lppShowOnboarding
        : false;

    const pathParts = window.location.pathname.split('/php_dashboard/');
    const appBase = pathParts.length > 1
        ? (pathParts[0] + '/php_dashboard/')
        : '/lpp-system/php_dashboard/';
    const currentFile = window.location.pathname.split('/').pop();

    // User role di-inject via PHP (default fallback 'viewer' kalau undefined)
    const userRole = (typeof window.__lppUserRole !== 'undefined') ? window.__lppUserRole : 'viewer';

    const allSteps = [
        {
            path: 'index.php',
            selector: 'a[data-title="Dashboard"]',
            title: 'Dashboard Utama',
            description: 'Di menu ini Anda memantau ringkasan KPI inventory semua cabang secara cepat.',
            allowedRoles: ['admin', 'user', 'viewer']
        },
        {
            path: 'analisis.php',
            selector: 'a[data-title="Analisis"]',
            title: 'Menu Analisis',
            description: 'Pindah ke halaman analisis untuk memfilter dan melihat data inventory secara terperinci.',
            allowedRoles: ['admin', 'user', 'viewer']
        },
        {
            path: 'analisis.php',
            selector: '.columns-section',
            title: 'Pilih Kolom via Ceklis',
            description: 'Gunakan fitur ceklis ini untuk menyesuaikan kolom data (ACOST, Saldo, Pengeluaran, dll) yang ingin ditampilkan di tabel maupun saat export ke Excel.',
            allowedRoles: ['admin', 'user', 'viewer']
        },
        {
            path: 'comparison.php',
            selector: 'a[data-title="Comparison"]',
            title: 'Menu Comparison',
            description: 'Halaman ini memudahkan Anda mengevaluasi gap data dan mencari urutan/peringkat terbaik.',
            allowedRoles: ['admin', 'user', 'viewer']
        },
        {
            path: 'comparison.php',
            selector: '.mode-selector',
            title: 'Dua Tipe Perbandingan',
            description: 'Di sini Anda bisa memilih mode: "Antar Cabang" untuk membandingkan semua cabang di 1 periode, dan "Per Periode" untuk membedah progres 1 cabang pada 2 waktu berbeda.',
            allowedRoles: ['admin', 'user', 'viewer']
        },
        {
            path: 'upload.php',
            selector: 'a[data-title="Upload Data"]',
            title: 'Aksi Utama: Upload Data',
            description: 'Ini langkah paling krusial. Sistem LPP bekerja dengan data ini; pastikan rutin mengupload file Excel di sini agar dashboard selalu up to date.',
            allowedRoles: ['admin', 'user'] // Hanya admin dan user biasa yang bisa akses
        },
        {
            path: 'index.php',
            selector: '#userMenuToggle',
            title: 'Profil & Panduan Ulang',
            description: 'Lewat menu pengguna ini, Anda bisa mengubah profil, password, hingga mengulang panduan ini kapan saja.',
            allowedRoles: ['admin', 'user', 'viewer']
        }
    ];

    // Filter step berdasar role user supaya nggak mentok di halaman 403 Forbidden
    const steps = allSteps.filter(step => step.allowedRoles.includes(userRole));


    let activeElement = null;
    let rafScheduled = false; // FIX #2: throttle flag untuk RAF

    // ── State helpers ─────────────────────────────────────────────────────────
    function setTourState(active, step) {
        localStorage.setItem(TOUR_ACTIVE_KEY, active ? '1' : '0');
        localStorage.setItem(TOUR_STEP_KEY, String(step));
    }

    function getCurrentStep() {
        return parseInt(localStorage.getItem(TOUR_STEP_KEY) || '0', 10);
    }

    // ── Cleanup ───────────────────────────────────────────────────────────────
    function clearHighlight() {
        if (activeElement) {
            activeElement.classList.remove('tour-highlight-target');
            activeElement = null;
        }
    }

    function stopTour(markDone = true) {
        clearHighlight();
        tourOverlay.classList.remove('active');
        tourWelcome.classList.remove('active');
        tourTooltip.classList.remove('active');
        tourSpotlight.classList.remove('active');
        setTourState(false, 0);

        if (markDone) {
            localStorage.setItem(TOUR_DONE_KEY, '1');
        }
    }

    // ── Positioning ───────────────────────────────────────────────────────────
    function positionTooltip(targetRect) {
        const tooltipWidth = 360;
        const margin = 12;
        const estimatedH = 220;

        let top = targetRect.bottom + margin;
        let left = targetRect.left;

        // Jangan sampai mepet kanan
        if (left + tooltipWidth > window.innerWidth - margin) {
            left = window.innerWidth - tooltipWidth - margin;
        }
        // Jangan sampai mepet kiri
        if (left < margin) left = margin;

        // Kalau mepet bawah, pindah ke atas target
        if (top + estimatedH > window.innerHeight - margin) {
            top = Math.max(margin, targetRect.top - estimatedH - margin);
        }

        tourTooltip.style.top = top + 'px';
        tourTooltip.style.left = left + 'px';
    }

    function updateSpotlight(target) {
        const rect = target.getBoundingClientRect();
        const pad = 8;

        tourSpotlight.style.top = (rect.top - pad) + 'px';
        tourSpotlight.style.left = (rect.left - pad) + 'px';
        tourSpotlight.style.width = (rect.width + pad * 2) + 'px';
        tourSpotlight.style.height = (rect.height + pad * 2) + 'px';
        tourSpotlight.classList.add('active');

        positionTooltip(rect);
        tourTooltip.classList.add('active');
    }

    // FIX #1: Tunggu scroll smooth selesai, baru hitung posisi
    function highlightTarget(target) {
        clearHighlight();
        activeElement = target;
        activeElement.classList.add('tour-highlight-target');

        target.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });

        // Scroll smooth biasanya ~300-500ms — tunggu dulu
        setTimeout(() => {
            if (activeElement === target) { // Guard: pastiin masih target yang sama
                updateSpotlight(target);
            }
        }, 400);
    }

    // FIX #4: Extract updateButtonLabels
    function updateButtonLabels(stepIndex) {
        tourStepLabel.textContent = `Langkah ${stepIndex + 1}/${steps.length}`;
        tourNext.textContent = stepIndex === steps.length - 1 ? 'Selesai' : 'Next';
    }

    // ── Navigation ────────────────────────────────────────────────────────────
    function goToStep(stepIndex) {
        const step = steps[stepIndex];
        setTourState(true, stepIndex);
        window.location.href = appBase + step.path;
    }

    // FIX #3: Guard infinite loop pada step skip + console.warn
    function showStep(stepIndex, skippedCount = 0) {
        if (stepIndex < 0 || stepIndex >= steps.length) {
            stopTour(true);
            return;
        }

        // Guard: kalau udah skip lebih dari total steps → stop, jangan infinite loop
        if (skippedCount >= steps.length) {
            console.warn('[Tour] Semua step di-skip karena selector tidak ditemukan. Tour dihentikan.');
            stopTour(true);
            return;
        }

        const step = steps[stepIndex];

        // Kalau harus pindah halaman dulu
        if (currentFile !== step.path) {
            goToStep(stepIndex);
            return;
        }

        const target = document.querySelector(step.selector);

        // FIX #3: Kalau selector ga ketemu, warn dulu baru skip
        if (!target) {
            console.warn(`[Tour] Selector "${step.selector}" tidak ditemukan di step ${stepIndex}. Skip ke step berikutnya.`);
            showStep(stepIndex + 1, skippedCount + 1);
            return;
        }

        tourTitle.textContent = step.title;
        tourDesc.textContent = step.description;
        updateButtonLabels(stepIndex); // FIX #4

        highlightTarget(target);
    }

    function nextStep() {
        const current = getCurrentStep();
        const nextIndex = current + 1;

        if (nextIndex >= steps.length) {
            stopTour(true);
            return;
        }

        setTourState(true, nextIndex);

        if (currentFile !== steps[nextIndex].path) {
            goToStep(nextIndex);
            return;
        }

        showStep(nextIndex);
    }

    // ── Re-render on resize/scroll (throttled) ────────────────────────────────
    // FIX #2: Pakai RAF supaya ga spam DOM update
    function scheduleRerender() {
        if (rafScheduled) return;
        rafScheduled = true;

        requestAnimationFrame(() => {
            rafScheduled = false;

            const isActive = localStorage.getItem(TOUR_ACTIVE_KEY) === '1';
            if (!isActive || !activeElement) return;

            const stepIndex = getCurrentStep();
            if (steps[stepIndex] && currentFile === steps[stepIndex].path) {
                updateSpotlight(activeElement); // Langsung update, ga perlu scroll ulang
            }
        });
    }

    window.addEventListener('resize', scheduleRerender);
    window.addEventListener('scroll', scheduleRerender, true);

    // ── Public API ────────────────────────────────────────────────────────────
    function startTour(stepIndex = 0) {
        localStorage.removeItem(TOUR_DONE_KEY);
        setTourState(true, stepIndex);
        tourOverlay.classList.add('active');
        tourWelcome.classList.remove('active');
        showStep(stepIndex);
    }

    function showWelcome() {
        tourOverlay.classList.add('active');
        tourWelcome.classList.add('active');
        tourTooltip.classList.remove('active');
        tourSpotlight.classList.remove('active');
    }

    // ── Event Listeners ───────────────────────────────────────────────────────
    tourWelcomeStart.addEventListener('click', () => startTour(0));
    tourWelcomeSkip.addEventListener('click', () => stopTour(true));
    tourNext.addEventListener('click', nextStep);
    tourSkip.addEventListener('click', () => stopTour(true));
    tourClose.addEventListener('click', () => stopTour(true));

    if (openAppTourBtn) {
        openAppTourBtn.addEventListener('click', function (e) {
            e.preventDefault();
            userMenuDropdown?.classList.remove('active');
            startTour(0);
        });
    }

    // ── Init ──────────────────────────────────────────────────────────────────
    const isTourActive = localStorage.getItem(TOUR_ACTIVE_KEY) === '1';
    const isTourDone = localStorage.getItem(TOUR_DONE_KEY) === '1';

    if (isTourActive) {
        tourOverlay.classList.add('active');
        showStep(getCurrentStep());
    } else if (shouldAutoStart && !isTourDone) {
        showWelcome();
    }

});