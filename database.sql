-- ============================================================================
-- Rancang Bangun Sistem Informasi Konsultasi Kerusakan Kendaraan
-- dan Rekomendasi Perawatan Motor Berbasis Web Menggunakan MySQL
-- ============================================================================

CREATE DATABASE IF NOT EXISTS db_konsultasi_motor
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_konsultasi_motor;

-- 1. Tabel Users (Admin/Mekanik & Pemilik Motor)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  no_hp VARCHAR(20) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabel Kendaraan / Motor Pengguna
CREATE TABLE IF NOT EXISTS kendaraan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  merk VARCHAR(50) NOT NULL,
  tipe_motor VARCHAR(80) NOT NULL,
  jenis_transmisi ENUM('Matic', 'Bebek', 'Sport') NOT NULL DEFAULT 'Matic',
  tahun_pembuatan SMALLINT NOT NULL,
  no_polisi VARCHAR(20) NOT NULL,
  kilometer_terakhir INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_kendaraan_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Master Gejala Kerusakan
CREATE TABLE IF NOT EXISTS gejala (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_gejala VARCHAR(10) NOT NULL UNIQUE,
  kategori ENUM('Mesin', 'Kelistrikan', 'CVT / Transmisi', 'Rem & Kaki-kaki', 'Bahan Bakar') NOT NULL,
  nama_gejala VARCHAR(200) NOT NULL,
  deskripsi TEXT DEFAULT NULL
) ENGINE=InnoDB;

-- 4. Master Kerusakan & Solusi
CREATE TABLE IF NOT EXISTS kerusakan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_kerusakan VARCHAR(10) NOT NULL UNIQUE,
  nama_kerusakan VARCHAR(150) NOT NULL,
  tingkat_urgensi ENUM('Rendah', 'Sedang', 'Tinggi', 'Darurat') NOT NULL DEFAULT 'Sedang',
  deskripsi TEXT NOT NULL,
  solusi_perbaikan TEXT NOT NULL,
  estimasi_biaya_min INT NOT NULL DEFAULT 0,
  estimasi_biaya_max INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- 5. Aturan Diagnosa (Rule Base Gejala -> Kerusakan)
CREATE TABLE IF NOT EXISTS aturan_diagnosa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kerusakan_id INT NOT NULL,
  gejala_id INT NOT NULL,
  bobot DECIMAL(4,2) NOT NULL DEFAULT 1.00,
  UNIQUE KEY uq_aturan_kerusakan_gejala (kerusakan_id, gejala_id),
  CONSTRAINT fk_aturan_kerusakan FOREIGN KEY (kerusakan_id) REFERENCES kerusakan(id) ON DELETE CASCADE,
  CONSTRAINT fk_aturan_gejala FOREIGN KEY (gejala_id) REFERENCES gejala(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Master Paket Rekomendasi Perawatan Berkala
CREATE TABLE IF NOT EXISTS paket_perawatan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_perawatan VARCHAR(10) NOT NULL UNIQUE,
  nama_perawatan VARCHAR(150) NOT NULL,
  jenis_transmisi ENUM('Semua', 'Matic', 'Bebek', 'Sport') NOT NULL DEFAULT 'Semua',
  interval_km INT NOT NULL,
  interval_bulan INT NOT NULL,
  prioritas ENUM('Wajib', 'Disarankan', 'Opsional') NOT NULL DEFAULT 'Wajib',
  estimasi_biaya INT NOT NULL DEFAULT 0,
  keterangan TEXT NOT NULL
) ENGINE=InnoDB;

-- 7. Header Transaksi Konsultasi
CREATE TABLE IF NOT EXISTS konsultasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_konsultasi VARCHAR(30) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  kendaraan_id INT NOT NULL,
  kilometer_saat_ini INT NOT NULL,
  bulan_sejak_servis INT NOT NULL DEFAULT 1,
  keluhan_tambahan TEXT DEFAULT NULL,
  kerusakan_utama_id INT DEFAULT NULL,
  persentase_kecocokan DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  status_penanganan ENUM('Menunggu Review', 'Selesai Diagnosa', 'Sudah Diservis') NOT NULL DEFAULT 'Selesai Diagnosa',
  catatan_mekanik TEXT DEFAULT NULL,
  tanggal_konsultasi DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_konsultasi_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_konsultasi_kendaraan FOREIGN KEY (kendaraan_id) REFERENCES kendaraan(id) ON DELETE CASCADE,
  CONSTRAINT fk_konsultasi_kerusakan FOREIGN KEY (kerusakan_utama_id) REFERENCES kerusakan(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 8. Detail Gejala Dipilih pada Konsultasi
CREATE TABLE IF NOT EXISTS konsultasi_gejala (
  id INT AUTO_INCREMENT PRIMARY KEY,
  konsultasi_id INT NOT NULL,
  gejala_id INT NOT NULL,
  CONSTRAINT fk_kg_konsultasi FOREIGN KEY (konsultasi_id) REFERENCES konsultasi(id) ON DELETE CASCADE,
  CONSTRAINT fk_kg_gejala FOREIGN KEY (gejala_id) REFERENCES gejala(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Output Ranking Hasil Diagnosa Kerusakan
CREATE TABLE IF NOT EXISTS konsultasi_hasil (
  id INT AUTO_INCREMENT PRIMARY KEY,
  konsultasi_id INT NOT NULL,
  kerusakan_id INT NOT NULL,
  skor_kecocokan DECIMAL(5,2) NOT NULL,
  jumlah_gejala_cocok INT NOT NULL,
  total_gejala_aturan INT NOT NULL,
  CONSTRAINT fk_kh_konsultasi FOREIGN KEY (konsultasi_id) REFERENCES konsultasi(id) ON DELETE CASCADE,
  CONSTRAINT fk_kh_kerusakan FOREIGN KEY (kerusakan_id) REFERENCES kerusakan(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Output Rekomendasi Perawatan Motor
CREATE TABLE IF NOT EXISTS konsultasi_perawatan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  konsultasi_id INT NOT NULL,
  paket_perawatan_id INT NOT NULL,
  status_kebutuhan ENUM('Segera Ganti / Servis', 'Jadwal Dekat', 'Pantau Berkala') NOT NULL,
  alasan_rekomendasi VARCHAR(255) NOT NULL,
  CONSTRAINT fk_kp_konsultasi FOREIGN KEY (konsultasi_id) REFERENCES konsultasi(id) ON DELETE CASCADE,
  CONSTRAINT fk_kp_paket FOREIGN KEY (paket_perawatan_id) REFERENCES paket_perawatan(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- DATA AWAL (SEED DATA)
-- Password default untuk kedua akun demo:
--   admin / admin123
--   budi  / user123
-- Hash dihasilkan menggunakan PHP password_hash(..., PASSWORD_BCRYPT)
-- ============================================================================

INSERT INTO users (id, nama_lengkap, username, email, no_hp, password_hash, role) VALUES
(1, 'Sanz Mecanic (Admin)', 'admin', 'admin@sanzmecanic.id', '081234567890', '$2y$12$BQMu4Ep5kw3yn0Cp5WefuebnjTciJJDhkMjGACXUZMoAsJjWNOUOC', 'admin'),
(2, 'Budi Santoso', 'budi', 'budi@example.com', '085678901234', '$2y$12$Os8XQb2qzGbEoMwll/tua.JWkfzoNSS2sXj2qt4GmDrQ6zlcRiAQu', 'user')
ON DUPLICATE KEY UPDATE nama_lengkap = VALUES(nama_lengkap), password_hash = VALUES(password_hash);

INSERT INTO kendaraan (id, user_id, merk, tipe_motor, jenis_transmisi, tahun_pembuatan, no_polisi, kilometer_terakhir) VALUES
(1, 2, 'Honda', 'Vario 160 ABS', 'Matic', 2023, 'B 4512 KLM', 14200),
(2, 2, 'Yamaha', 'NMAX 155', 'Matic', 2021, 'B 6821 XYZ', 24500),
(3, 2, 'Honda', 'Supra X 125 FI', 'Bebek', 2020, 'B 3310 DEF', 31000)
ON DUPLICATE KEY UPDATE merk = VALUES(merk);

INSERT INTO gejala (id, kode_gejala, kategori, nama_gejala, deskripsi) VALUES
(1, 'G01', 'Kelistrikan', 'Motor sulit distarter elektrik (bunyi cetek-cetek / lemah)', 'Starter elektrik tidak mampu memutar mesin dengan kuat.'),
(2, 'G02', 'Kelistrikan', 'Lampu utama redup dan klakson tidak nyaring', 'Tegangan listrik melemah saat mesin idle maupun menyala.'),
(3, 'G03', 'Kelistrikan', 'Indikator aki/mil di speedometer berkedip atau menyala', 'Panel instrumen memberi sinyal gangguan tegangan atau sensor.'),
(4, 'G04', 'Mesin', 'Mesin brebet atau tersendat saat tarikan gas awal', 'Tenaga mesin tidak halus saat putaran gas dibuka.'),
(5, 'G05', 'Bahan Bakar', 'Konsumsi BBM terasa jauh lebih boros dari biasanya', 'Jarak tempuh per liter menurun signifikan.'),
(6, 'G06', 'Mesin', 'Knalpot mengeluarkan asap hitam atau bau bensin menyengat', 'Pembakaran tidak sempurna di ruang bakar.'),
(7, 'G07', 'Mesin', 'Mesin cepat panas (overheat) dan suara mesin kasar', 'Suhu mesin meningkat drastis disertai suara berisik.'),
(8, 'G08', 'Mesin', 'Volume oli mesin berkurang drastis atau rembes', 'Saat dicek dipstick oli berada di bawah batas normal.'),
(9, 'G09', 'CVT / Transmisi', 'Motor bergetar hebat (gredek) saat angkatan awal', 'Getaran terasa pada dek atau bodi belakang motor matic saat mulai jalan.'),
(10, 'G10', 'CVT / Transmisi', 'Akselerasi lemot dan muncul bunyi decitan dari area CVT', 'Tarikan berat terutama saat menanjak atau boncengan.'),
(11, 'G11', 'CVT / Transmisi', 'Tarikan atas tertahan / top speed menurun drastis', 'Kecepatan maksimal tidak tercapai meski gas penuh.'),
(12, 'G12', 'Rem & Kaki-kaki', 'Rem berbunyi mencicit keras saat tuas rem ditekan', 'Gesekan logam atau debu pada kampas dan piringan cakram.'),
(13, 'G13', 'Rem & Kaki-kaki', 'Tuas rem terasa dalam, blong, atau kurang pakem', 'Jarak pengereman memanjang dan kurang responsif.'),
(14, 'G14', 'Bahan Bakar', 'Mesin sering mati mendadak saat langsam (idle)', 'Putaran stasioner tidak stabil dan mesin tiba-tiba mati.'),
(15, 'G15', 'Mesin', 'Busi cepat kotor, basah, atau berwarna hitam pekat', 'Endapan karbon menumpuk pada elektroda busi.'),
(16, 'G16', 'Rem & Kaki-kaki', 'Motor terasa oleng atau bergetar di stang saat melewati jalan rata', 'Kestabilan kemudi berkurang saat berkendara.'),
(17, 'G17', 'Rem & Kaki-kaki', 'Terdengar bunyi jedug dari shockbreaker depan/belakang', 'Peredam kejut terasa keras atau bocor oli di tabung shock.'),
(18, 'G18', 'CVT / Transmisi', 'Rantai berisik, kendur, atau terasa menyentak (Bebek/Sport)', 'Suara berisik dari area gear dan rantai roda belakang.')
ON DUPLICATE KEY UPDATE nama_gejala = VALUES(nama_gejala);

INSERT INTO kerusakan (id, kode_kerusakan, nama_kerusakan, tingkat_urgensi, deskripsi, solusi_perbaikan, estimasi_biaya_min, estimasi_biaya_max) VALUES
(1, 'K01', 'Aki (Accu) Soak / Sistem Pengisian Lemah', 'Tinggi',
 'Kapasitas penyimpanan daya aki sudah menurun atau kiprok tidak mengisi dengan optimal sehingga sistem starter dan kelistrikan terganggu.',
 'Periksa tegangan aki dengan multitester (normal 12.4V-12.8V), bersihkan terminal aki, lakukan pengisian ulang atau ganti aki baru serta cek kiprok/spull.',
 180000, 350000),
(2, 'K02', 'Sistem Injeksi / Karburator Kotor & Busi Bermasalah', 'Sedang',
 'Penumpukan kerak karbon pada throttle body, injektor, atau karburator disertai kondisi busi yang melemah menyebabkan pembakaran tidak sempurna.',
 'Lakukan servis pembersihan throttle body/karburator, pembersihan injektor (infus injeksi), cek filter udara, dan ganti busi baru sesuai spesifikasi pabrikan.',
 95000, 220000),
(3, 'K03', 'Kampas Ganda & Komponen CVT Kotor / Aus (Motor Matic)', 'Sedang',
 'Debu kampas ganda menumpuk di mangkok kopling serta keausan pada roller atau v-belt membuat akselerasi bergetar (gredek) dan tarikan berat.',
 'Buka bak CVT, bersihkan rumah CVT & mangkok kopling, amplas halus kampas ganda, serta periksa dan ganti roller atau v-belt bila sudah aus/retak.',
 85000, 320000),
(4, 'K04', 'Oli Mesin Telat Ganti / Kebocoran Seal Mesin', 'Darurat',
 'Pelumasan internal mesin berkurang akibat oli sudah encer/habis atau adanya rembesan pada seal/paking sehingga komponen bergesekan keras.',
 'Segera hentikan pemakaian jarak jauh, kuras dan ganti oli mesin dengan spesifikasi SAE yang sesuai, cek paking/seal blok mesin, serta periksa kondisi ring piston.',
 65000, 450000),
(5, 'K05', 'Kampas Rem Aus & Minyak Rem Berkurang', 'Darurat',
 'Ketebalan kampas rem depan/belakang sudah melewati batas aman atau minyak rem kotor/berangin sehingga daya pengereman menurun.',
 'Ganti kampas rem cakram/tromol baru, bersihkan kaliper rem, cek ketebalan piringan cakram, dan kuras/ganti minyak rem DOT 3/DOT 4 serta buang angin palsu.',
 55000, 180000),
(6, 'K06', 'Komstir / Bearing Roda & Shockbreaker Bermasalah', 'Tinggi',
 'Keausan pada pelor komstir, bearing roda, atau kebocoran seal shockbreaker menyebabkan motor limbung dan hentakan tidak teredam.',
 'Setel ulang atau ganti satu set komstir, periksa bearing roda depan-belakang, dan ganti seal shockbreaker serta isi ulang oli shock.',
 120000, 380000),
(7, 'K07', 'Gear Set & Rantai Aus (Motor Bebek / Sport)', 'Sedang',
 'Mata gear sudah runcing dan rantai mengalami pemuaian tidak merata sehingga menimbulkan suara berisik dan hentakan tenaga.',
 'Lumasi rantai secara berkala, setel ketegangan rantai sesuai standar (20-30 mm), atau ganti 1 paket gear set dan rantai.',
 150000, 320000),
(8, 'K08', 'Filter Udara & Sensor Idle (ISC/TPS) Bermasalah', 'Sedang',
 'Sumbatan pada filter udara atau gangguan sensor langsam menyebabkan suplai udara tidak stabil dan mesin mudah mati saat stasioner.',
 'Ganti filter udara baru, bersihkan sensor ISC/IACV, dan lakukan reset ECU/ECM di bengkel menggunakan scanner diagnostik.',
 75000, 200000)
ON DUPLICATE KEY UPDATE nama_kerusakan = VALUES(nama_kerusakan);

INSERT INTO aturan_diagnosa (kerusakan_id, gejala_id, bobot) VALUES
-- K01: Aki Soak
(1, 1, 1.50), (1, 2, 1.30), (1, 3, 1.20),
-- K02: Sistem Injeksi / Karburator & Busi
(2, 4, 1.40), (2, 5, 1.20), (2, 6, 1.10), (2, 14, 1.00), (2, 15, 1.30),
-- K03: CVT Kotor / Aus
(3, 9, 1.50), (3, 10, 1.30), (3, 11, 1.20),
-- K04: Oli Mesin / Kebocoran
(4, 7, 1.40), (4, 8, 1.50), (4, 11, 0.80),
-- K05: Kampas Rem
(5, 12, 1.40), (5, 13, 1.50),
-- K06: Kaki-kaki & Shock
(6, 16, 1.40), (6, 17, 1.40),
-- K07: Gear Set & Rantai
(7, 18, 1.60), (7, 11, 0.90),
-- K08: Filter Udara & Sensor Idle
(8, 4, 1.10), (8, 5, 1.00), (8, 14, 1.50), (8, 3, 0.90)
ON DUPLICATE KEY UPDATE bobot = VALUES(bobot);

INSERT INTO paket_perawatan (id, kode_perawatan, nama_perawatan, jenis_transmisi, interval_km, interval_bulan, prioritas, estimasi_biaya, keterangan) VALUES
(1, 'P01', 'Penggantian Oli Mesin Berkala', 'Semua', 2500, 2, 'Wajib', 65000, 'Menjaga pelumasan piston, noken as, dan mencegah mesin overheat.'),
(2, 'P02', 'Penggantian Oli Gardan / Transmisi Matic', 'Matic', 8000, 6, 'Wajib', 25000, 'Melumasi gear rasio belakang motor matic agar tidak berdengung.'),
(3, 'P03', 'Servis & Pembersihan CVT + Cek Roller/V-Belt', 'Matic', 8000, 6, 'Wajib', 85000, 'Menghilangkan getaran gredek dan memastikan akselerasi tetap responsif.'),
(4, 'P04', 'Penggantian V-Belt & Roller Set', 'Matic', 24000, 18, 'Wajib', 260000, 'Mencegah V-belt putus mendadak di jalan akibat karet getas.'),
(5, 'P05', 'Pembersihan Throttle Body / Injeksi & Cek Busi', 'Semua', 10000, 8, 'Disarankan', 95000, 'Menjaga efisiensi bahan bakar dan kelancaran pembakaran mesin.'),
(6, 'P06', 'Penggantian Filter Udara', 'Semua', 12000, 10, 'Wajib', 60000, 'Menyaring debu agar ruang bakar tetap bersih dan tarikan enteng.'),
(7, 'P07', 'Pengecekan Kampas Rem & Kuras Minyak Rem', 'Semua', 10000, 8, 'Wajib', 75000, 'Menjamin keselamatan pengereman di jalan basah maupun kering.'),
(8, 'P08', 'Penyetelan & Pelumasan Rantai + Cek Gear Set', 'Bebek', 3000, 3, 'Wajib', 35000, 'Memperpanjang usia gear set dan menjaga penyaluran tenaga halus.'),
(9, 'P09', 'Penyetelan & Pelumasan Rantai + Cek Gear Set', 'Sport', 2500, 2, 'Wajib', 45000, 'Menjaga rantai tetap lentur dan tidak berisik pada tarikan tinggi.'),
(10, 'P10', 'Pemeriksaan Air Radiator / Coolant & Aki', 'Semua', 12000, 12, 'Disarankan', 50000, 'Mencegah mesin overheat dan memastikan kelistrikan starter stabil.')
ON DUPLICATE KEY UPDATE nama_perawatan = VALUES(nama_perawatan);
