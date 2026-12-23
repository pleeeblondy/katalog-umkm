<?php
/**
 * ============================================
 * KELOLA PRODUK (daftar produk milik UMKM)
 * ============================================
 * - Pemilik UMKM : hanya melihat produknya sendiri
 * - Admin        : melihat semua produk (ada kolom UMKM)
 * Tambah/Ubah -> produk_form.php
 * Hapus       -> form kecil menuju produk_proses.php (dengan konfirmasi JS)
 */
require_once 'config/koneksi.php';
wajibLogin();

$user = userLogin();

/* ---------- Filter dari URL ---------- */
$cari  = isset($_GET['cari'])   ? trim($_GET['cari'])   : '';
$ads   = isset($_GET['status']) ? $_GET['status']       : 'semua'; // 'status' bentrok dengan session? tidak, aman

/* ---------- Menyusun query sesuai peran ---------- */
$where  = [];
$params = [];
$types  = '';

if (isAdmin()) {
    // Admin melihat semua produk
} else {
    $where[]  = "p.umkm_id = ?";
    $types   .= 'i';
    $params[] = $user['umkm_id'];
}
if ($cari !== '') {
    $where[]  = "p.nama LIKE ?";
    $types   .= 's';
    $params[] = "%$cari%";
}
if ($ads !== 'semua' && in_array($ads, ['DRAFT', 'AKTIF', 'NONAKTIF'])) {
    $where[]  = "p.status = ?";
    $types   .= 's';
    $params[] = $ads;
}

$sql = "SELECT p.*, k.nama AS nama_kategori, u.nama AS nama_umkm
        FROM produk p
        LEFT JOIN kategori k ON k.id = p.kategori_id
        JOIN umkm u          ON u.id = p.umkm_id";
if (count($where) > 0) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY p.created_at DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$judulHalaman = 'Kelola Data Produk';
$subJudul     = 'Tambah, ubah, dan hapus produk';
$menuAktif    = 'produk';
require_once 'includes/header_app.php';
?>

<!-- Tombol utama -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px">
    <form method="GET" action="produk.php" style="display:flex; gap:8px; flex-wrap:wrap">
        <input type="text" name="cari" placeholder="Cari produk..."
               value="<?= e($cari) ?>"
               style="border:1px solid #cbd5e1; border-radius:9px; padding:8px 12px; font-size:13.5px; width:220px">
        <select name="status" onchange="this.form.submit()"
                style="border:1px solid #cbd5e1; border-radius:9px; padding:8px 10px; font-size:13px">
            <option value="semua"    <?= $ads === 'semua'    ? 'selected' : '' ?>>Semua Status</option>
            <option value="AKTIF"    <?= $ads === 'AKTIF'    ? 'selected' : '' ?>>Aktif</option>
            <option value="DRAFT"    <?= $ads === 'DRAFT'    ? 'selected' : '' ?>>Draft</option>
            <option value="NONAKTIF" <?= $ads === 'NONAKTIF' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="btn btn-outline btn-kecil">Cari</button>
    </form>

    <a href="produk_form.php" class="btn btn-hijau">&#10133; Tambah Produk</a>
</div>

<!-- Tabel produk -->
<div class="kartu">
    <div class="kartu-isi tabel-wrap" style="padding:0">
        <table class="tabel">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Produk</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Dilihat</th>
                    <th style="text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $nomor = 1; ?>
            <?php while ($p = mysqli_fetch_assoc($hasil)): ?>
                <tr>
                    <td class="no"><?= $nomor++ ?></td>
                    <td>
                        <div class="foto-mini-plus">
                            <?php if (!empty($p['foto'])): ?>
                                <img class="foto-mini" src="assets/img/produk/<?= e($p['foto']) ?>" alt="">
                            <?php else: ?>
                                <div class="foto-mini" style="display:flex;align-items:center;justify-content:center">&#128230;</div>
                            <?php endif; ?>
                            <div>
                                <strong style="font-size:13.5px"><?= e($p['nama']) ?></strong>
                                <div style="font-size:11.5px; color:var(--abu)">
                                    <?= e($p['nama_kategori'] ?? 'Tanpa kategori') ?>
                                    <?php if (isAdmin()): ?>
                                        &bull; UMKM: <strong><?= e($p['nama_umkm']) ?></strong>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td><strong><?= rupiah($p['harga']) ?></strong></td>
                    <td><?= (int)$p['stok'] ?></td>
                    <td>
                        <?php if ($p['status'] === 'AKTIF'): ?>
                            <span class="badge aktif">&#10004; Aktif</span>
                        <?php elseif ($p['status'] === 'DRAFT'): ?>
                            <span class="badge draft">&#9998; Draft</span>
                        <?php else: ?>
                            <span class="badge nonaktif">&#128683; Nonaktif</span>
                        <?php endif; ?>
                    </td>
                    <td>&#128065; <?= (int)$p['jumlah_dilihat'] ?></td>
                    <td class="td-aksi">
                        <a href="produk_form.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline btn-kecil">&#9998; Ubah</a>

                        <!-- Hapus: form + konfirmasi JavaScript -->
                        <form method="POST" action="produk_proses.php" class="form-hapus" style="display:inline">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id"   value="<?= (int)$p['id'] ?>">
                            <button type="submit" class="btn btn-merah btn-kecil">&#128465; Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>

            <?php if ($nomor === 1): ?>
                <tr>
                    <td colspan="7" style="text-align:center; padding:36px; color:var(--abu)">
                        <div style="font-size:34px">&#128230;</div>
                        <strong>Belum ada produk</strong>
                        <p style="font-size:12.5px">Klik tombol "Tambah Produk" untuk membuat produk pertama Anda.</p>
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<p style="font-size:12px; color:var(--abu)">
    Produk dengan status <strong>Aktif</strong> tampil di katalog pengunjung.
    Status <strong>Draft</strong> dan <strong>Nonaktif</strong> tidak tampil.
</p>

<?php require_once 'includes/footer_app.php'; ?>
