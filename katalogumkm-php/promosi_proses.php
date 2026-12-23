<?php
/**
 * ============================================
 * PROSES PROMOSI (tambah / ubah / hapus / toggle)
 * ============================================
 * Validasi penting:
 * - Diskon harus 1-100
 * - Tanggal selesai >= tanggal mulai
 * - Minimal 1 produk dipilih
 * - Produk yang dipilih HARUS milik UMKM yang sama
 */
require_once 'config/koneksi.php';
wajibLogin();

$user = userLogin();
$aksi = $_POST['aksi'] ?? '';

/* ---------- Tentukan UMKM pemilik (dipakai tambah & ubah) ---------- */
// Admin memilih lewat dropdown; pemilik otomatis miliknya sendiri
if (isAdmin()) {
    $umkmId = (int)($_POST['umkm_id'] ?? 0);
    if ($umkmId === 0) {
        setFlash('gagal', 'Admin harus memilih UMKM pemilik promosi.');
        header('Location: promosi_form.php');
        exit;
    }
} else {
    $umkmId = (int)$user['umkm_id'];
}

/* ================= AKSI: TAMBAH ================= */
if ($aksi === 'tambah') {

    $judul       = trim($_POST['judul'] ?? '');
    $deskripsi   = trim($_POST['deskripsi'] ?? '');
    $diskon      = (int)($_POST['diskon'] ?? 0);
    $tglMulai    = $_POST['tanggal_mulai'] ?? '';
    $tglSelesai  = $_POST['tanggal_selesai'] ?? '';
    $aktif       = isset($_POST['aktif']) ? 1 : 0;
    $produkIds   = $_POST['produk'] ?? []; // array berisi id produk

    // Validasi
    if ($judul === '') {
        setFlash('gagal', 'Judul promosi wajib diisi.');
        header('Location: promosi_form.php'); exit;
    }
    if ($diskon < 1 || $diskon > 100) {
        setFlash('gagal', 'Diskon harus di antara 1 sampai 100 persen.');
        header('Location: promosi_form.php'); exit;
    }
    if ($tglMulai === '' || $tglSelesai === '' || $tglSelesai < $tglMulai) {
        setFlash('gagal', 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.');
        header('Location: promosi_form.php'); exit;
    }
    if (count($produkIds) === 0) {
        setFlash('gagal', 'Pilih minimal satu produk untuk dipromosikan.');
        header('Location: promosi_form.php'); exit;
    }

    // Simpan promosi
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO promosi (judul, deskripsi, diskon, tanggal_mulai, tanggal_selesai, aktif, umkm_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'ssissii',
        $judul, $deskripsi, $diskon, $tglMulai, $tglSelesai, $aktif, $umkmId);
    mysqli_stmt_execute($stmt);
    $promosiBaruId = mysqli_insert_id($koneksi);

    // Simpan relasi promosi <-> produk (cek produk milik UMKM yang sama)
    $berhasil = 0;
    foreach ($produkIds as $pid) {
        $pid = (int)$pid;
        $stmt = mysqli_prepare($koneksi,
            "SELECT COUNT(*) AS jumlah FROM produk WHERE id = ? AND umkm_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $pid, $umkmId);
        mysqli_stmt_execute($stmt);
        $ok = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['jumlah'];

        if ($ok > 0) {
            $stmt = mysqli_prepare($koneksi,
                "INSERT IGNORE INTO promosi_produk (promosi_id, produk_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, 'ii', $promosiBaruId, $pid);
            mysqli_stmt_execute($stmt);
            $berhasil++;
        }
    }

    setFlash('sukses', 'Promosi "' . $judul . '" berhasil dibuat (' . $berhasil . ' produk).');
    header('Location: promosi.php');
    exit;
}

/* ================= AKSI: UBAH ================= */
if ($aksi === 'ubah') {

    $id          = (int)($_POST['id'] ?? 0);
    $judul       = trim($_POST['judul'] ?? '');
    $deskripsi   = trim($_POST['deskripsi'] ?? '');
    $diskon      = (int)($_POST['diskon'] ?? 0);
    $tglMulai    = $_POST['tanggal_mulai'] ?? '';
    $tglSelesai  = $_POST['tanggal_selesai'] ?? '';
    $aktif       = isset($_POST['aktif']) ? 1 : 0;
    $produkIds   = $_POST['produk'] ?? [];

    // Pastikan promosi ada & milik yang bersangkutan
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM promosi WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$lama) {
        setFlash('gagal', 'Promosi tidak ditemukan.');
        header('Location: promosi.php'); exit;
    }
    if (!isAdmin() && (int)$lama['umkm_id'] !== (int)$user['umkm_id']) {
        setFlash('gagal', 'Anda tidak punya akses ke promosi ini.');
        header('Location: promosi.php'); exit;
    }

    // UMKM pemilik promosi:
    // - Pemilik  : tetap UMKM miliknya
    // - Admin    : mengikuti pilihan dropdown (boleh dipindah)
    $umkmPromosi = isAdmin() ? $umkmId : (int)$lama['umkm_id'];

    // Validasi (sama seperti tambah)
    if ($judul === '') {
        setFlash('gagal', 'Judul promosi wajib diisi.');
        header('Location: promosi_form.php?id=' . $id); exit;
    }
    if ($diskon < 1 || $diskon > 100) {
        setFlash('gagal', 'Diskon harus di antara 1 sampai 100 persen.');
        header('Location: promosi_form.php?id=' . $id); exit;
    }
    if ($tglMulai === '' || $tglSelesai === '' || $tglSelesai < $tglMulai) {
        setFlash('gagal', 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.');
        header('Location: promosi_form.php?id=' . $id); exit;
    }
    if (count($produkIds) === 0) {
        setFlash('gagal', 'Pilih minimal satu produk untuk dipromosikan.');
        header('Location: promosi_form.php?id=' . $id); exit;
    }

    // Update data promosi
    $stmt = mysqli_prepare($koneksi,
        "UPDATE promosi
         SET judul = ?, deskripsi = ?, diskon = ?, tanggal_mulai = ?, tanggal_selesai = ?, aktif = ?
         WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'ssissii',
        $judul, $deskripsi, $diskon, $tglMulai, $tglSelesai, $aktif, $id);
    mysqli_stmt_execute($stmt);

    // Ganti ulang daftar produk: hapus semua, masukkan yang dicentang
    $stmt = mysqli_prepare($koneksi, "DELETE FROM promosi_produk WHERE promosi_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);

    foreach ($produkIds as $pid) {
        $pid = (int)$pid;
        $stmt = mysqli_prepare($koneksi,
            "SELECT COUNT(*) AS jumlah FROM produk WHERE id = ? AND umkm_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $pid, $umkmPromosi);
        mysqli_stmt_execute($stmt);
        $ok = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['jumlah'];

        if ($ok > 0) {
            $stmt = mysqli_prepare($koneksi,
                "INSERT IGNORE INTO promosi_produk (promosi_id, produk_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, 'ii', $id, $pid);
            mysqli_stmt_execute($stmt);
        }
    }

    setFlash('sukses', 'Promosi "' . $judul . '" berhasil diperbarui.');
    header('Location: promosi.php');
    exit;
}

/* ================= AKSI: TOGGLE AKTIF/NONAKTIF ================= */
if ($aksi === 'toggle') {

    $id = (int)($_POST['id'] ?? 0);

    $stmt = mysqli_prepare($koneksi, "SELECT * FROM promosi WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$lama || (!isAdmin() && (int)$lama['umkm_id'] !== (int)$user['umkm_id'])) {
        setFlash('gagal', 'Promosi tidak ditemukan / tidak punya akses.');
        header('Location: promosi.php'); exit;
    }

    $statusBaru = $lama['aktif'] ? 0 : 1;
    $stmt = mysqli_prepare($koneksi, "UPDATE promosi SET aktif = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'ii', $statusBaru, $id);
    mysqli_stmt_execute($stmt);

    setFlash('sukses', $statusBaru
        ? 'Promosi "' . $lama['judul'] . '" diaktifkan.'
        : 'Promosi "' . $lama['judul'] . '" dinonaktifkan.');
    header('Location: promosi.php');
    exit;
}

/* ================= AKSI: HAPUS ================= */
if ($aksi === 'hapus') {

    $id = (int)($_POST['id'] ?? 0);

    $stmt = mysqli_prepare($koneksi, "SELECT * FROM promosi WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$lama || (!isAdmin() && (int)$lama['umkm_id'] !== (int)$user['umkm_id'])) {
        setFlash('gagal', 'Promosi tidak ditemukan / tidak punya akses.');
        header('Location: promosi.php'); exit;
    }

    // Detail relasi ikut terhapus otomatis karena ON DELETE CASCADE
    $stmt = mysqli_prepare($koneksi, "DELETE FROM promosi WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);

    setFlash('sukses', 'Promosi "' . $lama['judul'] . '" berhasil dihapus.');
    header('Location: promosi.php');
    exit;
}

header('Location: promosi.php');
exit;
