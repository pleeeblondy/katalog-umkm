<?php
/**
 * ============================================
 * HALAMAN LOGIN (Use Case: Login)
 * ============================================
 * - Admin    -> bisa lihat semua data UMKM
 * - Pemilik  -> hanya bisa kelola UMKM-nya sendiri
 * Password di database disimpan ter-hash (password_hash),
 * dicek dengan password_verify().
 */
require_once 'config/koneksi.php';

// Kalau sudah login, langsung ke dashboard
if (sudahLogin()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

// Proses form login saat tombol "Masuk" ditekan (method POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        // Cari user berdasarkan email (prepared statement = aman dari SQL injection)
        $stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        // Cek password
        if ($user && password_verify($password, $user['password'])) {

            // Ambil data UMKM milik user ini (kalau ada)
            $umkm = null;
            $stmt = mysqli_prepare($koneksi, "SELECT * FROM umkm WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, 'i', $user['id']);
            mysqli_stmt_execute($stmt);
            $umkm = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            // Simpan data penting ke session
            $_SESSION['user'] = [
                'id'         => $user['id'],
                'nama'       => $user['nama'],
                'email'      => $user['email'],
                'role'       => $user['role'],
                'umkm_id'    => $umkm['id'] ?? null,
                'umkm_nama'  => $umkm['nama'] ?? null,
                'umkm_status'=> $umkm['status'] ?? null,
            ];

            header('Location: dashboard.php');
            exit;
        }

        $error = 'Email atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KatalogUMKM</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="login-page">
    <div class="login-kartu">

        <div class="login-atas">
            <div class="logo">&#12796;</div>
            <h1>KatalogUMKM</h1>
            <p>Katalog Digital &amp; Promosi Produk UMKM</p>
        </div>

        <div class="login-isi">
            <h2>Masuk ke Dashboard</h2>
            <p class="sub">Untuk Admin &amp; Pelaku UMKM mengelola produk, promosi, dan statistik.</p>

            <?php if ($error !== ''): ?>
                <div class="notif gagal"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="baris-form">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="nama@email.com" required>
                </div>
                <div class="baris-form">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                    <div style="font-size:12.5px;color:var(--abu);margin-top:6px">
                        <input type="checkbox" id="toggle-password"> tampilkan password
                    </div>
                </div>
                <button type="submit" class="btn btn-hijau" style="width:100%; justify-content:center">
                    &#128274; Masuk
                </button>
            </form>

            <!-- Akun demo: klik untuk mengisi otomatis -->
            <div class="akun-demo">
                <p>Akun demo (klik untuk mengisi)</p>
                <button type="button" data-email="admin@katalog.id" data-password="admin123">
                    <strong>Admin Sistem</strong>
                    <span>admin@katalog.id</span>
                </button>
                <button type="button" data-email="budi@katalog.id" data-password="budi123">
                    <strong>Kopi Nusantara</strong>
                    <span>budi@katalog.id</span>
                </button>
                <button type="button" data-email="sekar@katalog.id" data-password="sekar123">
                    <strong>Batik Sekar Ayu</strong>
                    <span>sekar@katalog.id</span>
                </button>
                <button type="button" data-email="sari@katalog.id" data-password="sari123">
                    <strong>Dapur Bu Sari</strong>
                    <span>sari@katalog.id</span>
                </button>
                <button type="button" data-email="dewi@katalog.id" data-password="dewi123">
                    <strong>Aroma Alam Craft</strong>
                    <span>dewi@katalog.id</span>
                </button>
            </div>

            <p style="text-align:center; margin-top:16px">
                <a href="index.php" style="font-size:13px">&larr; Kembali ke katalog</a>
            </p>
        </div>

    </div>
</div>

<script src="assets/js/script.js"></script>
</body>
</html>
