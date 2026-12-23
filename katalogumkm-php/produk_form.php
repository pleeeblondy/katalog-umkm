<?php
/**
 * ============================================
 * FORM TAMBAH / UBAH PRODUK
 * ============================================
 * - Tanpa ?id  -> mode Tambah
 * - ?id=5      -> mode Ubah (data lama diambil dari database)
 * Diproses oleh produk_proses.php (dengan upload foto).
 */
require_once 'config/koneksi.php';
wajibLogin();

$user = userLogin();

/* ---------- Ambil data untuk dropdown ---------- */
$kategoriList = mysqli_query($koneksi, "SELECT id, nama FROM kategori ORDER BY nama ASC");

// Admin boleh memilih UMKM pemilik produk; pemilik otomatis miliknya sendiri
$umkmList = null;
if (isAdmin()) {
    $umkmList = mysqli_query($koneksi, "SELECT id, nama FROM umkm ORDER BY nama ASC");
}

/* ---------- Mode Ubah: ambil data lama ---------- */
$produk = [
    'id' => '', 'nama' => '', 'deskripsi' => '', 'harga' => '', 'stok' => 0,
    'foto' => '', 'status' => 'AKTIF', 'kategori_id' => '', 'umkm_id' => '',
];
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    $stmt = mysqli_prepare($koneksi,
        "SELECT * FROM produk WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $produkLama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$produkLama) {
        setFlash('gagal', 'Produk tidak ditemukan.');
        header('Location: produk.php');
        exit;
    }

    // Pemilik tidak boleh mengubah produk milik UMKM lain
    if (!isAdmin() && (int)$produkLama['umkm_id'] !== (int)$user['umkm_id']) {
        setFlash('gagal', 'Anda tidak punya akses ke produk ini.');
        header('Location: produk.php');
        exit;
    }

    $produk = $produkLama;
}

$judulHalaman = isset($_GET['id']) ? 'Ubah Produk' : 'Tambah Produk Baru';
$subJudul     = isset($_GET['id']) ? 'Perbarui data produk' : 'Produk status Aktif langsung tampil di katalog';
$menuAktif    = 'produk';
require_once 'includes/header_app.php';
?>

<div class="kartu" style="max-width:640px">
    <div class="kartu-kepala">
        <div>
            <h3><?= isset($_GET['id']) ? '&#9998; Ubah Produk' : '&#10133; Tambah Produk' ?></h3>
            <p>Isi data dengan lengkap. Foto opsional (maks 5 MB).</p>
        </div>
        <a href="produk.php" class="btn btn-outline btn-kecil">&larr; Batal</a>
    </div>

    <div class="kartu-isi">
        <!-- enctype="multipart/form-data" WAJIB kalau form ada upload file -->
        <form method="POST" action="produk_proses.php" enctype="multipart/form-data">

            <input type="hidden" name="aksi" value="<?= isset($_GET['id']) ? 'ubah' : 'tambah' ?>">
            <input type="hidden" name="id"   value="<?= e($produk['id']) ?>">

            <!-- Admin memilih UMKM pemilik produk -->
            <?php if (isAdmin()): ?>
                <div class="baris-form">
                    <label>UMKM Pemilik <span style="color:var(--merah)">*</span></label>
                    <select name="umkm_id" required>
                        <option value="">-- Pilih UMKM --</option>
                        <?php while ($u = mysqli_fetch_assoc($umkmList)): ?>
                            <option value="<?= (int)$u['id'] ?>"
                                <?= (int)$produk['umkm_id'] === (int)$u['id'] ? 'selected' : '' ?>>
                                <?= e($u['nama']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="baris-form">
                <label>Nama Produk <span style="color:var(--merah)">*</span></label>
                <input type="text" name="nama" required maxlength="150"
                       placeholder="misal: Arabika Gayo 250g"
                       value="<?= e($produk['nama']) ?>">
            </div>

            <div class="baris-form">
                <label>Deskripsi <small>(opsional)</small></label>
                <textarea name="deskripsi" rows="3"
                          placeholder="Jelaskan produk, rasa, keunggulan, dsb."><?= e($produk['deskripsi']) ?></textarea>
            </div>

            <div class="baris-2">
                <div class="baris-form">
                    <label>Harga (Rp) <span style="color:var(--merah)">*</span></label>
                    <input type="number" name="harga" required min="1" placeholder="65000"
                           value="<?= e($produk['harga']) ?>">
                </div>
                <div class="baris-form">
                    <label>Stok <span style="color:var(--merah)">*</span></label>
                    <input type="number" name="stok" required min="0"
                           value="<?= (int)$produk['stok'] ?>">
                </div>
            </div>

            <div class="baris-2">
                <div class="baris-form">
                    <label>Kategori</label>
                    <select name="kategori_id">
                        <option value="">Tanpa kategori</option>
                        <?php
                        mysqli_data_seek($kategoriList, 0); // reset pointer dropdown
                        while ($k = mysqli_fetch_assoc($kategoriList)): ?>
                            <option value="<?= (int)$k['id'] ?>"
                                <?= (int)$produk['kategori_id'] === (int)$k['id'] ? 'selected' : '' ?>>
                                <?= e($k['nama']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="baris-form">
                    <label>Status</label>
                    <select name="status">
                        <option value="AKTIF"    <?= $produk['status'] === 'AKTIF'    ? 'selected' : '' ?>>Aktif (terpublikasi)</option>
                        <option value="DRAFT"    <?= $produk['status'] === 'DRAFT'    ? 'selected' : '' ?>>Draft (belum tampil)</option>
                        <option value="NONAKTIF" <?= $produk['status'] === 'NONAKTIF' ? 'selected' : '' ?>>Nonaktif (disembunyikan)</option>
                    </select>
                </div>
            </div>

            <div class="baris-form">
                <label>Foto Produk</label>

                <!-- Preview foto (diperbarui oleh script.js saat file dipilih) -->
                <img id="preview-foto"
                     src="<?= !empty($produk['foto']) ? 'assets/img/produk/' . e($produk['foto']) : '' ?>"
                     alt="Preview foto"
                     style="<?= empty($produk['foto']) ? 'display:none' : '' ?>;
                             width:140px; height:140px; object-fit:cover;
                             border-radius:10px; border:1px solid var(--garis); margin-bottom:10px">

                <input type="file" name="foto" id="input-foto" accept="image/*">
                <p style="font-size:11.5px; color:var(--abu); margin-top:5px">
                    JPG / PNG / WebP, maksimal 5 MB.
                    <?= !empty($produk['foto']) ? 'Biarkan kosong jika tidak ingin mengganti foto.' : '' ?>
                </p>
            </div>

            <div style="display:flex; gap:8px; margin-top:18px">
                <button type="submit" class="btn btn-hijau">
                    <?= isset($_GET['id']) ? '&#128190; Simpan Perubahan' : '&#10133; Tambahkan Produk' ?>
                </button>
                <a href="produk.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer_app.php'; ?>
