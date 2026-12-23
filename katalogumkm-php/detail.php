<?php
/**
 * ============================================
 * DETAIL PRODUK (halaman publik)
 * ============================================
 * Fitur: melihat detail produk, status stok, jumlah dilihat bertambah 1,
 * tombol menghubungi UMKM via WhatsApp / Instagram.
 * Dipanggil dengan: detail.php?id=5
 */
require_once 'config/koneksi.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* ---------- Ambil data produk + UMKM + kategori ---------- */
$produk = null;
$stmt = mysqli_prepare($koneksi,
    "SELECT p.*, u.nama AS nama_umkm, u.status AS status_umkm, u.alamat,
            u.no_whatsapp, u.instagram,
            k.nama AS nama_kategori
     FROM produk p
     JOIN umkm u          ON u.id = p.umkm_id
     LEFT JOIN kategori k ON k.id = p.kategori_id
     WHERE p.id = ? AND p.status = 'AKTIF'");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$produk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Produk tidak ada / bukan AKTIF -> tampilkan pesan
if (!$produk) {
    $judulPublik = 'Produk tidak ditemukan';
    require_once 'includes/header_publik.php';
    echo '<div class="kosong-box">
            <div class="ikon">&#128683;</div>
            <strong>Produk tidak ditemukan</strong>
            <p>Produk mungkin sudah dihapus atau belum dipublikasikan.</p>
            <a href="index.php" class="btn btn-hijau btn-kecil" style="margin-top:10px">Kembali ke Katalog</a>
          </div>';
    require_once 'includes/footer_publik.php';
    exit;
}

/* ---------- Use case "Melihat Detail Produk":
   jumlah dilihat bertambah 1 setiap halaman ini dibuka ---------- */
$stmt = mysqli_prepare($koneksi, "UPDATE produk SET jumlah_dilihat = jumlah_dilihat + 1 WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);

/* ---------- Cek apakah produk ini sedang promo ---------- */
$promo    = null;
$hargaPromo = null;
$stmt = mysqli_prepare($koneksi,
    "SELECT pr.judul, pr.diskon
     FROM promosi_produk pp
     JOIN promosi pr ON pr.id = pp.promosi_id
     WHERE pp.produk_id = ? AND pr.aktif = 1
       AND CURDATE() >= pr.tanggal_mulai
       AND CURDATE() <= pr.tanggal_selesai
     LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$promo = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if ($promo) {
    $hargaPromo = (int) round($produk['harga'] * (100 - $promo['diskon']) / 100);
}

/* ---------- Link kontak UMKM (Use case: Menghubungi UMKM) ---------- */
$linkWA = null;
$linkIG = null;
if (!empty($produk['no_whatsapp'])) {
    $pesan = 'Halo ' . $produk['nama_umkm'] . ', saya tertarik dengan produk "'
           . $produk['nama'] . '". Apakah masih tersedia?';
    $linkWA = 'https://wa.me/' . preg_replace('/\D/', '', $produk['no_whatsapp'])
            . '?text=' . urlencode($pesan);
}
if (!empty($produk['instagram'])) {
    $linkIG = 'https://instagram.com/' . ltrim($produk['instagram'], '@');
}

$judulPublik = $produk['nama'];
require_once 'includes/header_publik.php';
?>

<a href="index.php" class="kembali">&larr; Kembali ke katalog</a>

<div class="kartu">
    <div class="kartu-isi detail-grid">

        <!-- Foto produk -->
        <div class="detail-foto">
            <?php if (!empty($produk['foto'])): ?>
                <img src="assets/img/produk/<?= e($produk['foto']) ?>" alt="<?= e($produk['nama']) ?>">
            <?php else: ?>
                <div style="display:flex;align-items:center;justify-content:center;height:100%;font-size:60px;color:#cbd5e1">&#128230;</div>
            <?php endif; ?>

            <?php if ($promo): ?>
                <span class="label-promo">Promo <?= e($promo['judul']) ?> (-<?= (int)$promo['diskon'] ?>%)</span>
            <?php endif; ?>
        </div>

        <!-- Info produk -->
        <div class="detail-info">

            <div>
                <span class="badge draft"><?= e($produk['nama_kategori'] ?? 'Lainnya') ?></span>
                <?php if ((int)$produk['stok'] === 0): ?>
                    <span class="badge habis">&#10060; Stok Habis</span>
                <?php elseif ((int)$produk['stok'] <= 10): ?>
                    <span class="badge promo">&#9203; Sisa <?= (int)$produk['stok'] ?></span>
                <?php else: ?>
                    <span class="badge aktif">&#10004; Tersedia (<?= (int)$produk['stok'] ?>)</span>
                <?php endif; ?>
            </div>

            <h2><?= e($produk['nama']) ?></h2>

            <div class="harga-besar">
                <?php if ($hargaPromo !== null): ?>
                    <?= rupiah($hargaPromo) ?>
                    <span class="coret"><?= rupiah($produk['harga']) ?></span>
                <?php else: ?>
                    <?= rupiah($produk['harga']) ?>
                <?php endif; ?>
            </div>

            <?php if (!empty($produk['deskripsi'])): ?>
                <p class="deskripsi"><?= nl2br(e($produk['deskripsi'])) ?></p>
            <?php endif; ?>

            <!-- Profil penjual -->
            <div class="info-penjual">
                <div class="avatar"><?= e(inisial($produk['nama_umkm'])) ?></div>
                <div>
                    <strong style="font-size:14px">
                        <?= e($produk['nama_umkm']) ?>
                        <?php if ($produk['status_umkm'] === 'Terverifikasi'): ?>
                            <span style="color:var(--hijau)">&#10004;</span>
                        <?php endif; ?>
                    </strong>
                    <div style="font-size:12.5px;color:var(--abu)">
                        &#128205; <?= e($produk['alamat'] ?? 'Alamat tidak tersedia') ?>
                    </div>
                    <div style="font-size:12px;color:var(--abu);margin-top:2px">
                        &#128065; <?= (int)$produk['jumlah_dilihat'] + 1 ?> kali dilihat
                    </div>
                </div>
            </div>

            <!-- Tombol menghubungi UMKM -->
            <div style="display:flex; gap:10px; margin-top:16px; flex-wrap:wrap;">
                <?php if ($linkWA): ?>
                    <a href="<?= e($linkWA) ?>" target="_blank" rel="noopener" class="btn btn-wa">
                        &#128172; Chat WhatsApp
                    </a>
                <?php endif; ?>
                <?php if ($linkIG): ?>
                    <a href="<?= e($linkIG) ?>" target="_blank" rel="noopener" class="btn btn-outline">
                        &#128247; Instagram
                    </a>
                <?php endif; ?>
                <?php if (!$linkWA && !$linkIG): ?>
                    <p style="font-size:12.5px;color:var(--abu)">
                        UMKM ini belum menyediakan kontak WhatsApp / Instagram.
                    </p>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php require_once 'includes/footer_publik.php'; ?>
