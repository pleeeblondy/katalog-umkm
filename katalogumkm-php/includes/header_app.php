<?php
/**
 * HEADER APLIKASI (dipakai semua halaman setelah login)
 * Otomatis mengecek login, menampilkan sidebar + topbar.
 *
 * Variabel yang HARUS diatur sebelum include:
 *   $judulHalaman  -> judul di topbar, misal "Kelola Data Produk"
 *   $subJudul      -> keterangan kecil di bawah judul
 *   $menuAktif     -> kode menu yang sedang aktif:
 *                     'dashboard' | 'katalog' | 'produk' | 'kategori' | 'promosi' | 'umkm'
 */
wajibLogin(); // kalau belum login, otomatis dilempar ke login.php

$user = userLogin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judulHalaman) ?> - KatalogUMKM</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="app">

    <!-- ================= SIDEBAR KIRI ================= -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="logo">&#12796;</div>
            <div>
                <strong>KatalogUMKM</strong>
                <span>Katalog Digital UMKM</span>
            </div>
        </div>

        <nav class="sidebar-menu">
            <p class="label">Menu Utama</p>

            <a href="dashboard.php" class="<?= $menuAktif === 'dashboard' ? 'aktif' : '' ?>">
                <span class="ikon">&#128202;</span>
                <span>Statistik<small>Produk terpopuler</small></span>
            </a>

            <a href="index.php" class="<?= $menuAktif === 'katalog' ? 'aktif' : '' ?>">
                <span class="ikon">&#12796;</span>
                <span>Katalog<small>Tampilan pengunjung</small></span>
            </a>

            <a href="produk.php" class="<?= $menuAktif === 'produk' ? 'aktif' : '' ?>">
                <span class="ikon">&#128230;</span>
                <span>Kelola Produk<small>Produk di katalog</small></span>
            </a>

            <a href="kategori.php" class="<?= $menuAktif === 'kategori' ? 'aktif' : '' ?>">
                <span class="ikon">&#127991;</span>
                <span>Kategori<small>Pengelompokan produk</small></span>
            </a>

            <a href="promosi.php" class="<?= $menuAktif === 'promosi' ? 'aktif' : '' ?>">
                <span class="ikon">&#128227;</span>
                <span>Promosi<small>Periode aktif promo</small></span>
            </a>

            <a href="umkm.php" class="<?= $menuAktif === 'umkm' ? 'aktif' : '' ?>">
                <span class="ikon">&#128101;</span>
                <span>UMKM<small><?= isAdmin() ? 'Daftar UMKM mitra' : 'Profil UMKM saya' ?></small></span>
            </a>
        </nav>

        <div class="sidebar-bawah">
            <div class="kartu-user">
                <strong><?= e($user['umkm_nama'] ?? $user['nama']) ?></strong>
                <span><?= isAdmin() ? 'Admin Sistem' : e($user['umkm_status'] ?? '-') ?></span>
            </div>
            <a href="logout.php" class="keluar">Keluar (Logout)</a>
        </div>
    </aside>

    <!-- ================= AREA UTAMA ================= -->
    <div class="utama">

        <!-- Topbar -->
        <header class="topbar">
            <div class="judul-halaman">
                <strong><?= e($judulHalaman) ?></strong>
                <span><?= e($subJudul) ?></span>
            </div>
            <div class="kanan">
                <span class="badge-role <?= isAdmin() ? 'admin' : 'pemilik' ?>">
                    <?= isAdmin() ? '&#128737; Admin' : '&#12796; Pemilik UMKM' ?>
                </span>
                <div class="avatar"><?= e(inisial($user['nama'])) ?></div>
                <span class="nama-user"><?= e($user['nama']) ?></span>
            </div>
        </header>

        <!-- Notifikasi sukses / gagal (hilang otomatis) -->
        <div style="padding: 16px 22px 0;">
            <?php $flash = ambilFlash(); ?>
            <?php if ($flash): ?>
                <div class="notif <?= e($flash['tipe']) ?>"><?= e($flash['pesan']) ?></div>
            <?php endif; ?>
        </div>

        <!-- Konten halaman -->
        <main class="konten">
