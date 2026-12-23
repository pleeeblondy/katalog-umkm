<?php
/**
 * ============================================
 * KELOLA PROMOSI (Fitur: Promosi dengan Periode Aktif)
 * ============================================
 * Promosi = diskon dengan tanggal mulai & selesai.
 * Diskon hanya berlaku di antara kedua tanggal itu.
 * Status dihitung di PHP dengan fungsi statusPromosi().
 */
require_once 'config/koneksi.php';
wajibLogin();

$user = userLogin();

$filterStatus = $_GET['status'] ?? 'semua';

/* ---------- Ambil promosi sesuai peran ---------- */
$sql = "SELECT pr.*, u.nama AS nama_umkm,
               (SELECT COUNT(*) FROM promosi_produk pp WHERE pp.promosi_id = pr.id) AS jumlah_produk
        FROM promosi pr
        JOIN umkm u ON u.id = pr.umkm_id";
if (!isAdmin()) {
    $sql .= " WHERE pr.umkm_id = " . (int)$user['umkm_id'];
}
$sql .= " ORDER BY pr.id DESC";   // id terbesar = promosi paling baru dibuat

$promosiList = [];
$hasil = mysqli_query($koneksi, $sql);

// Pengaman: kalau query gagal (misal tabel promosi belum di-import),
// tampilkan pesan yang mudah dipahami, bukan error PHP yang membingungkan
if ($hasil === false) {
    die('<div style="font-family:sans-serif;max-width:600px;margin:60px auto;padding:24px;border:2px solid #dc2626;border-radius:12px">
            <h2 style="margin-top:0;color:#dc2626">Gagal mengambil data promosi</h2>
            <p>Pesan MySQL: <code>' . htmlspecialchars(mysqli_error($koneksi)) . '</code></p>
            <p>Kemungkinan tabel <b>promosi</b> / <b>promosi_produk</b> belum ada di database Anda.</p>
            <p><b>Cara memperbaiki:</b> buka <a href="http://localhost/phpmyadmin">phpMyAdmin</a>
               &rarr; menu <b>Import</b> &rarr; pilih file <b>database/katalog_umkm.sql</b> dari folder project &rarr; klik <b>Import</b>.</p>
         </div>');
}

while ($row = mysqli_fetch_assoc($hasil)) {
    $row['status_promosi'] = statusPromosi($row['aktif'], $row['tanggal_mulai'], $row['tanggal_selesai']);
    $promosiList[] = $row;
}

// Filter status (dihitung setelah status diketahui)
if ($filterStatus !== 'semua') {
    $promosiList = array_values(array_filter($promosiList,
        function ($pr) use ($filterStatus) {
            return $pr['status_promosi'] === $filterStatus;
        }));
}

/* ---------- Ambil produk tiap promosi ---------- */
// Format: $produkPerPromosi[promosi_id] = [ [nama, harga], ... ]
$produkPerPromosi = [];
if (count($promosiList) > 0) {
    $hasil = mysqli_query($koneksi,
        "SELECT pp.promosi_id, p.nama, p.harga
         FROM promosi_produk pp
         JOIN produk p ON p.id = pp.produk_id");
    if ($hasil === false) {
        die('Gagal mengambil data produk promosi. Pesan MySQL: <b>'
            . htmlspecialchars(mysqli_error($koneksi))
            . '</b><br> Pastikan tabel <b>promosi_produk</b> sudah ada (import database/katalog_umkm.sql).');
    }
    while ($row = mysqli_fetch_assoc($hasil)) {
        $produkPerPromosi[$row['promosi_id']][] = $row;
    }
}

$judulHalaman = 'Kelola Promosi';
$subJudul     = 'Buat promosi diskon dengan periode aktif';
$menuAktif    = 'promosi';
require_once 'includes/header_app.php';
?>

<!-- Filter status + tombol buat -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px">
    <div style="display:flex; gap:8px; flex-wrap:wrap">
        <?php
        $opsi = [
            'semua'       => 'Semua Status',
            'AKTIF'       => 'Sedang Berjalan',
            'BELUM_MULAI' => 'Belum Dimulai',
            'BERAKHIR'    => 'Sudah Berakhir',
            'NONAKTIF'    => 'Dinonaktifkan',
        ];
        foreach ($opsi as $nilai => $label): ?>
            <a href="promosi.php?status=<?= $nilai ?>"
               class="btn <?= $filterStatus === $nilai ? 'btn-hijau' : 'btn-outline' ?> btn-kecil">
                <?= $label ?>
            </a>
        <?php endforeach; ?>
    </div>
    <a href="promosi_form.php" class="btn btn-hijau">&#10133; Buat Promosi</a>
</div>

<!-- Kartu promosi -->
<?php if (count($promosiList) === 0): ?>
    <div class="kosong-box">
        <div class="ikon">&#128227;</div>
        <strong>Belum ada promosi</strong>
        <p>Buat promosi dengan periode mulai &amp; selesai untuk menarik pembeli.</p>
        <a href="promosi_form.php" class="btn btn-hijau btn-kecil" style="margin-top:10px">Buat Promosi</a>
    </div>
<?php else: ?>
    <div class="grid-produk" style="grid-template-columns: repeat(auto-fill, minmax(300px, 1fr))">
        <?php foreach ($promosiList as $pr): ?>
            <div class="kartu kartu-promosi" style="margin-bottom:0">
                <div class="kartu-isi">

                    <!-- Status + besar diskon -->
                    <div class="atas">
                        <?php
                        $badgeMap = [
                            'AKTIF'       => ['berjalan', '&#9989; Sedang Berjalan'],
                            'BELUM_MULAI' => ['belum',    '&#9203; Belum Dimulai'],
                            'BERAKHIR'    => ['berakhir', '&#8987; Sudah Berakhir'],
                            'NONAKTIF'    => ['nonaktif', '&#128683; Dinonaktifkan'],
                        ];
                        [$kelasBadge, $teksBadge] = $badgeMap[$pr['status_promosi']];
                        ?>
                        <span class="badge <?= $kelasBadge ?>"><?= $teksBadge ?></span>
                        <span class="badge promo">Diskon <?= (int)$pr['diskon'] ?>%</span>
                    </div>

                    <p class="judul"><?= e($pr['judul']) ?></p>
                    <?php if (!empty($pr['deskripsi'])): ?>
                        <p style="font-size:12.5px; color:var(--abu)"><?= e($pr['deskripsi']) ?></p>
                    <?php endif; ?>
                    <p class="periode">&#128197; <?= periodeIndo($pr['tanggal_mulai'], $pr['tanggal_selesai']) ?>
                        <?php if (isAdmin()): ?>
                            &bull; <strong><?= e($pr['nama_umkm']) ?></strong>
                        <?php endif; ?>
                    </p>

                    <!-- Daftar produk yang dipromosikan -->
                    <div class="produk-list">
                        <p class="judul-kecil">Produk (<?= (int)$pr['jumlah_produk'] ?>)</p>
                        <?php
                        $daftar = $produkPerPromosi[$pr['id']] ?? [];
                        foreach (array_slice($daftar, 0, 5) as $x): ?>
                            <div class="item">
                                <span>&#128230; <?= e($x['nama']) ?></span>
                                <span><?= rupiah($x['harga']) ?></span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (count($daftar) > 5): ?>
                            <div class="item"><span style="color:var(--abu)">+<?= count($daftar) - 5 ?> produk lainnya</span></div>
                        <?php endif; ?>
                        <?php if (count($daftar) === 0): ?>
                            <div class="item"><span style="color:var(--abu)">Belum ada produk dipilih</span></div>
                        <?php endif; ?>
                    </div>

                    <!-- Aksi -->
                    <div class="bawah">
                        <!-- Toggle aktif / nonaktif -->
                        <form method="POST" action="promosi_proses.php" style="display:inline">
                            <input type="hidden" name="aksi" value="toggle">
                            <input type="hidden" name="id"   value="<?= (int)$pr['id'] ?>">
                            <button type="submit" class="btn <?= $pr['aktif'] ? 'btn-merah' : 'btn-kuning' ?> btn-kecil">
                                <?= $pr['aktif'] ? '&#9211; Nonaktifkan' : '&#9654; Aktifkan' ?>
                            </button>
                        </form>

                        <span>
                            <a href="promosi_form.php?id=<?= (int)$pr['id'] ?>" class="btn btn-outline btn-kecil">&#9998; Ubah</a>

                            <form method="POST" action="promosi_proses.php" class="form-hapus" style="display:inline">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id"   value="<?= (int)$pr['id'] ?>">
                                <button type="submit" class="btn btn-merah btn-kecil">&#128465;</button>
                            </form>
                        </span>
                    </div>

                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer_app.php'; ?>
