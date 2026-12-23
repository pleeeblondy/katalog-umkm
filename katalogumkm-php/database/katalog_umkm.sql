-- ============================================================
-- DATABASE: KatalogUMKM (Aplikasi Katalog Digital & Promosi UMKM)
-- Cara pakai di XAMPP:
--   1. Buka http://localhost/phpmyadmin
--   2. Menu "Import" -> pilih file ini -> tombol "Import"
-- ============================================================

CREATE DATABASE IF NOT EXISTS katalog_umkm DEFAULT CHARACTER SET utf8mb4;
USE katalog_umkm;

-- ------------------------------------------------------
-- Hapus tabel lama kalau sudah ada (supaya bisa di-import ulang
-- tanpa error "Table already exists"). Urutan: anak dulu, baru induk.
-- PERINGATAN: import ulang akan menghapus data lama & mengganti data demo.
-- ------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS promosi_produk;
DROP TABLE IF EXISTS promosi;
DROP TABLE IF EXISTS produk;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS umkm;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Tabel users : akun login (Admin & Pemilik UMKM)
-- ------------------------------------------------------------
CREATE TABLE users (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  nama      VARCHAR(100) NOT NULL,
  email     VARCHAR(100) NOT NULL UNIQUE,
  password  VARCHAR(255) NOT NULL,          -- di-hash dengan password_hash()
  no_hp     VARCHAR(20),
  role      ENUM('ADMIN','PEMILIK_UMKM') NOT NULL DEFAULT 'PEMILIK_UMKM',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel umkm : profil UMKM (1 pemilik = 1 UMKM)
-- ------------------------------------------------------------
CREATE TABLE umkm (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL UNIQUE,
  nama         VARCHAR(100) NOT NULL,
  deskripsi    TEXT,
  alamat       VARCHAR(255),
  no_whatsapp  VARCHAR(20),
  instagram    VARCHAR(50),
  status       ENUM('Terverifikasi','Menunggu') NOT NULL DEFAULT 'Menunggu',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel kategori : pengelompokan produk
-- ------------------------------------------------------------
CREATE TABLE kategori (
  id   INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel produk : barang yang dijual UMKM
-- ------------------------------------------------------------
CREATE TABLE produk (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  nama           VARCHAR(150) NOT NULL,
  deskripsi      TEXT,
  harga          INT NOT NULL DEFAULT 0,      -- dalam Rupiah
  stok           INT NOT NULL DEFAULT 0,
  foto           VARCHAR(255),                -- nama file di assets/img/produk/
  jumlah_dilihat INT NOT NULL DEFAULT 0,
  status         ENUM('DRAFT','AKTIF','NONAKTIF') NOT NULL DEFAULT 'DRAFT',
  kategori_id    INT,
  umkm_id        INT NOT NULL,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL,
  FOREIGN KEY (umkm_id)     REFERENCES umkm(id)     ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel promosi : diskon dengan periode aktif (mulai - selesai)
-- ------------------------------------------------------------
CREATE TABLE promosi (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  judul           VARCHAR(150) NOT NULL,
  deskripsi       TEXT,
  diskon          INT NOT NULL DEFAULT 0,     -- persen 1-100
  tanggal_mulai   DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  aktif           TINYINT(1) NOT NULL DEFAULT 1,
  umkm_id         INT NOT NULL,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,      -- kapan promosi dibuat
  FOREIGN KEY (umkm_id) REFERENCES umkm(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel promosi_produk : promosi bisa berisi banyak produk
-- ------------------------------------------------------------
CREATE TABLE promosi_produk (
  promosi_id INT NOT NULL,
  produk_id  INT NOT NULL,
  PRIMARY KEY (promosi_id, produk_id),
  FOREIGN KEY (promosi_id) REFERENCES promosi(id) ON DELETE CASCADE,
  FOREIGN KEY (produk_id)  REFERENCES produk(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- DATA DEMO
-- Akun login (password ter-hash bcrypt):
--   admin@katalog.id / admin123      (ADMIN)
--   budi@katalog.id  / budi123       (Kopi Nusantara)
--   sekar@katalog.id / sekar123      (Batik Sekar Ayu)
--   sari@katalog.id  / sari123       (Dapur Bu Sari)
--   dewi@katalog.id  / dewi123       (Aroma Alam Craft)
-- ============================================================

INSERT INTO users (nama, email, password, no_hp, role) VALUES
('Admin Sistem', 'admin@katalog.id', '$2y$10$OPzkJrXcxbhziG0B6lOwKOA6P8PxpsQeBrTPzOM858lEONfSWwR2m', '081200000001', 'ADMIN'),
('Budi Santoso', 'budi@katalog.id',  '$2y$10$Nyk9WYSYqI6Sl0xi4OdnOOOb439Gw62ueeRSDX7OLRCOjjBwlFhkS', '081234567890', 'PEMILIK_UMKM'),
('Sekar Ayu',    'sekar@katalog.id', '$2y$10$PPKB4/fEaGLmjr.KzkdjAuf3uIkBHjNfHKXl4im/lssFgBT/LKnQW', '082198765432', 'PEMILIK_UMKM'),
('Bu Sari',      'sari@katalog.id',  '$2y$10$.dfEJRTHdGMg9Q1MksX0reS8ZTcX8SKAf/Kg76RSPE3FmrX87CKJm', '081377766655', 'PEMILIK_UMKM'),
('Dewi Larasati','dewi@katalog.id',  '$2y$10$45omifS33C2ER8eS5YLyLeNS7THV/Tnp7hxGyGK2P.plB/CAiwGZ.', '081244433322', 'PEMILIK_UMKM');

INSERT INTO umkm (user_id, nama, deskripsi, alamat, no_whatsapp, instagram, status) VALUES
(2, 'Kopi Nusantara',
 'Roastery kopi single origin dari berbagai daerah nusantara, dipanggang segar setiap minggu.',
 'Jl. Melati No. 12, Jakarta Timur', '6281234567890', 'kopinusantara', 'Terverifikasi'),
(3, 'Batik Sekar Ayu',
 'Batik tulis dan tas tenun etnik karya perajin lokal Pekalongan & Bali.',
 'Jl. Kenanga No. 8, Pekalongan', '6282198765432', 'batiksekarayu', 'Terverifikasi'),
(4, 'Dapur Bu Sari',
 'Aneka sambal, rendang, dan keripik buatan rumahan tanpa pengawet.',
 'Jl. Anggrek No. 45, Bogor', '6281377766655', 'dapurbusari', 'Terverifikasi'),
(5, 'Aroma Alam Craft',
 'Sabun alami, lilin aromaterapi, dan aksesori kayu buatan tangan.',
 'Jl. Cendana No. 3, Yogyakarta', '6281244433322', 'aromaalamcraft', 'Terverifikasi');

INSERT INTO kategori (nama) VALUES
('Minuman'), ('Makanan'), ('Fashion'), ('Kerajinan'), ('Kecantikan');

INSERT INTO produk (nama, deskripsi, harga, stok, foto, jumlah_dilihat, status, kategori_id, umkm_id) VALUES
('Kopi Susu Gula Aren 250ml',
 'Es kopi susu gula aren siap minum, dibuat dari espresso arabika dan gula aren asli tanpa pemanis buatan.',
 18000, 120, 'kopi-susu.jpg', 211, 'AKTIF', 1, 1),
('Arabika Gayo 250g',
 'Biji kopi arabika asli Gayo Aceh dengan cita rasa fruity, acidity seimbang, aftertaste cokelat.',
 65000, 40, 'kopi-arabika.jpg', 152, 'AKTIF', 1, 1),
('Robusta Lampung 250g',
 'Kopi robusta Lampung dengan body tebal, aroma tegas, cocok untuk kopi susu dan espresso.',
 45000, 55, 'kopi-robusta.jpg', 100, 'AKTIF', 1, 1),
('Cold Brew Botol 200ml',
 'Cold brew diseduh dingin 18 jam, rasa lembut dan rendah asam. Simpan dingin maksimal 7 hari.',
 22000, 0, 'cold-brew.jpg', 64, 'AKTIF', 1, 1),
('Sambal Bawang 200g',
 'Sambal bawang goreng pedas gurih, digoreng dua kali dengan bawang segar tanpa MSG.',
 25000, 75, 'sambal-bawang.jpg', 175, 'AKTIF', 2, 3),
('Rendang Kering 250g',
 'Rendang daging sapi kering rendah minyak, tahan simpan 3 bulan, siap santap.',
 55000, 30, 'rendang.jpg', 121, 'AKTIF', 2, 3),
('Keripik Singkong Balado 150g',
 'Keripik singkong renyah dengan bumbu balado pedas manis, digoreng fresh setiap hari.',
 15000, 100, 'keripik-singkong.jpg', 92, 'AKTIF', 2, 3),
('Kain Batik Tulis Mega Mendung',
 'Batik tulis motif Mega Mendung asli Pekalongan, pewarnaan alami, 2x1 meter.',
 350000, 12, 'batik-mega.jpg', 87, 'AKTIF', 3, 2),
('Tas Etnik Tenun Sumba',
 'Tas tenun tangan motif Sumba dengan strap kulit asli, muat laptop 14 inci.',
 145000, 8, 'tas-etnik.jpg', 143, 'AKTIF', 4, 2),
('Sabun Muka Madu Oatmeal',
 'Sabun muka alami madu & oatmeal untuk kulit sensitif, tanpa SLS dan paraben.',
 28000, 45, 'sabun-madu.jpg', 71, 'AKTIF', 5, 4),
('Lilin Aromaterapi Lavender',
 'Lilin soy wax wangi lavender, tahan bakar 20 jam, cocok untuk relaksasi.',
 75000, 20, 'lilin-aroma.jpg', 58, 'AKTIF', 4, 4),
('Gelang Manik Kayu Cendana',
 'Gelang manik kayu cendana asli dengan aroma wangi alami, elastis.',
 35000, 60, 'gelang-manik.jpg', 39, 'AKTIF', 4, 4);

-- Tanggal promosi pakai CURDATE() supaya demo tetap masuk akal
-- kapan pun database di-import (ada yang berjalan, belum mulai, berakhir)
INSERT INTO promosi (judul, deskripsi, diskon, tanggal_mulai, tanggal_selesai, aktif, umkm_id) VALUES
('Promo Kopi Pagi',
 'Diskon untuk semua kopi kemasan sebelum jam 10 pagi.', 15,
 DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 1, 1),
('Diskon Ganda Batik & Tas',
 'Beli kain batik dapat diskon juga untuk tas tenun etnik.', 20,
 DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 1, 2),
('Promo Makanan Akhir Bulan',
 'Hemat akhir bulan untuk semua produk Dapur Bu Sari.', 25,
 DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1, 3),
('Promo Self Care Hemat',
 'Promo sabun, lilin, dan gelang (sudah berakhir).', 10,
 DATE_SUB(CURDATE(), INTERVAL 60 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY), 1, 4);

INSERT INTO promosi_produk (promosi_id, produk_id) VALUES
(1, 1), (1, 2),
(2, 8), (2, 9),
(3, 5), (3, 6), (3, 7),
(4, 10), (4, 11), (4, 12);
