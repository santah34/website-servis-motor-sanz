# Sanz Mecanic — Sistem Informasi Konsultasi Kerusakan Kendaraan & Rekomendasi Perawatan Motor Berbasis Web (MySQL)

Aplikasi web PHP 8 + MySQL untuk melakukan **Login/Registrasi**, **Input Data Kendaraan & Gejala Kerusakan**, serta menghasilkan **Output Diagnosa Kerusakan (Forward Chaining berbobot), Estimasi Biaya, dan Rekomendasi Perawatan Berkala Motor**.

## Fitur Utama
1. **Autentikasi & Multi-Role (`login.php`, `register.php`, `logout.php`)**
   - Login menggunakan username/email dengan hashing `PASSWORD_BCRYPT` dan proteksi CSRF.
   - Registrasi akun pemilik motor baru.
   - Pemisahan role: **Pemilik Motor (`user`)** dan **Admin / Mekanik (`admin`)**.
2. **Input Data Kendaraan (`kendaraan.php`)**
   - Tambah, ubah, dan hapus data motor (Merk, Tipe, Transmisi Matic/Bebek/Sport, Tahun, Plat Nomor, Kilometer).
3. **Input Konsultasi Kerusakan & Servis (`konsultasi_input.php`)**
   - Memilih unit motor, mengisi kilometer odometer saat ini, lama bulan sejak servis terakhir, checklist gejala berdasarkan kategori (*Mesin, Kelistrikan, CVT/Transmisi, Rem & Kaki-kaki, Bahan Bakar*), dan keluhan tambahan.
4. **Output Hasil Diagnosa, Rekomendasi Perawatan & Cetak Laporan (`konsultasi_hasil.php`, `riwayat.php`)**
   - Menghitung skor kecocokan gejala terhadap basis aturan kerusakan (`aturan_diagnosa`).
   - Menampilkan diagnosa utama, ranking kemungkinan kerusakan, solusi perbaikan, serta estimasi biaya.
   - Menghasilkan checklist rekomendasi perawatan berkala (`Segera Ganti / Servis`, `Jadwal Dekat`, `Pantau Berkala`) sesuai odometer & jenis transmisi.
   - Mendukung mode **Cetak / Simpan PDF** dan review catatan mekanik (untuk role admin).
5. **Manajemen Basis Pengetahuan Admin (`admin_master.php`, `admin_perawatan.php`)**
   - Kelola master Gejala, Kerusakan, Aturan Diagnosa (bobot), dan Paket Perawatan Berkala.

## Cara Menjalankan (XAMPP / PHP Built-in Server + MySQL)
1. Nyalakan **MySQL** melalui XAMPP Control Panel.
2. Sesuaikan konfigurasi database di `config/database.php` bila user/password/port MySQL Anda berbeda (default: host `127.0.0.1`, port `3306`, user `root`, password kosong).
3. Jalankan web server PHP di folder project ini:
   ```powershell
   php -S localhost:8000
   ```
   *(Atau pindahkan folder ke `C:\xampp\htdocs\sanz-mecanic` dan akses `http://localhost/sanz-mecanic` melalui Apache XAMPP).*
4. Buka `http://localhost:8000/setup.php` untuk membuat database `db_konsultasi_motor` beserta seluruh tabel dan data awal secara otomatis (atau impor `database.sql` via phpMyAdmin).
5. Login menggunakan akun demo:
   - **Pengguna Motor:** `budi` / `user123`
   - **Admin / Mekanik:** `admin` / `admin123`
