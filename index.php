<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Beranda';
$isHomePage = true;
$flash = getFlash();

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($flash): ?>
    <div style="background:var(--dark-bg); padding:12px 20px 0;">
        <div class="container">
            <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>" style="margin-bottom:0;">
                <?= e($flash['message']) ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- HERO SECTION (Dark Charcoal + Blue Highlight + Red CTA) -->
<section class="auto-hero">
    <div class="auto-hero-bg">
        <div class="auto-hero-inner">
            <div class="hero-copy">
                <h1>
                    Servis &amp; Diagnosa Motor
                    <span class="hero-blue">Yang Bisa Dipercaya</span>
                </h1>
                <p>
                    Konsultasi kerusakan mesin, kelistrikan, CVT, sistem rem, injeksi, serta rekomendasi jadwal perawatan berkala berdasarkan odometer &amp; metode Forward Chaining.
                </p>
                <div class="hero-cta-row">
                    <a href="konsultasi_input.php" class="btn btn-primary" style="text-transform:uppercase; padding:12px 22px;">
                        Mulai Konsultasi
                    </a>
                    <a href="<?= isLoggedIn() ? 'riwayat.php' : 'register.php' ?>" class="btn btn-blue" style="text-transform:uppercase; padding:12px 22px;">
                        <?= isLoggedIn() ? 'Lihat Riwayat & Biaya' : 'Daftar Akun Gratis' ?>
                    </a>
                </div>
            </div>

            <div class="hero-mechanic-card">
                <div class="hero-mechanic-frame">
                    <img src="assets/img/profil-mekanik.jpg" alt="Mekanik Sanz Mecanic">
                    <div class="hero-mechanic-badge">
                        <div>
                            <strong>Sanz Mecanic Workshop</strong>
                            <span>Diagnosa Akurat &bull; Matic, Bebek &amp; Sport</span>
                        </div>
                        <span class="badge badge-danger" style="background:var(--primary); color:#fff;">READY</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4-COLUMN TRUST STRIP -->
    <div class="hero-trust-strip">
        <div class="hero-trust-grid">
            <div class="hero-trust-item">
                <div class="hero-trust-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div class="hero-trust-text">
                    <strong>Diagnosa Real-Time</strong>
                    <span>Hasil cepat &amp; terstruktur</span>
                </div>
            </div>

            <div class="hero-trust-item">
                <div class="hero-trust-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                </div>
                <div class="hero-trust-text">
                    <strong>Mekanik Berpengalaman</strong>
                    <span>Berbasis pengetahuan pakar</span>
                </div>
            </div>

            <div class="hero-trust-item">
                <div class="hero-trust-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
                </div>
                <div class="hero-trust-text">
                    <strong>Rekomendasi KM Akurat</strong>
                    <span>Jadwal servis otomatis</span>
                </div>
            </div>

            <div class="hero-trust-item">
                <div class="hero-trust-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                </div>
                <div class="hero-trust-text">
                    <strong>Laporan Cetak Resmi</strong>
                    <span>Estimasi biaya transparan</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 1: OUR SERVICES (Dark Photo Grid on White Background) -->
<section id="layanan" class="section-white">
    <h2 class="section-title-center">Layanan <span>Bengkel Kami</span></h2>

    <div class="services-photo-grid">
        <a href="konsultasi_input.php" class="service-photo-card">
            <img src="assets/img/service-oli.jpg" alt="Servis & Ganti Oli">
            <div class="service-photo-content">
                <div class="service-red-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                </div>
                <h3>Servis &amp; Ganti Oli</h3>
                <p>Deteksi mesin cepat panas, suara kasar, serta pengingat ganti oli setiap 2.500 KM.</p>
            </div>
        </a>

        <a href="konsultasi_input.php" class="service-photo-card">
            <img src="assets/img/service-cvt.jpg" alt="Servis CVT & Transmisi">
            <div class="service-photo-content">
                <div class="service-red-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                </div>
                <h3>Servis CVT &amp; Transmisi</h3>
                <p>Solusi motor bergetar (gredek), tarikan awal berat, roller aus, dan cek V-Belt.</p>
            </div>
        </a>

        <a href="konsultasi_input.php" class="service-photo-card">
            <img src="assets/img/service-rem-aki.jpg" alt="Sistem Rem & Kelistrikan">
            <div class="service-photo-content">
                <div class="service-red-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                </div>
                <h3>Rem &amp; Sistem Aki</h3>
                <p>Analisa aki tekor, starter lemah, lampu redup, serta keausan kampas rem cakram.</p>
            </div>
        </a>

        <a href="konsultasi_input.php" class="service-photo-card">
            <img src="assets/img/hero-main.jpg" alt="Diagnosa Mesin">
            <div class="service-photo-content">
                <div class="service-red-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                </div>
                <h3>Diagnosa Mesin Akurat</h3>
                <p>Identifikasi kerusakan berbasis gejala dengan persentase kecocokan Forward Chaining.</p>
            </div>
        </a>

        <a href="konsultasi_input.php" class="service-photo-card">
            <img src="assets/img/profil-mekanik.jpg" alt="Tune Up & Injeksi" style="object-position:center top;">
            <div class="service-photo-content">
                <div class="service-red-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                </div>
                <h3>Tune Up &amp; Injeksi</h3>
                <p>Atasi mesin brebet, boros BBM, busi kotor, dan langsam sering mati mendadak.</p>
            </div>
        </a>

        <a href="notifikasi.php" class="service-photo-card">
            <img src="assets/img/service-oli.jpg" alt="Pengingat Perawatan Berkala">
            <div class="service-photo-content">
                <div class="service-red-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                </div>
                <h3>Pengingat Servis Berkala</h3>
                <p>Pantau komponen yang wajib diganti berdasarkan jarak tempuh dan bulan servis terakhir.</p>
            </div>
        </a>
    </div>

    <div class="services-cta-wrap">
        <a href="konsultasi_input.php" class="btn btn-outline" style="text-transform:uppercase; padding:11px 28px; border-width:1.5px;">
            Lihat Semua Layanan &amp; Diagnosa
        </a>
    </div>
</section>

<!-- SECTION 2: WHY DRIVERS CHOOSE US -->
<section id="kenapa-kami" class="section-gray">
    <h2 class="section-title-center">Kenapa Pengendara <span>Memilih Kami</span></h2>

    <div class="why-grid">
        <div class="why-item">
            <div class="why-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
            </div>
            <strong>Mekanik<br>Berpengalaman</strong>
        </div>

        <div class="why-item">
            <div class="why-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
            <strong>Estimasi Biaya<br>Transparan</strong>
        </div>

        <div class="why-item">
            <div class="why-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
            </div>
            <strong>Diagnosa<br>Sistem Pakar</strong>
        </div>

        <div class="why-item">
            <div class="why-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
            <strong>Proses Cepat<br>&amp; Praktis</strong>
        </div>

        <div class="why-item">
            <div class="why-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4"/></svg>
            </div>
            <strong>Sparepart<br>Berkualitas</strong>
        </div>

        <div class="why-item">
            <div class="why-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <strong>Jaminan<br>Perawatan</strong>
        </div>

        <div class="why-item">
            <div class="why-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </div>
            <strong>Laporan Cetak<br>Tersedia</strong>
        </div>
    </div>
</section>

<!-- SECTION 3: DARK SPLIT QUICK-CONSULT BANNER -->
<section class="booking-banner">
    <div class="booking-grid">
        <div class="booking-left">
            <div class="booking-thumb">
                <img src="assets/img/profil-mekanik.jpg" alt="Cek Motor di Sanz Mecanic">
            </div>
            <div class="booking-copy">
                <h2>Butuh Cek Motor <span>Hari Ini?</span></h2>
                <p>Konsultasikan keluhan motor Anda secara online dalam hitungan detik sebelum datang ke bengkel.</p>
                <ul class="booking-checks">
                    <li>Gratis diagnosa gejala online</li>
                    <li>Estimasi biaya perbaikan transparan</li>
                    <li>Rekomendasi ganti oli &amp; servis sesuai KM</li>
                    <li>Riwayat konsultasi tersimpan aman di MySQL</li>
                </ul>
            </div>
        </div>

        <form action="konsultasi_input.php" method="get" class="booking-form-card">
            <div class="booking-form-grid">
                <input type="text" name="merk" placeholder="Merk &amp; Tipe Motor (mis. Vario 150)">
                <input type="number" name="km" placeholder="Kilometer Saat Ini (mis. 12500)">
                <select name="transmisi">
                    <option value="">Jenis Transmisi</option>
                    <option value="Matic">Motor Matic</option>
                    <option value="Bebek">Motor Bebek</option>
                    <option value="Sport">Motor Sport</option>
                </select>
                <input type="text" name="keluhan" placeholder="Keluhan Utama (mis. CVT Gredek)">
            </div>
            <button type="submit" class="btn btn-primary btn-block" style="text-transform:uppercase; padding:12px;">
                Cek &amp; Diagnosa Motor Sekarang
            </button>
        </form>
    </div>
</section>

<!-- SECTION 4: TESTIMONIALS & SERVICE GUARANTEE -->
<section id="testimoni" class="section-gray">
    <div class="reviews-layout">
        <div class="rating-summary-box">
            <div class="rating-score">5.0</div>
            <div class="rating-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
            <div style="font-size:0.78rem; color:var(--muted);">Dari 250+ Ulasan Pengendara</div>
        </div>

        <div class="reviews-cards">
            <article class="review-card">
                <div class="review-card-head">
                    <span>Budi Santoso</span>
                    <span style="color:#f59e0b;">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                </div>
                <p style="margin:0;">Diagnosa sistemnya akurat banget. Motor Vario saya yang gredek langsung ketahuan masalahnya di kampas ganda beserta estimasi biayanya.</p>
            </article>

            <article class="review-card">
                <div class="review-card-head">
                    <span>Andi Pratama</span>
                    <span style="color:#f59e0b;">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                </div>
                <p style="margin:0;">Fitur pengingat perawatan berdasarkan KM sangat membantu. Tidak pernah telat ganti oli mesin dan oli gardan lagi.</p>
            </article>

            <article class="review-card">
                <div class="review-card-head">
                    <span>Rina Wijaya</span>
                    <span style="color:#f59e0b;">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
                </div>
                <p style="margin:0;">Pelayanan bengkel rapi dan transparan. Hasil konsultasinya bisa dicetak jadi pegangan saat datang ke mekanik.</p>
            </article>
        </div>

        <div class="guarantee-box">
            <h4>Jaminan Servis Kami</h4>
            <ul>
                <li>&#10003; Pengerjaan Mekanik Ahli</li>
                <li>&#10003; Suku Cadang Terjamin</li>
                <li>&#10003; Estimasi Jujur &amp; Terbuka</li>
                <li>&#10003; Laporan Hasil Bisa Dicetak</li>
            </ul>
        </div>
    </div>
</section>

<!-- SECTION 5: HOW IT WORKS (5 STEPS) -->
<section id="cara-kerja" class="section-white">
    <h2 class="section-title-center">Cara <span>Kerja Sistem</span></h2>

    <div class="steps-row">
        <div class="step-box">
            <div class="step-num-badge">1</div>
            <h4>Data Motor</h4>
            <p>Daftarkan merk, tipe, transmisi, dan nomor polisi motor Anda.</p>
        </div>

        <div class="step-box">
            <div class="step-num-badge">2</div>
            <h4>Input Gejala</h4>
            <p>Centang gejala yang dirasakan serta isi odometer KM terbaru.</p>
        </div>

        <div class="step-box">
            <div class="step-num-badge">3</div>
            <h4>Analisa Pakar</h4>
            <p>Mesin Forward Chaining menghitung bobot kecocokan kerusakan.</p>
        </div>

        <div class="step-box">
            <div class="step-num-badge">4</div>
            <h4>Solusi &amp; Biaya</h4>
            <p>Lihat diagnosa utama, langkah perbaikan, dan estimasi biaya.</p>
        </div>

        <div class="step-box">
            <div class="step-num-badge">5</div>
            <h4>Jadwal Servis</h4>
            <p>Dapatkan rekomendasi servis berkala dan cetak laporan bengkel.</p>
        </div>
    </div>
</section>

<!-- SECTION 6: BRAND STRIP -->
<section class="brands-strip">
    <div class="brands-inner">
        <div class="brands-label">Melayani Motor &amp; Sparepart Berkualitas:</div>
        <div class="brands-list">
            <span>HONDA</span>
            <span>YAMAHA</span>
            <span>SUZUKI</span>
            <span>KAWASAKI</span>
            <span style="color:var(--primary);">MOTUL</span>
            <span>CASTROL</span>
            <span style="color:var(--accent-blue);">NGK</span>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
