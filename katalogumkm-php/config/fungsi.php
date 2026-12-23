<?php
/**
 * ============================================
 * KUMPULAN FUNGSI BANTU (dipakai di semua halaman)
 * ============================================
 */

// Mulai session (untuk login). Dipanggil di setiap halaman lewat config.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- LOGIN & SESSION ---------- */

// Ambil data user yang sedang login (bisa null kalau belum login)
function userLogin() {
    if (!isset($_SESSION['user'])) return null;
    return $_SESSION['user'];
}

// Apakah sudah login?
function sudahLogin() {
    return isset($_SESSION['user']);
}

// Apakah login sebagai Admin?
function isAdmin() {
    return sudahLogin() && $_SESSION['user']['role'] === 'ADMIN';
}

// Cek login: kalau belum login, tendang ke halaman login
function wajibLogin() {
    if (!sudahLogin()) {
        header("Location: login.php");
        exit;
    }
}

/* ---------- PESAN FLASH (notifikasi sukses/gagal) ---------- */

// Simpan pesan sekali, ditampilkan lalu dihapus
function setFlash($tipe, $pesan) {
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

// Ambil pesan flash (lalu hapus supaya tidak muncul lagi)
function ambilFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/* ---------- FORMAT TAMPILAN ---------- */

// Format angka jadi Rupiah, contoh: 18000 -> "Rp 18.000"
function rupiah($angka) {
    return "Rp " . number_format((int)$angka, 0, ',', '.');
}

// Nama bulan Indonesia
function namaBulan($nomor) {
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    return $bulan[(int)$nomor];
}

// Format tanggal: "17 Nov 2026"
function tanggalIndo($tanggal) {
    if (empty($tanggal)) return "-";
    $time = strtotime($tanggal);
    return date('d', $time) . ' ' . namaBulan(date('n', $time)) . ' ' . date('Y', $time);
}

// Format periode: "15 Nov 2026 - 24 Nov 2026"
function periodeIndo($mulai, $selesai) {
    return tanggalIndo($mulai) . ' - ' . tanggalIndo($selesai);
}

// Inisial nama: "Bu Sari" -> "BS" (untuk foto profil)
function inisial($nama) {
    $kata = explode(' ', trim($nama));
    $hasil = '';
    foreach (array_slice($kata, 0, 2) as $k) {
        $hasil .= strtoupper(substr($k, 0, 1));
    }
    return $hasil;
}

/* ---------- STATUS PROMOSI (sesuai state machine) ---------- */

// Menentukan status promosi berdasarkan tanggal & tombol aktif
// AKTIF        : tanggal sekarang di antara mulai-selesai dan centang aktif
// BELUM_MULAI  : tanggal mulai masih di masa depan
// BERAKHIR     : tanggal selesai sudah lewat
// NONAKTIF     : tidak dicentang aktif
function statusPromosi($aktif, $tanggalMulai, $tanggalSelesai) {
    if (!$aktif) return 'NONAKTIF';
    $hariIni = date('Y-m-d');
    if ($hariIni < $tanggalMulai)  return 'BELUM_MULAI';
    if ($hariIni > $tanggalSelesai) return 'BERAKHIR';
    return 'AKTIF';
}

// Apakah promosi sedang berjalan (diskon boleh dipakai)?
function promoBerjalan($aktif, $tanggalMulai, $tanggalSelesai) {
    return statusPromosi($aktif, $tanggalMulai, $tanggalSelesai) === 'AKTIF';
}

/* ---------- KEAMANAN OUTPUT ---------- */

// Selalu gunakan fungsi ini saat menampilkan data dari database/user
// supaya aman dari serangan XSS
function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}
