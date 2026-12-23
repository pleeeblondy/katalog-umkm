<?php
/**
 * ============================================
 * KATALOG DIGITAL (halaman publik / pengunjung)
 * ============================================
 * Fitur: melihat katalog, mencari produk, filter kategori & harga,
 * urutan (terpopuler/terbaru/harga), banner promosi aktif, status stok.
 * Tidak perlu login untuk melihat halaman ini.
 */
require_once 'config/koneksi.php';

/* ---------- 1. Ambil filter dari URL (GET) ---------- */
$q        = isset($_GET['q'])        ? trim($_GET['q'])        : '';
$kategori = isset($_GET['kategori']) ? (int)$_GET['kategori']  : 0;
$harga    = isset($_GET['harga'])    ? $_GET['harga']          : 'semua';
$urut     = isset($_GET['urut'])     ? $_GET['urut']           : 'terpopuler';
$promo    = isset($_GET['promo'])    ? (int)$_GET['promo']     : 0;

/* ---------- 2. Daftar kategori (untuk tombol filter) ---------- */
$kategoriList = [];
$hasil = mysqli_query($koneksi,
    "SELECT k.id, k.nama,
            (SELECT COUNT(*) FROM produk p
              WHERE p.kategori_id = k.id AND p.status = 'AKTIF') AS jumlah
     FROM kategori k
     ORDER BY k.nama ASC");
while ($row = mysqli_fetch_assoc($hasil)) {
    $kategoriList[] = $row;
}

/* ---------- 3. Promosi yang sedang berjalan (untuk banner) ---------- */
$promosiAktif = [];
$hasil = mysqli_query($koneksi,
    "SELECT pr.*, u.nama AS nama_umkm,
            (SELECT COUNT(*) FROM promosi_produk pp WHERE pp.promosi_id = pr.id) AS jumlah_produk
     FROM promosi pr
     JOIN umkm u ON u.id = pr.umkm_id
     WHERE pr.aktif = 1
       AND CURDATE() >= pr.tanggal_mulai
       AND CURDATE() <= pr.tanggal_selesai
     ORDER BY pr.id DESC");
while ($row = mysqli_fetch_assoc($hasil)) {
    $promosiAktif[] = $row;
}

/* ---------- 4. Menyusun filter produk (kondisi WHERE) ---------- */
$where  = ["p.status = 'AKTIF'"];   // hanya produk yang sudah dipublikasikan
$params = [];                        // nilai untuk prepared statement
$types  = '';                        // tipe data tiap nilai (s = string, i = integer)

if ($q !== '') {
    $where[]  = "p.nama LIKE ?";
    $types   .= 's';
    $params[] = "%$q%";
}
if ($kategori > 0) {
    $where[]  = "p.kategori_id = ?";
    $types   .= 'i';
    $params[] = $kategori;
}
if ($promo > 0) {
    $where[]  = "EXISTS (SELECT 1 FROM promosi_produk pp WHERE pp.produk_id = p.id AND pp.promosi_id = ?)";
    $types   .= 'i';
    $params[] = $promo;
}

// Preset filter harga
if ($harga === 'u25')    { $where[] = "p.harga < 25000"; }
if ($harga === '25-50')  { $where[] = "p.harga BETWEEN 25000 AND 50000"; }
if ($harga === '50-100') { $where[] = "p.harga BETWEEN 50000 AND 100000"; }
if ($harga === 'a100')   { $where[] = "p.harga > 100000"; }

// Urutan tampil (whitelist, agar aman dari SQL injection)
$urutanSQL = "p.jumlah_dilihat DESC";                 // default: terpopuler
if ($urut === 'terbaru')    { $urutanSQL = "p.created_at DESC"; }
if ($urut === 'harga-asc')  { $urutanSQL = "p.harga ASC"; }
if ($urut === 'harga-desc') { $urutanSQL = "p.harga DESC"; }

/* ---------- 5. Query produk + join UMKM & kategori ---------- */
$sql = "SELECT p.*, u.nama AS nama_umkm, u.status AS status_umkm,
               k.nama AS nama_kategori
        FROM produk p
        JOIN umkm u      ON u.id = p.umkm_id
        LEFT JOIN kategori k ON k.id = p.kategori_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $urutanSQL";

$stmt = mysqli_prepare($koneksi, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$hasilProduk = mysqli_stmt_get_result($stmt);

/* ---------- 6. Promosi berjalan per produk (untuk hitung harga promo) ---------- */
// Format: $promoPerProduk[produk_id] = ['diskon' => 15, 'judul' => 'Promo Kopi Pagi']
$promoPerProduk = [];
$hasil = mysqli_query($koneksi,
    "SELECT pp.produk_id, pr.diskon, pr.judul
     FROM promosi_produk pp
     JOIN promosi pr ON pr.id = pp.promosi_id
     WHERE pr.aktif = 1
       AND CURDATE() >= pr.tanggal_mulai
       AND CURDATE() <= pr.tanggal_selesai");
while ($row = mysqli_fetch_assoc($hasil)) {
    $promoPerProduk[$row['produk_id']] = $row; // kalau produk punya banyak promo, ambil yang pertama
}

$judulPublik = 'Katalog Digital';
require_once 'includes/header_publik.php';
?>

<!-- ===== Banner promosi berjalan ===== -->
<?php if (count($promosiAktif) > 0): ?>
<div class="banner-promosi">
    <?php foreach ($promosiAktif as $pr): ?>
        <a href="index.php?promo=<?= (int)$pr['id'] ?>"
           class="<?= $promo === (int)$pr['id'] ? 'terpilih' : '' ?>">
            <div class="atas">
                <span class="badge promo">&#37; Diskon <?= (int)$pr['diskon'] ?>%</span>
                <small style="color:var(--abu)"><?= e($pr['nama_umkm']) ?></small>
            </div>
            <strong><?= e($pr['judul']) ?></strong>
            <div class="tgl">&#128197; <?= periodeIndo($pr['tanggal_mulai'], $pr['tanggal_selesai']) ?></div>
            <div class="jumlah"><?= (int)$pr['jumlah_produk'] ?> produk promo &rarr; klik untuk lihat</div>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ===== Filter kategori + harga + urutan ===== -->
<div class="chips">
    <span class="label">Kategori:</span>

    <a href="index.php?<?= http_build_query(array_merge($_GET, ['kategori' => 0])) ?>"
       class="<?= $kategori === 0 ? 'aktif' : '' ?>">Semua</a>

    <?php foreach ($kategoriList as $k): ?>
        <a href="index.php?<?= http_build_query(array_merge($_GET, ['kategori' => $k['id']])) ?>"
           class="<?= $kategori === (int)$k['id'] ? 'aktif' : '' ?>">
            <?= e($k['nama']) ?>
        </a>
    <?php endforeach; ?>

    <!-- Dropdown harga & urutan: disubmit otomatis saat dipilih -->
    <div class="filter-tambahan">
        <form method="GET" action="index.php" id="form-filter">
            <!-- Simpan filter lain agar tidak hilang -->
            <input type="hidden" name="q"        value="<?= e($q) ?>">
            <input type="hidden" name="kategori" value="<?= (int)$kategori ?>">
            <input type="hidden" name="promo"    value="<?= (int)$promo ?>">

            <select name="harga" onchange="document.getElementById('form-filter').submit()">
                <option value="semua"  <?= $harga === 'semua'  ? 'selected' : '' ?>>Semua Harga</option>
                <option value="u25"    <?= $harga === 'u25'    ? 'selected' : '' ?>>&lt; Rp 25.000</option>
                <option value="25-50"  <?= $harga === '25-50'  ? 'selected' : '' ?>>Rp 25.000 - 50.000</option>
                <option value="50-100" <?= $harga === '50-100' ? 'selected' : '' ?>>Rp 50.000 - 100.000</option>
                <option value="a100"   <?= $harga === 'a100'   ? 'selected' : '' ?>>&gt; Rp 100.000</option>
            </select>

            <select name="urut" onchange="document.getElementById('form-filter').submit()">
                <option value="terpopuler" <?= $urut === 'terpopuler' ? 'selected' : '' ?>>Terpopuler</option>
                <option value="terbaru"    <?= $urut === 'terbaru'    ? 'selected' : '' ?>>Terbaru</option>
                <option value="harga-asc"  <?= $urut === 'harga-asc'  ? 'selected' : '' ?>>Harga Terendah</option>
                <option value="harga-desc" <?= $urut === 'harga-desc' ? 'selected' : '' ?>>Harga Tertinggi</option>
            </select>
        </form>
    </div>
</div>

<?php if ($promo > 0): ?>
    <div class="notif sukses" style="width:fit-content">
        Menampilkan produk dari promosi yang dipilih.
        <a href="index.php?<?= http_build_query(array_merge($_GET, ['promo' => 0])) ?>">[bersihkan]</a>
    </div>
<?php endif; ?>

<!-- ===== Grid produk ===== -->
<?php
$totalProduk = mysqli_num_rows($hasilProduk);
if ($totalProduk === 0):
?>
    <div class="kosong-box">
        <div class="ikon">&#128230;</div>
        <strong>Produk tidak ditemukan</strong>
        <p>Coba ubah kata kunci pencarian atau reset filter.</p>
        <a href="index.php" class="btn btn-outline btn-kecil" style="margin-top:10px">Reset Filter</a>
    </div>
<?php else: ?>
    <div class="grid-produk">
        <?php while ($p = mysqli_fetch_assoc($hasilProduk)): ?>
            <?php
                // Hitung harga promo (kalau produk ikut promosi yang berjalan)
                $hargaPromo = null;
                if (isset($promoPerProduk[$p['id']])) {
                    $pr = $promoPerProduk[$p['id']];
                    $hargaPromo = (int) round($p['harga'] * (100 - $pr['diskon']) / 100);
                }
            ?>
            <a class="kartu-produk" href="detail.php?id=<?= (int)$p['id'] ?>">

                <!-- Foto produk -->
                <div class="foto">
                    <?php if (!empty($p['foto'])): ?>
                        <img src="assets/img/produk/<?= e($p['foto']) ?>" alt="<?= e($p['nama']) ?>">
                    <?php else: ?>
                        <div class="kosong">&#128230;</div>
                    <?php endif; ?>

                    <?php if ($hargaPromo !== null): ?>
                        <span class="label-promo">-<?= (int)$promoPerProduk[$p['id']]['diskon'] ?>%</span>
                    <?php endif; ?>

                    <?php if ((int)$p['stok'] === 0): ?>
                        <div class="stok-habis"><span>Stok Habis</span></div>
                    <?php endif; ?>
                </div>

                <!-- Info produk -->
                <div class="isi">
                    <div class="nama"><?= e($p['nama']) ?></div>
                    <div class="umkm">
                        &#12796; <?= e($p['nama_umkm']) ?>
                        <?php if ($p['status_umkm'] === 'Terverifikasi'): ?>
                            <span class="centang">&#10004;</span>
                        <?php endif; ?>
                    </div>

                    <div class="harga">
                        <?php if ($hargaPromo !== null): ?>
                            <span class="promo-warna"><?= rupiah($hargaPromo) ?></span>
                            <span class="coret"><?= rupiah($p['harga']) ?></span>
                        <?php else: ?>
                            <?= rupiah($p['harga']) ?>
                        <?php endif; ?>
                    </div>

                    <div class="bawah">
                        <span class="kat"><?= e($p['nama_kategori'] ?? 'Lainnya') ?></span>
                        <span>&#128065; <?= (int)$p['jumlah_dilihat'] ?></span>
                    </div>
                </div>
            </a>
        <?php endwhile; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer_publik.php'; ?>
