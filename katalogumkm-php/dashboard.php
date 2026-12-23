<?php
/**
 * ============================================
 * DASHBOARD / STATISTIK (Fitur: Statistik Produk Terpopuler)
 * ============================================
 * - Admin   : statistik seluruh UMKM
 * - Pemilik : statistik UMKM-nya saja
 */
require_once 'config/koneksi.php';
wajibLogin();

$user  = userLogin();
$where = isAdmin() ? "" : " AND p.umkm_id = " . (int)$user['umkm_id'];

/* ---------- Kartu ringkasan ---------- */
$totalProduk   = 0;
$totalDilihat  = 0;
$stokHabis     = 0;
$kategoriDipakai = 0;
$promoBerjalan   = 0;

$hasil = mysqli_query($koneksi,
    "SELECT COUNT(*) AS total, COALESCE(SUM(jumlah_dilihat),0) AS dilihat,
            SUM(CASE WHEN stok = 0 THEN 1 ELSE 0 END) AS habis,
            COUNT(DISTINCT kategori_id) AS kategori_dipakai
     FROM produk p WHERE 1=1 $where");
$ringkas = mysqli_fetch_assoc($hasil);
$totalProduk     = (int)$ringkas['total'];
$totalDilihat    = (int)$ringkas['dilihat'];
$stokHabis       = (int)$ringkas['habis'];
$kategoriDipakai = (int)$ringkas['kategori_dipakai'];

// Promosi berjalan (aktif + dalam periode)
$sqlPromo = "SELECT COUNT(*) AS jml FROM promosi pr
             WHERE pr.aktif = 1 AND CURDATE() BETWEEN pr.tanggal_mulai AND pr.tanggal_selesai";
if (!isAdmin()) {
    $sqlPromo .= " AND pr.umkm_id = " . (int)$user['umkm_id'];
}
$promoBerjalan = (int) mysqli_fetch_assoc(mysqli_query($koneksi, $sqlPromo))['jml'];

/* ---------- Produk terpopuler (10 besar) ---------- */
$terpopuler = [];
$hasil = mysqli_query($koneksi,
    "SELECT p.id, p.nama, p.foto, p.harga, p.stok, p.jumlah_dilihat,
            k.nama AS nama_kategori, u.nama AS nama_umkm
     FROM produk p
     JOIN umkm u          ON u.id = p.umkm_id
     LEFT JOIN kategori k ON k.id = p.kategori_id
     WHERE 1=1 $where
     ORDER BY p.jumlah_dilihat DESC
     LIMIT 10");
while ($row = mysqli_fetch_assoc($hasil)) {
    $terpopuler[] = $row;
}
$maxDilihat = $totalProduk > 0 ? max(1, (int)$terpopuler[0]['jumlah_dilihat']) : 1;

/* ---------- Distribusi kategori ---------- */
if (!isAdmin()) {
    $sqlDistribusi = "SELECT k.nama, COUNT(p.id) AS jumlah
                      FROM kategori k
                      LEFT JOIN produk p ON p.kategori_id = k.id AND p.umkm_id = " . (int)$user['umkm_id'] . "
                      GROUP BY k.id, k.nama ORDER BY k.nama ASC";
} else {
    $sqlDistribusi = "SELECT k.nama, COUNT(p.id) AS jumlah
                      FROM kategori k
                      LEFT JOIN produk p ON p.kategori_id = k.id
                      GROUP BY k.id, k.nama ORDER BY k.nama ASC";
}
$distribusi = [];
$hasil = mysqli_query($koneksi, $sqlDistribusi);
while ($row = mysqli_fetch_assoc($hasil)) {
    $distribusi[] = $row;
}
$maxKategori = 1;
foreach ($distribusi as $d) {
    $maxKategori = max($maxKategori, (int)$d['jumlah']);
}

$judulHalaman = 'Statistik Produk Terpopuler';
$subJudul     = 'Pantau performa katalog UMKM';
$menuAktif    = 'dashboard';
require_once 'includes/header_app.php';
?>

<!-- Sapaan -->
<div class="kartu sambutan">
    <div class="avatar-besar">&#12796;</div>
    <div>
        <h2>Selamat datang, <?= e($user['nama']) ?></h2>
        <p>
            <?= isAdmin()
                ? 'Anda login sebagai Admin &mdash; statistik seluruh UMKM mitra.'
                : 'Statistik katalog untuk <strong>' . e($user['umkm_nama'] ?? '-') . '</strong> (' . e($user['umkm_status'] ?? '-') . ')' ?>
        </p>
    </div>
</div>

<!-- Kartu ringkasan -->
<div class="stat-4">
    <div class="stat-kartu">
        <div>
            <p class="teks">Total Produk</p>
            <p class="angka"><?= $totalProduk ?></p>
            <p class="teks"><?= $promoBerjalan ?> promosi berjalan</p>
        </div>
        <div class="ikon hijau">&#128230;</div>
    </div>
    <div class="stat-kartu">
        <div>
            <p class="teks">Total Dilihat</p>
            <p class="angka"><?= number_format($totalDilihat, 0, ',', '.') ?></p>
            <p class="teks">akumulasi kunjungan produk</p>
        </div>
        <div class="ikon teal">&#128065;</div>
    </div>
    <div class="stat-kartu">
        <div>
            <p class="teks">Promosi Aktif</p>
            <p class="angka"><?= $promoBerjalan ?></p>
            <p class="teks">dalam periode berjalan</p>
        </div>
        <div class="ikon kuning">&#128227;</div>
    </div>
    <div class="stat-kartu">
        <div>
            <p class="teks">Kategori Terpakai</p>
            <p class="angka"><?= $kategoriDipakai ?></p>
            <p class="teks">kategori terisi produk</p>
        </div>
        <div class="ikon lime">&#127991;</div>
    </div>
</div>

<div class="stat-2">
    <!-- Produk terpopuler -->
    <div class="kartu">
        <div class="kartu-kepala">
            <div>
                <h3>&#128293; Produk Terpopuler</h3>
                <p>Berdasarkan jumlah dilihat</p>
            </div>
        </div>
        <div class="kartu-isi">
            <?php if (count($terpopuler) === 0): ?>
                <p style="color:var(--abu); text-align:center; padding:20px">
                    Belum ada produk. Tambahkan produk terlebih dahulu.
                </p>
            <?php else: ?>
                <?php foreach ($terpopuler as $i => $p): ?>
                    <div class="baris-rank">
                        <span class="rank"><?= $i + 1 ?></span>
                        <?php if (!empty($p['foto'])): ?>
                            <img class="foto-mini" src="assets/img/produk/<?= e($p['foto']) ?>" alt="">
                        <?php else: ?>
                            <div class="foto-mini"></div>
                        <?php endif; ?>
                        <div class="tengah">
                            <div class="nama-bar">
                                <span>
                                    <?= e($p['nama']) ?>
                                    <small><?= e($p['nama_kategori'] ?? 'Tanpa kategori') ?> &bull; <?= e($p['nama_umkm']) ?></small>
                                </span>
                                <span class="nilai">&#128065; <?= (int)$p['jumlah_dilihat'] ?>x</span>
                            </div>
                            <div class="bar-latar">
                                <div class="bar-isi" style="width:<?= round((int)$p['jumlah_dilihat'] / $maxDilihat * 100) ?>%"></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div>
        <!-- Distribusi kategori -->
        <div class="kartu">
            <div class="kartu-kepala">
                <div>
                    <h3>&#127991; Distribusi Kategori</h3>
                    <p>Jumlah produk per kategori</p>
                </div>
            </div>
            <div class="kartu-isi">
                <?php foreach ($distribusi as $d): ?>
                    <div class="baris-rank">
                        <div class="tengah">
                            <div class="nama-bar">
                                <span><?= e($d['nama']) ?></span>
                                <span class="nilai"><?= (int)$d['jumlah'] ?> produk</span>
                            </div>
                            <div class="bar-latar">
                                <div class="bar-isi" style="width:<?= round((int)$d['jumlah'] / $maxKategori * 100) ?>%"></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Kondisi stok -->
        <div class="kartu">
            <div class="kartu-kepala">
                <div>
                    <h3>&#128200; Kondisi Stok</h3>
                    <p>Produk tersedia vs stok habis</p>
                </div>
            </div>
            <div class="kartu-isi kondisi-stok">
                <div class="box ada">
                    <p class="angka"><?= $totalProduk - $stokHabis ?></p>
                    <p class="ket">Produk tersedia (stok &gt; 0)</p>
                </div>
                <div class="box habis">
                    <p class="angka"><?= $stokHabis ?></p>
                    <p class="ket">Produk stok habis</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel produk terpopuler -->
<div class="kartu">
    <div class="kartu-kepala">
        <div>
            <h3>Detail Produk Terpopuler</h3>
            <p>Peringkat lengkap berdasarkan jumlah dilihat</p>
        </div>
    </div>
    <div class="kartu-isi tabel-wrap">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th style="text-align:right">Dilihat</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($terpopuler as $i => $p): ?>
                    <tr>
                        <td class="no">#<?= $i + 1 ?></td>
                        <td><strong><?= e($p['nama']) ?></strong></td>
                        <td><?= e($p['nama_kategori'] ?? '-') ?></td>
                        <td><?= rupiah($p['harga']) ?></td>
                        <td>
                            <?php if ((int)$p['stok'] === 0): ?>
                                <span class="badge habis">Stok Habis</span>
                            <?php elseif ((int)$p['stok'] <= 10): ?>
                                <span class="badge promo">Sisa <?= (int)$p['stok'] ?></span>
                            <?php else: ?>
                                <span class="badge aktif">Tersedia</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right; color:var(--hijau-tua); font-weight:700">
                            <?= (int)$p['jumlah_dilihat'] ?>x
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer_app.php'; ?>
