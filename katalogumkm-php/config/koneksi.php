<?php
/**
 * ============================================
 * KONEKSI DATABASE (mysqli)
 * ============================================
 * Atur sesuai komputer Anda:
 * - XAMPP (Windows/Mac) : user = "root", password = "" (kosong)
 * - Laragon             : sama seperti XAMPP
 *
 * Nama database harus "katalog_umkm" (lihat folder database/).
 */

$host     = "localhost";
$username = "root";
$password = "";              // XAMPP default: kosong
$database = "katalog_umkm";

// Membuat koneksi ke MySQL
$koneksi = mysqli_connect($host, $username, $password, $database);

// Cek kalau koneksi gagal, tampilkan pesan yang mudah dipahami
if (!$koneksi) {
    die("Koneksi database gagal! Pastikan XAMPP (Apache & MySQL) sudah berjalan.
         Pesan error: " . mysqli_connect_error());
}

// Supaya karakter Indonesia (emoji, tanda kutip) tersimpan benar
mysqli_set_charset($koneksi, "utf8mb4");

// Muat juga fungsi-fungsi bantu (session, format rupiah, dll)
// Jadi di setiap halaman cukup memanggil file koneksi.php saja
require_once __DIR__ . '/fungsi.php';
