<?php
/**
 * ============================================
 * KELOLA KATEGORI
 * ============================================
 * Form di atas untuk tambah/ubah, tabel di bawah untuk daftar.
 * Tambah : kategori.php (form kosong)
 * Ubah   : kategori.php?edit=3 (form terisi)
 * Hapus  -> kategori_proses.php aksi=hapus
 */
require_once 'config/koneksi.php';
wajibLogin();

/* ---------- Mode Ubah (form terisi) ---------- */
$edit = null;
if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM kategori WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $idEdit);
    mysqli_stmt_execute($stmt);
    $edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

/* ---------- Daftar kategori + jumlah produk ---------- */
$kategoriList = [];
$hasil = mysqli_query($koneksi,
    "SELECT k.*,
            (SELECT COUNT(*) FROM produk p WHERE p.kategori_id = k.id) AS jumlah_produk
     FROM kategori k
     ORDER BY k.nama ASC");
while ($row = mysqli_fetch_assoc($hasil)) {
    $kategoriList[] = $row;
}

$judulHalaman = 'Kategori Produk';
$subJudul     = 'Kelompokkan produk agar mudah dicari pengunjung';
$menuAktif    = 'kategori';
require_once 'includes/header_app.php';
?>

<div class="stat-2" style="grid-template-columns: 380px 1fr">

    <!-- Form tambah / ubah kategori -->
    <div class="kartu" style="align-self:start">
        <div class="kartu-kepala">
            <div>
                <h3><?= $edit ? '&#9998; Ubah Kategori' : '&#10133; Tambah Kategori' ?></h3>
                <p>Nama kategori harus unik</p>
            </div>
        </div>
        <div class="kartu-isi">
            <form method="POST" action="kategori_proses.php">
                <input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>">
                <input type="hidden" name="id"   value="<?= e($edit['id'] ?? '') ?>">

                <div class="baris-form">
                    <label>Nama Kategori <span style="color:var(--merah)">*</span></label>
                    <input type="text" name="nama" required maxlength="100"
                           placeholder="misal: Minuman, Fashion, Kerajinan"
                           value="<?= e($edit['nama'] ?? '') ?>">
                </div>

                <div style="display:flex; gap:8px">
                    <button type="submit" class="btn btn-hijau">
                        <?= $edit ? '&#128190; Simpan' : '&#10133; Tambahkan' ?>
                    </button>
                    <?php if ($edit): ?>
                        <a href="kategori.php" class="btn btn-outline">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Daftar kategori -->
    <div class="kartu">
        <div class="kartu-kepala">
            <div>
                <h3>Daftar Kategori</h3>
                <p><?= count($kategoriList) ?> kategori tersedia</p>
            </div>
        </div>
        <div class="kartu-isi tabel-wrap" style="padding:0">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Kategori</th>
                        <th>Jumlah Produk</th>
                        <th style="text-align:right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kategoriList as $i => $k): ?>
                        <tr>
                            <td class="no"><?= $i + 1 ?></td>
                            <td>
                                <strong>&#127991; <?= e($k['nama']) ?></strong>
                            </td>
                            <td><?= (int)$k['jumlah_produk'] ?> produk</td>
                            <td class="td-aksi">
                                <a href="kategori.php?edit=<?= (int)$k['id'] ?>" class="btn btn-outline btn-kecil">&#9998; Ubah</a>

                                <!-- Tidak bisa hapus kalau masih dipakai produk -->
                                <?php if ((int)$k['jumlah_produk'] > 0): ?>
                                    <button type="button" class="btn btn-merah btn-kecil" disabled
                                            title="Kategori masih dipakai <?= (int)$k['jumlah_produk'] ?> produk">
                                        &#128465; Hapus
                                    </button>
                                <?php else: ?>
                                    <form method="POST" action="kategori_proses.php" class="form-hapus" style="display:inline">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id"   value="<?= (int)$k['id'] ?>">
                                        <button type="submit" class="btn btn-merah btn-kecil">&#128465; Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (count($kategoriList) === 0): ?>
                        <tr>
                            <td colspan="4" style="text-align:center; padding:36px; color:var(--abu)">
                                Belum ada kategori. Buat kategori pertama di form sebelah kiri.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer_app.php'; ?>
