<?php
/**
 * ============================================
 * FORM TAMBAH / UBAH PROMOSI
 * ============================================
 * - Tanpa ?id -> mode Tambah
 * - ?id=3     -> mode Ubah
 * Pemilik hanya bisa memilih produk miliknya sendiri.
 * Admin memilih UMKM, lalu kotak produk difilter dengan JavaScript
 * sesuai UMKM yang dipilih (tanpa API, produk sudah dimuat semua).
 */
require_once 'config/koneksi.php';
wajibLogin();

$user = userLogin();

/* ---------- Mode Ubah ---------- */
$promosi = [
    'id' => '', 'judul' => '', 'deskripsi' => '', 'diskon' => 10,
    'tanggal_mulai' => date('Y-m-d'),
    'tanggal_selesai' => date('Y-m-d', strtotime('+7 days')),
    'aktif' => 1, 'umkm_id' => '',
];
$produkTerpilih = []; // id produk yang sudah dipilih (mode ubah)

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    $stmt = mysqli_prepare($koneksi, "SELECT * FROM promosi WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$lama) {
        setFlash('gagal', 'Promosi tidak ditemukan.');
        header('Location: promosi.php');
        exit;
    }
    if (!isAdmin() && (int)$lama['umkm_id'] !== (int)$user['umkm_id']) {
        setFlash('gagal', 'Anda tidak punya akses ke promosi ini.');
        header('Location: promosi.php');
        exit;
    }

    $promosi = $lama;

    // Produk yang sudah dipilih
    $stmt = mysqli_prepare($koneksi,
        "SELECT produk_id FROM promosi_produk WHERE promosi_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($hasil)) {
        $produkTerpilih[] = (int)$row['produk_id'];
    }
}

/* ---------- Daftar UMKM (untuk admin) ---------- */
$umkmList = [];
if (isAdmin()) {
    $hasil = mysqli_query($koneksi, "SELECT id, nama FROM umkm ORDER BY nama ASC");
    while ($row = mysqli_fetch_assoc($hasil)) $umkmList[] = $row;
}

/* ---------- Daftar produk (sesuai peran) ---------- */
// Admin: semua produk (dikelompokkan per UMKM di tampilan)
// Pemilik: hanya produk miliknya
$produkList = [];
if (isAdmin()) {
    $sqlProduk = "SELECT p.id, p.nama, p.harga, p.status, p.umkm_id, u.nama AS nama_umkm
                  FROM produk p JOIN umkm u ON u.id = p.umkm_id
                  WHERE p.status != 'NONAKTIF'
                  ORDER BY u.nama ASC, p.nama ASC";
} else {
    $sqlProduk = "SELECT p.id, p.nama, p.harga, p.status, p.umkm_id, u.nama AS nama_umkm
                  FROM produk p JOIN umkm u ON u.id = p.umkm_id
                  WHERE p.status != 'NONAKTIF' AND p.umkm_id = " . (int)$user['umkm_id'] . "
                  ORDER BY p.nama ASC";
}
$hasil = mysqli_query($koneksi, $sqlProduk);
while ($row = mysqli_fetch_assoc($hasil)) {
    $produkList[] = $row;
}

$judulHalaman = isset($_GET['id']) ? 'Ubah Promosi' : 'Buat Promosi Baru';
$subJudul     = 'Promosi hanya berlaku di antara tanggal mulai dan tanggal selesai';
$menuAktif    = 'promosi';
require_once 'includes/header_app.php';
?>

<div class="kartu" style="max-width:640px">
    <div class="kartu-kepala">
        <div>
            <h3><?= isset($_GET['id']) ? '&#9998; Ubah Promosi' : '&#128227; Buat Promosi' ?></h3>
            <p>Atur periode aktif dan pilih produk yang ikut didiskon.</p>
        </div>
        <a href="promosi.php" class="btn btn-outline btn-kecil">&larr; Batal</a>
    </div>

    <div class="kartu-isi">
        <form method="POST" action="promosi_proses.php">

            <input type="hidden" name="aksi" value="<?= isset($_GET['id']) ? 'ubah' : 'tambah' ?>">
            <input type="hidden" name="id"   value="<?= e($promosi['id']) ?>">

            <!-- Admin memilih UMKM pemilik promosi -->
            <?php if (isAdmin()): ?>
                <div class="baris-form">
                    <label>UMKM Pemilik <span style="color:var(--merah)">*</span></label>
                    <select name="umkm_id" id="pilih-umkm" required
                            onchange="filterProduk(this.value)">
                        <option value="">-- Pilih UMKM --</option>
                        <?php foreach ($umkmList as $u): ?>
                            <option value="<?= (int)$u['id'] ?>"
                                <?= (int)$promosi['umkm_id'] === (int)$u['id'] ? 'selected' : '' ?>>
                                <?= e($u['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="baris-form">
                <label>Judul Promosi <span style="color:var(--merah)">*</span></label>
                <input type="text" name="judul" required maxlength="150"
                       placeholder="misal: Promo Kopi Pagi"
                       value="<?= e($promosi['judul']) ?>">
            </div>

            <div class="baris-form">
                <label>Deskripsi <small>(opsional)</small></label>
                <textarea name="deskripsi" rows="2"
                          placeholder="Keterangan singkat promosi"><?= e($promosi['deskripsi']) ?></textarea>
            </div>

            <div class="baris-3">
                <div class="baris-form">
                    <label>Diskon (%) <span style="color:var(--merah)">*</span></label>
                    <input type="number" name="diskon" required min="1" max="100"
                           value="<?= (int)$promosi['diskon'] ?>">
                </div>
                <div class="baris-form">
                    <label>Tanggal Mulai <span style="color:var(--merah)">*</span></label>
                    <input type="date" name="tanggal_mulai" required
                           value="<?= e($promosi['tanggal_mulai']) ?>">
                </div>
                <div class="baris-form">
                    <label>Tanggal Selesai <span style="color:var(--merah)">*</span></label>
                    <input type="date" name="tanggal_selesai" required min="<?= e($promosi['tanggal_mulai']) ?>"
                           value="<?= e($promosi['tanggal_selesai']) ?>">
                </div>
            </div>

            <div class="baris-form">
                <label>
                    Produk yang Dipromosikan <span style="color:var(--merah)">*</span>
                    <small>(centang satu atau lebih)</small>
                </label>

                <div class="pilih-produk" id="daftar-produk">
                    <?php foreach ($produkList as $p): ?>
                        <label data-umkm="<?= (int)$p['umkm_id'] ?>"
                               style="<?= isAdmin() && (int)$promosi['umkm_id'] > 0 && (int)$p['umkm_id'] !== (int)$promosi['umkm_id'] ? 'display:none' : '' ?>">
                            <input type="checkbox" name="produk[]"
                                   value="<?= (int)$p['id'] ?>"
                                   <?= in_array((int)$p['id'], $produkTerpilih) ? 'checked' : '' ?>>
                            <span style="flex:1">
                                <?= e($p['nama']) ?>
                                <?php if (isAdmin()): ?>
                                    <small style="color:var(--abu)">&bull; <?= e($p['nama_umkm']) ?></small>
                                <?php endif; ?>
                            </span>
                            <span style="color:var(--abu); font-size:12px"><?= rupiah($p['harga']) ?></span>
                        </label>
                    <?php endforeach; ?>

                    <?php if (count($produkList) === 0): ?>
                        <p style="font-size:12.5px; color:var(--abu); text-align:center; padding:14px">
                            Belum ada produk aktif. Tambahkan produk terlebih dahulu.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="baris-form" style="display:flex; align-items:center; gap:10px">
                <input type="checkbox" name="aktif" value="1" id="aktif-promosi"
                       style="width:16px; height:16px; accent-color:var(--hijau)"
                       <?= $promosi['aktif'] ? 'checked' : '' ?>>
                <label for="aktif-promosi" style="margin:0">
                    Promosi aktif
                    <small>(lepas centang untuk menyimpan tanpa berlaku)</small>
                </label>
            </div>

            <div style="display:flex; gap:8px; margin-top:18px">
                <button type="submit" class="btn btn-hijau">
                    <?= isset($_GET['id']) ? '&#128190; Simpan Perubahan' : '&#128227; Buat Promosi' ?>
                </button>
                <a href="promosi.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php if (isAdmin()): ?>
<script>
// Fungsi kecil: tampilkan hanya produk milik UMKM yang dipilih (untuk admin)
function filterProduk(umkmId) {
    var semuaLabel = document.querySelectorAll('#daftar-produk label[data-umkm]');
    semuaLabel.forEach(function (label) {
        if (umkmId === '') {
            label.style.display = 'none'; // belum pilih UMKM -> sembunyikan semua
        } else {
            label.style.display = (label.dataset.umkm === String(umkmId)) ? 'flex' : 'none';
        }
    });
}
// Saat halaman terbuka (mode Ubah), langsung filter sesuai UMKM terpilih
document.addEventListener('DOMContentLoaded', function () {
    var pilih = document.getElementById('pilih-umkm');
    if (pilih && pilih.value !== '') filterProduk(pilih.value);
});
</script>
<?php endif; ?>

<?php require_once 'includes/footer_app.php'; ?>
