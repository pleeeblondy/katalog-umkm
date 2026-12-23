<?php
/**
 * FOOTER APLIKASI (dipakai semua halaman setelah login)
 * Menutup konten, status bar bawah, dan HTML.
 */
?>
        </main><!-- /konten -->

        <!-- Status bar (footer melekat di bawah) -->
        <div class="status-bar">
            <span>KatalogUMKM &bull; PHP + MySQL &bull; Status: terhubung database</span>
            <span><?= tanggalIndo(date('Y-m-d')) ?>, <?= date('H:i') ?></span>
        </div>
    </div><!-- /utama -->

</div><!-- /app -->

<script src="assets/js/script.js"></script>
</body>
</html>
