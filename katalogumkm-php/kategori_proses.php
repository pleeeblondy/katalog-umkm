<?php
/**
 * ============================================
 * PROSES KATEGORI (tambah / ubah / hapus)
 * ============================================
 */
require_once 'config/koneksi.php';
wajibLogin();

$aksi = $_POST['aksi'] ?? '';

/* ================= AKSI: TAMBAH ================= */
if ($aksi === 'tambah') {
    $nama = trim($_POST['nama'] ?? '');

    if ($nama === '') {
        setFlash('gagal', 'Nama kategori wajib diisi.');
        header('Location: kategori.php');
        exit;
    }

    // Cek nama duplikat
    $stmt = mysqli_prepare($koneksi, "SELECT id FROM kategori WHERE nama = ?");
    mysqli_stmt_bind_param($stmt, 's', $nama);
    mysqli_stmt_execute($stmt);
    if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        setFlash('gagal', 'Kategori "' . $nama . '" sudah ada.');
        header('Location: kategori.php');
        exit;
    }

    $stmt = mysqli_prepare($koneksi, "INSERT INTO kategori (nama) VALUES (?)");
    mysqli_stmt_bind_param($stmt, 's', $nama);
    mysqli_stmt_execute($stmt);

    setFlash('sukses', 'Kategori "' . $nama . '" berhasil ditambahkan.');
    header('Location: kategori.php');
    exit;
}

/* ================= AKSI: UBAH ================= */
if ($aksi === 'ubah') {
    $id   = (int)($_POST['id'] ?? 0);
    $nama = trim($_POST['nama'] ?? '');

    if ($nama === '') {
        setFlash('gagal', 'Nama kategori wajib diisi.');
        header('Location: kategori.php?edit=' . $id);
        exit;
    }

    // Cek duplikat (kecuali dirinya sendiri)
    $stmt = mysqli_prepare($koneksi, "SELECT id FROM kategori WHERE nama = ? AND id != ?");
    mysqli_stmt_bind_param($stmt, 'si', $nama, $id);
    mysqli_stmt_execute($stmt);
    if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        setFlash('gagal', 'Kategori "' . $nama . '" sudah dipakai kategori lain.');
        header('Location: kategori.php?edit=' . $id);
        exit;
    }

    $stmt = mysqli_prepare($koneksi, "UPDATE kategori SET nama = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'si', $nama, $id);
    mysqli_stmt_execute($stmt);

    setFlash('sukses', 'Kategori berhasil diperbarui.');
    header('Location: kategori.php');
    exit;
}

/* ================= AKSI: HAPUS ================= */
if ($aksi === 'hapus') {
    $id = (int)($_POST['id'] ?? 0);

    // Jangan hapus kalau masih dipakai produk
    $stmt = mysqli_prepare($koneksi,
        "SELECT COUNT(*) AS jumlah FROM produk WHERE kategori_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $dipakai = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['jumlah'];

    if ($dipakai > 0) {
        setFlash('gagal', 'Kategori tidak bisa dihapus karena masih dipakai ' . $dipakai . ' produk.');
        header('Location: kategori.php');
        exit;
    }

    $stmt = mysqli_prepare($koneksi, "DELETE FROM kategori WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);

    setFlash('sukses', 'Kategori berhasil dihapus.');
    header('Location: kategori.php');
    exit;
}

header('Location: kategori.php');
exit;
