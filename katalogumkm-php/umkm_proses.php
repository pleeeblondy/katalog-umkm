<?php
/**
 * ============================================
 * PROSES UMKM
 * ============================================
 * - aksi=status : admin mengubah status verifikasi
 * - aksi=profil : pemilik mengedit profil UMKM-nya
 */
require_once 'config/koneksi.php';
wajibLogin();

$user = userLogin();
$aksi = $_POST['aksi'] ?? '';

/* ================= AKSI: STATUS (khusus admin) ================= */
if ($aksi === 'status') {
    if (!isAdmin()) {
        setFlash('gagal', 'Hanya admin yang bisa mengubah status verifikasi.');
        header('Location: umkm.php');
        exit;
    }

    $id     = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if (!in_array($status, ['Terverifikasi', 'Menunggu'])) {
        setFlash('gagal', 'Status tidak valid.');
        header('Location: umkm.php');
        exit;
    }

    $stmt = mysqli_prepare($koneksi, "UPDATE umkm SET status = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'si', $status, $id);
    mysqli_stmt_execute($stmt);

    setFlash('sukses', 'Status UMKM diperbarui menjadi "' . $status . '".');
    header('Location: umkm.php');
    exit;
}

/* ================= AKSI: PROFIL (pemilik) ================= */
if ($aksi === 'profil') {
    $id        = (int)($_POST['id'] ?? 0);
    $nama      = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $alamat    = trim($_POST['alamat'] ?? '');
    $wa        = trim($_POST['no_whatsapp'] ?? '');
    $ig        = trim($_POST['instagram'] ?? '');

    // Pemilik hanya boleh mengedit UMKM miliknya sendiri
    if (!isAdmin() && $id !== (int)$user['umkm_id']) {
        setFlash('gagal', 'Anda tidak punya akses.');
        header('Location: umkm.php');
        exit;
    }

    if ($nama === '') {
        setFlash('gagal', 'Nama UMKM wajib diisi.');
        header('Location: umkm.php');
        exit;
    }

    $stmt = mysqli_prepare($koneksi,
        "UPDATE umkm
         SET nama = ?, deskripsi = ?, alamat = ?, no_whatsapp = ?, instagram = ?
         WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'sssssi', $nama, $deskripsi, $alamat, $wa, $ig, $id);
    mysqli_stmt_execute($stmt);

    // Perbarui juga nama di session agar tampilan langsung berubah
    $_SESSION['user']['umkm_nama']   = $nama;
    $_SESSION['user']['umkm_status'] = $_SESSION['user']['umkm_status'] ?? null;

    setFlash('sukses', 'Profil UMKM berhasil diperbarui.');
    header('Location: umkm.php');
    exit;
}

header('Location: umkm.php');
exit;
