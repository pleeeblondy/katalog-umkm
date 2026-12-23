# KatalogUMKM - Versi PHP (HTML + CSS + JS + PHP + MySQL)

Aplikasi Katalog Digital & Promosi Produk UMKM versi **sederhana untuk pemula**.
Tidak ada API, tidak ada framework - hanya **HTML, CSS, JavaScript, dan PHP**
dengan database **MySQL**. Semua proses data menggunakan **form POST** dan
**redirect**, seperti yang biasa diajarkan di perkuliahan.

## Fitur

1. **Login & Logout** - 2 peran: Admin dan Pemilik UMKM (session PHP,
   password di-hash dengan `password_hash()`).
2. **Katalog Digital** (halaman publik `index.php`) - pencarian, filter kategori
   & harga, urutan, banner promosi berjalan, status stok, detail produk
   (`detail.php`), tombol menghubungi UMKM via WhatsApp / Instagram.
3. **Kelola Produk & Kategori** - tambah / ubah / hapus produk dengan upload
   foto, atur status (Draft / Aktif / Nonaktif), kelola kategori.
4. **Promosi dengan Periode Aktif** - diskon dengan tanggal mulai & selesai;
   hanya berlaku di antara kedua tanggal. Satu promosi bisa berisi banyak produk.
5. **Statistik Produk Terpopuler** (dashboard) - berdasarkan jumlah dilihat,
   distribusi kategori, kondisi stok.

## Persiapan (Windows - XAMPP)

1. Install [XAMPP](https://www.apachefriends.org) (paket sudah termasuk PHP + MySQL + phpMyAdmin).
2. Jalankan **XAMPP Control Panel** -> klik **Start** pada **Apache** dan **MySQL**.

## Cara Menjalankan

1. **Salin folder proyek ini** ke folder web XAMPP:
   ```
   C:\xampp\htdocs\katalogumkm
   ```
   (isi folder ini langsung: index.php, login.php, dst. bersama folder assets, config, database, includes)

2. **Buat database**:
   - Buka browser -> `http://localhost/phpmyadmin`
   - Menu **Import** -> pilih file `database/katalog_umkm.sql` -> klik **Import**
   - Nanti muncul database `katalog_umkm` beserta tabel dan data demo-nya.

3. **Cek koneksi database** (jika perlu):
   - File `config/koneksi.php` sudah cocok untuk XAMPP bawaan
     (host `localhost`, user `root`, password kosong).
   - Kalau MySQL Anda memakai password, isi di bagian `$password`.

4. **Buka aplikasi**:
   ```
   http://localhost/katalogumkm
   ```

## Akun Demo

| Peran        | Email             | Password  |
| ------------ | ----------------- | --------- |
| Admin        | admin@katalog.id  | admin123  |
| Pemilik UMKM | budi@katalog.id   | budi123   |
| Pemilik UMKM | sekar@katalog.id  | sekar123  |
| Pemilik UMKM | sari@katalog.id   | sari123   |
| Pemilik UMKM | dewi@katalog.id   | dewi123   |

Di halaman login ada tombol akun demo yang mengisi email & password otomatis.

## Struktur File

```
katalogumkm/
├── index.php            Katalog digital (halaman publik / pengunjung)
├── detail.php           Detail produk + tombol WA / Instagram (+1 jumlah dilihat)
├── login.php            Halaman login (session)
├── logout.php           Logout
├── dashboard.php        Statistik produk terpopuler (Admin & Pemilik)
├── produk.php           Daftar produk (kelola)
├── produk_form.php      Form tambah / ubah produk (dengan upload foto)
├── produk_proses.php    Proses simpan / ubah / hapus produk
├── kategori.php         Daftar + form kategori
├── kategori_proses.php  Proses kategori
├── promosi.php          Daftar promosi (status dihitung dari tanggal)
├── promosi_form.php     Form tambah / ubah promosi (+ pilih produk)
├── promosi_proses.php   Proses promosi (tambah/ubah/hapus/toggle aktif)
├── umkm.php             Admin: daftar UMKM & verifikasi | Pemilik: profil UMKM
├── umkm_proses.php      Proses UMKM
├── config/
│   ├── koneksi.php      Koneksi MySQL (atur user/password di sini)
│   └── fungsi.php       Fungsi bantu: session, rupiah, tanggal, status promo
├── includes/
│   ├── header_publik.php  Header halaman publik
│   ├── footer_publik.php  Footer halaman publik
│   ├── header_app.php     Header aplikasi (sidebar + topbar, cek login)
│   └── footer_app.php     Footer aplikasi (status bar)
├── assets/
│   ├── css/style.css    Seluruh tampilan (CSS murni)
│   ├── js/script.js     JS ringan: konfirmasi hapus, preview foto, dll
│   └── img/             Foto produk demo & hero
│       └── produk/      Folder tujuan upload foto produk (writable)
└── database/
    └── katalog_umkm.sql Skema + data demo (import ke phpMyAdmin)
```

## Troubleshooting (Error yang Sering Terjadi)

- **`mysqli_fetch_assoc(): Argument #1 ($result) must be of type mysqli_result, bool given`**
  Artinya query SQL gagal menjalankan (biasanya tabel belum ada / nama kolom tidak cocok).
  **Solusi:** import ulang `database/katalog_umkm.sql` lewat phpMyAdmin
  (file ini sudah otomatis menghapus tabel lama, jadi aman di-import ulang).

- **`Koneksi database gagal`**
  Pastikan **MySQL** sudah Start di XAMPP Control Panel, dan user/password di
  `config/koneksi.php` sesuai (XAMPP bawaan: `root`, password kosong).

- **Halaman blank / hanya putih setelah submit form**
  Biasanya ada kesalahan sintaks PHP. Aktifkan pesan error dengan menambahkan
  di baris paling atas file tersebut:
  ```php
  <?php ini_set('display_errors', 1); error_reporting(E_ALL); ?>
  ```

- **Foto produk tidak muncul / gagal upload**
  Pastikan folder `assets/img/produk/` ada dan bisa ditulis (di Windows umumnya
  sudah otomatis). Cek nama file foto di database sama dengan nama file di folder.

- **Import SQL gagal "Table already exists"**
  Tidak akan terjadi lagi karena file SQL sekarang berisi `DROP TABLE IF EXISTS`.
  Kalau memakai file SQL versi lama, hapus dulu database `katalog_umkm` di
  phpMyAdmin, lalu import lagi.

## Catatan Penting untuk Tugas/Laporan

- **Keamanan dasar yang dipakai**:
  - `mysqli prepared statement` (`?` + bind_param) -> aman dari SQL Injection
  - `htmlspecialchars()` lewat fungsi `e()` -> aman dari XSS saat menampilkan data
  - `password_hash()` / `password_verify()` -> password tidak disimpan polos
  - `session` untuk login & pembeda peran (ADMIN vs PEMILIK_UMKM)
- **Upload foto** divalidasi: hanya jpg/jpeg/png/webp, maksimal 5 MB,
  nama file di-`uniqid()` supaya tidak tabrakan.
- **Status promosi** dihitung di `config/fungsi.php` (`statusPromosi()`):
  AKTIF, BELUM_MULAI, BERAKHIR, atau NONAKTIF.
- **Relasi promosi-produk** di tabel `promosi_produk` (many-to-many):
  satu promosi bisa memuat banyak produk, satu produk bisa ikut banyak promosi.

Selamat mengerjakan! - Kelompok 8, RPL P5, UNINDRA
