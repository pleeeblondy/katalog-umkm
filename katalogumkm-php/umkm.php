<?php
/**
 * ============================================
 * UMKM
 * ============================================
 * - Admin   : daftar semua UMKM + verifikasi/tolak
 * - Pemilik : profil UMKM sendiri (bisa diedit)
 */
require_once 'config/koneksi.php';
wajibLogin();

$user = userLogin();

/* ---------- Mode ADMIN: daftar semua UMKM ---------- */
$daftarUmkm = [];
if (isAdmin()) {
    $hasil = mysqli_query($koneksi,
        "SELECT u.*, us.nama AS nama_pemilik, us.email,
                (SELECT COUNT(*) FROM produk p WHERE p.umkm_id = u.id) AS jumlah_produk
         FROM umkm u
         JOIN users us ON us.id = u.user_id
         ORDER BY u.nama ASC");
    while ($row = mysqli_fetch_assoc($hasil)) {
        $daftarUmkm[] = $row;
    }
}

/* ---------- Mode PEMILIK: profil UMKM sendiri ---------- */
$umkmSaya = null;
if (!isAdmin()) {
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM umkm WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $user['umkm_id']);
    mysqli_stmt_execute($stmt);
    $umkmSaya = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$judulHalaman = isAdmin() ? 'Daftar UMKM Mitra' : 'Profil UMKM Saya';
$subJudul     = isAdmin() ? 'Verifikasi UMKM yang mendaftar' : 'Data ini tampil di katalog pengunjung';
$menuAktif    = 'umkm';
require_once 'includes/header_app.php';
?>

<?php if (isAdmin()): ?>

    <!-- ============ TAMPILAN ADMIN: daftar UMKM ============ -->
    <div class="kartu">
        <div class="kartu-kepala">
            <div>
                <h3>&#128101; Semua UMKM Mitra</h3>
                <p><?= count($daftarUmkm) ?> UMKM terdaftar</p>
            </div>
        </div>
        <div class="kartu-isi tabel-wrap" style="padding:0">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>UMKM</th>
                        <th>Pemilik</th>
                        <th>Kontak</th>
                        <th>Produk</th>
                        <th>Status</th>
                        <th style="text-align:right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftarUmkm as $i => $u): ?>
                        <tr>
                            <td class="no"><?= $i + 1 ?></td>
                            <td>
                                <div class="foto-mini-plus">
                                    <div class="avatar"><?= e(inisial($u['nama'])) ?></div>
                                    <div>
                                        <strong style="font-size:13.5px"><?= e($u['nama']) ?></strong>
                                        <div style="font-size:11.5px;color:var(--abu)"><?= e($u['alamat'] ?? '-') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?= e($u['nama_pemilik']) ?><br>
                                <small style="color:var(--abu)"><?= e($u['email']) ?></small>
                            </td>
                            <td style="font-size:12.5px">
                                WA: <?= e($u['no_whatsapp'] ?? '-') ?><br>
                                IG: <?= e($u['instagram'] ? '@' . $u['instagram'] : '-') ?>
                            </td>
                            <td><?= (int)$u['jumlah_produk'] ?> produk</td>
                            <td>
                                <?php if ($u['status'] === 'Terverifikasi'): ?>
                                    <span class="badge terverifikasi">&#10004; Terverifikasi</span>
                                <?php else: ?>
                                    <span class="badge menunggu">&#9203; Menunggu</span>
                                <?php endif; ?>
                            </td>
                            <td class="td-aksi">
                                <form method="POST" action="umkm_proses.php" style="display:inline">
                                    <input type="hidden" name="aksi" value="status">
                                    <input type="hidden" name="id"     value="<?= (int)$u['id'] ?>">
                                    <input type="hidden" name="status" value="<?= $u['status'] === 'Terverifikasi' ? 'Menunggu' : 'Terverifikasi' ?>">
                                    <button type="submit" class="btn <?= $u['status'] === 'Terverifikasi' ? 'btn-kuning' : 'btn-hijau' ?> btn-kecil">
                                        <?= $u['status'] === 'Terverifikasi' ? '&#8630; Batalkan Verifikasi' : '&#10004; Verifikasi' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>

    <!-- ============ TAMPILAN PEMILIK: profil UMKM ============ -->
    <div class="kartu" style="max-width:640px">
        <div class="kartu-kepala">
            <div>
                <h3>&#12796; Profil UMKM</h3>
                <p>
                    Status: <?= $umkmSaya['status'] === 'Terverifikasi'
                        ? '<span class="badge terverifikasi">&#10004; Terverifikasi</span>'
                        : '<span class="badge menunggu">&#9203; Menunggu verifikasi admin</span>' ?>
                </p>
            </div>
        </div>
        <div class="kartu-isi">
            <form method="POST" action="umkm_proses.php">
                <input type="hidden" name="aksi" value="profil">
                <input type="hidden" name="id"   value="<?= e($umkmSaya['id'] ?? '') ?>">

                <div class="baris-form">
                    <label>Nama UMKM <span style="color:var(--merah)">*</span></label>
                    <input type="text" name="nama" required maxlength="100"
                           value="<?= e($umkmSaya['nama'] ?? '') ?>">
                </div>

                <div class="baris-form">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" rows="3"
                              placeholder="Ceritakan tentang usaha Anda"><?= e($umkmSaya['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="baris-form">
                    <label>Alamat</label>
                    <input type="text" name="alamat" maxlength="255"
                           placeholder="Jl. ... No. ..., Kota"
                           value="<?= e($umkmSaya['alamat'] ?? '') ?>">
                </div>

                <div class="baris-2">
                    <div class="baris-form">
                        <label>No. WhatsApp <small>(contoh: 6281234567890)</small></label>
                        <input type="text" name="no_whatsapp" maxlength="20"
                               value="<?= e($umkmSaya['no_whatsapp'] ?? '') ?>">
                    </div>
                    <div class="baris-form">
                        <label>Instagram <small>(tanpa @)</small></label>
                        <input type="text" name="instagram" maxlength="50"
                               value="<?= e($umkmSaya['instagram'] ?? '') ?>">
                    </div>
                </div>

                <p style="font-size:12px; color:var(--abu); margin-bottom:14px">
                    Nomor WhatsApp &amp; Instagram dipakai tombol "Chat WhatsApp" dan "Instagram"
                    di halaman detail produk pengunjung.
                </p>

                <button type="submit" class="btn btn-hijau">&#128190; Simpan Profil</button>
            </form>
        </div>
    </div>

<?php endif; ?>

<?php require_once 'includes/footer_app.php'; ?>
