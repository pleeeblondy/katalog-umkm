<?php
/**
 * ============================================
 * PROSES PRODUK (tambah / ubah / hapus)
 * ============================================
 * Semua form produk menuju file ini, dibedakan lewat
 * input tersembunyi "aksi". Setelah selesai selalu
 * di-redirect kembali ke produk.php dengan pesan flash.
 */
require_once 'config/koneksi.php';
wajibLogin();

$user = userLogin();
$aksi = $_POST['aksi'] ?? '';

/* ---------- Validasi & ambil foto ter-upload (khusus tambah/ubah) ---------- */

/**
 * Fungsi kecil untuk meng-upload foto produk.
 * Mengembalikan nama file baru, atau null jika tidak ada file / gagal.
 */
function prosesUploadFoto($file) {
    // Tidak ada file dipilih (atau user tidak mengganti foto saat Ubah)
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    // Ada error saat upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    // Validasi ukuran maksimal 5 MB
    if ($file['size'] > 5 * 1024 * 1024) {
        return false;
    }
    // Validasi tipe file (hanya gambar)
    $ekstensiBoleh = ['jpg', 'jpeg', 'png', 'webp'];
    $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ekstensi, $ekstensiBoleh)) {
        return false;
    }
    // Pindahkan file ke folder assets/img/produk/ dengan nama unik
    $namaBaru = uniqid('produk_') . '.' . $ekstensi;
    $tujuan   = __DIR__ . '/assets/img/produk/' . $namaBaru;
    if (move_uploaded_file($file['tmp_name'], $tujuan)) {
        return $namaBaru;
    }
    return false;
}

/* ================= AKSI: TAMBAH ================= */
if ($aksi === 'tambah') {

    $nama      = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $harga     = (int)($_POST['harga'] ?? 0);
    $stok      = (int)($_POST['stok'] ?? 0);
    $kategori  = $_POST['kategori_id'] ?? '';
    $status    = in_array($_POST['status'] ?? '', ['DRAFT', 'AKTIF', 'NONAKTIF']) ? $_POST['status'] : 'DRAFT';

    // Tentukan UMKM pemilik produk
    if (isAdmin()) {
        $umkmId = (int)($_POST['umkm_id'] ?? 0);
        if ($umkmId === 0) {
            setFlash('gagal', 'Admin harus memilih UMKM pemilik produk.');
            header('Location: produk_form.php');
            exit;
        }
    } else {
        $umkmId = (int)$user['umkm_id'];
    }

    // Kategori kosong = NULL (jangan pakai string kosong untuk kolom INT)
    $kategori = ($kategori === '') ? null : (int)$kategori;

    // Validasi sederhana
    if ($nama === '' || $harga <= 0 || $stok < 0) {
        setFlash('gagal', 'Nama produk dan harga wajib diisi dengan benar.');
        header('Location: produk_form.php');
        exit;
    }

    // Upload foto (boleh kosong)
    $foto = prosesUploadFoto($_FILES['foto'] ?? null);
    if ($foto === false) {
        setFlash('gagal', 'Upload foto gagal. Pastikan file berupa gambar (maks 5 MB).');
        header('Location: produk_form.php');
        exit;
    }

    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO produk (nama, deskripsi, harga, stok, foto, status, kategori_id, umkm_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'sssisiii',
        $nama, $deskripsi, $harga, $stok, $foto, $status, $kategori, $umkmId);
    mysqli_stmt_execute($stmt);

    setFlash('sukses', 'Produk "' . $nama . '" berhasil ditambahkan.');
    header('Location: produk.php');
    exit;
}

/* ================= AKSI: UBAH ================= */
if ($aksi === 'ubah') {

    $id        = (int)($_POST['id'] ?? 0);
    $nama      = trim($_POST['nama'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $harga     = (int)($_POST['harga'] ?? 0);
    $stok      = (int)($_POST['stok'] ?? 0);
    $kategori  = $_POST['kategori_id'] ?? '';
    $status    = in_array($_POST['status'] ?? '', ['DRAFT', 'AKTIF', 'NONAKTIF']) ? $_POST['status'] : 'DRAFT';

    // Pastikan produk ada
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM produk WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$lama) {
        setFlash('gagal', 'Produk tidak ditemukan.');
        header('Location: produk.php');
        exit;
    }

    // Pemilik tidak boleh mengubah produk UMKM lain
    if (!isAdmin() && (int)$lama['umkm_id'] !== (int)$user['umkm_id']) {
        setFlash('gagal', 'Anda tidak punya akses ke produk ini.');
        header('Location: produk.php');
        exit;
    }

    if ($nama === '' || $harga <= 0 || $stok < 0) {
        setFlash('gagal', 'Nama produk dan harga wajib diisi dengan benar.');
        header('Location: produk_form.php?id=' . $id);
        exit;
    }

    // Kategori kosong = NULL (jangan pakai string kosong untuk kolom INT)
    $kategori = ($kategori === '') ? null : (int)$kategori;

    // Upload foto baru (jika ada). Kalau tidak, pakai foto lama.
    $foto = prosesUploadFoto($_FILES['foto'] ?? null);
    if ($foto === false) {
        setFlash('gagal', 'Upload foto gagal. Pastikan file berupa gambar (maks 5 MB).');
        header('Location: produk_form.php?id=' . $id);
        exit;
    }
    if ($foto === null) {
        $foto = $lama['foto'];
    } else {
        // Hapus foto lama supaya folder tidak penuh (jika ada)
        if (!empty($lama['foto'])) {
            $fileLama = __DIR__ . '/assets/img/produk/' . $lama['foto'];
            if (file_exists($fileLama)) unlink($fileLama);
        }
    }

    // Update data produk. Admin juga boleh memindahkan pemilik UMKM.
    if (isAdmin() && (int)($_POST['umkm_id'] ?? 0) > 0) {
        $umkmBaru = (int)$_POST['umkm_id'];
        $stmt = mysqli_prepare($koneksi,
            "UPDATE produk
             SET nama = ?, deskripsi = ?, harga = ?, stok = ?, foto = ?, status = ?, kategori_id = ?, umkm_id = ?
             WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'sssisiiii',
            $nama, $deskripsi, $harga, $stok, $foto, $status, $kategori, $umkmBaru, $id);
        mysqli_stmt_execute($stmt);
    } else {
        $stmt = mysqli_prepare($koneksi,
            "UPDATE produk
             SET nama = ?, deskripsi = ?, harga = ?, stok = ?, foto = ?, status = ?, kategori_id = ?
             WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'sssisiii',
            $nama, $deskripsi, $harga, $stok, $foto, $status, $kategori, $id);
        mysqli_stmt_execute($stmt);
    }

    setFlash('sukses', 'Produk "' . $nama . '" berhasil diperbarui.');
    header('Location: produk.php');
    exit;
}

/* ================= AKSI: HAPUS ================= */
if ($aksi === 'hapus') {

    $id = (int)($_POST['id'] ?? 0);

    // Pastikan produk ada
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM produk WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$lama) {
        setFlash('gagal', 'Produk tidak ditemukan.');
        header('Location: produk.php');
        exit;
    }

    // Pemilik tidak boleh menghapus produk UMKM lain
    if (!isAdmin() && (int)$lama['umkm_id'] !== (int)$user['umkm_id']) {
        setFlash('gagal', 'Anda tidak punya akses ke produk ini.');
        header('Location: produk.php');
        exit;
    }

    // Hapus produk (promosi_produk ikut terhapus karena ON DELETE CASCADE)
    $stmt = mysqli_prepare($koneksi, "DELETE FROM produk WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);

    // Hapus juga file fotonya
    if (!empty($lama['foto'])) {
        $file = __DIR__ . '/assets/img/produk/' . $lama['foto'];
        if (file_exists($file)) unlink($file);
    }

    setFlash('sukses', 'Produk "' . $lama['nama'] . '" berhasil dihapus.');
    header('Location: produk.php');
    exit;
}

/* Kalau aksi tidak dikenal, kembali ke daftar produk */
header('Location: produk.php');
exit;
