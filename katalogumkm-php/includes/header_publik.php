<?php
/**
 * HEADER HALAMAN PUBLIK (dipakai index.php dan detail.php)
 * Berisi: head HTML, topbar publik dengan pencarian, awal konten.
 * Variabel yang bisa diatur sebelum include:
 *   $q (kata pencarian), $judulPublik (opsional)
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($judulPublik) ? e($judulPublik) . ' - ' : '' ?>KatalogUMKM</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="halaman-publik">

    <!-- Topbar publik -->
    <div class="publik-topbar">
        <div class="dalam">

            <!-- Brand -->
            <a href="index.php" class="brand">
                <div class="logo">&#12796;</div>
                <div>
                    <strong>KatalogUMKM</strong>
                    <span>Katalog Digital &amp; Promosi</span>
                </div>
            </a>

            <!-- Kotak pencarian -->
            <form method="GET" action="index.php" class="publik-cari">
                <span class="ikon-cari">&#128269;</span>
                <input type="text" name="q" placeholder="Cari produk: kopi, batik, sambal, dll..."
                       value="<?= isset($q) ? e($q) : '' ?>" autocomplete="off">
            </form>

            <!-- Tombol kanan: tergantung sudah login atau belum -->
            <div style="margin-left:auto; display:flex; align-items:center; gap:10px; flex-shrink:0;">
                <?php if (sudahLogin()): ?>
                    <a href="dashboard.php" class="btn btn-hijau btn-kecil">&#128202; Dashboard</a>
                    <a href="logout.php" class="btn btn-outline btn-kecil">Keluar</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-hijau btn-kecil">&#12796; Masuk</a>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- Awal konten -->
    <div class="publik-wrap">
