</div><!-- close main-content -->
    </div><!-- close main-wrapper -->

    <?php
    $show_onboarding = !empty($_SESSION['show_onboarding']);
    if ($show_onboarding) {
        unset($_SESSION['show_onboarding']);
    }
    ?>

    <div class="tour-overlay" id="tourOverlay" aria-hidden="true">
        <div class="tour-welcome" id="tourWelcome" role="dialog" aria-modal="true" aria-labelledby="tourWelcomeTitle">
            <h3 id="tourWelcomeTitle">Selamat Datang di LPP System</h3>
            <p>Panduan singkat ini akan menyorot fitur utama dan otomatis berpindah halaman. Durasi sekitar 1 menit.</p>
            <div class="tour-actions">
                <button type="button" class="btn btn-secondary" id="tourWelcomeSkip">Lewati</button>
                <button type="button" class="btn btn-primary" id="tourWelcomeStart">Mulai Tur</button>
            </div>
        </div>

        <div class="tour-spotlight" id="tourSpotlight"></div>

        <div class="tour-tooltip" id="tourTooltip" role="dialog" aria-modal="true" aria-labelledby="tourTitle">
            <div class="tour-tooltip-head">
                <span class="tour-step" id="tourStepLabel">Langkah 1/4</span>
                <button type="button" class="tour-close" id="tourClose" aria-label="Tutup">✕</button>
            </div>
            <h4 id="tourTitle">Judul</h4>
            <p id="tourDesc">Deskripsi</p>
            <div class="tour-actions">
                <button type="button" class="btn btn-secondary" id="tourSkip">Skip</button>
                <button type="button" class="btn btn-primary" id="tourNext">Next</button>
            </div>
        </div>
    </div>

    <!-- Inject PHP variable ke window scope SEBELUM JS di-load -->
    <script>
        window.__lppShowOnboarding = <?= $show_onboarding ? 'true' : 'false' ?>;
        window.__lppUserRole = '<?= $_SESSION['role'] ?? 'viewer' ?>';
    </script>

    <!-- Load tour JS external -->
    <script src="/assets/js/analisis/tour.js" defer></script>

</body>
</html>
<?php if (isset($conn) && $conn !== null) { $conn->close(); } ?>