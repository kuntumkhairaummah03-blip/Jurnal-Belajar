<?php
$page_title = "Beranda";
require_once 'config.php';
require_once 'includes/header.php';

// Inisialisasi statistik (dengan fallback jika database belum terisi atau terjadi error)
$total_siswa = 3;
$total_jurnal = 4;
$jurnal_valid = 2;

try {
    // Hitung total siswa
    $stmt_siswa = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'siswa'");
    $total_siswa = $stmt_siswa->fetchColumn();

    // Hitung total jurnal
    $stmt_jurnal = $pdo->query("SELECT COUNT(*) FROM journals");
    $total_jurnal = $stmt_jurnal->fetchColumn();

    // Hitung jurnal disetujui
    $stmt_valid = $pdo->query("SELECT COUNT(*) FROM journals WHERE status = 'approved'");
    $jurnal_valid = $stmt_valid->fetchColumn();
} catch (Exception $e) {
    // Gunakan nilai default jika query gagal (db belum diimpor)
}
?>

<!-- Hero Section -->
<header class="hero-section d-flex align-items-center">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-7 text-center animate-fade-in">
                <div class="mb-4">
                    <img src="assets/logo.png" alt="Logo SMA N 1 Lembah Gumanti" class="img-fluid animate-fade-in" style="max-height: 180px; filter: drop-shadow(0 6px 20px rgba(0,0,0,0.6));">
                </div>
                <span class="badge bg-gold text-navy-dark px-3 py-2 rounded-pill fw-bold mb-3">
                    <i class="bi bi-rocket-takeoff-fill me-1"></i> Jurnal Harian Siswa
                </span>
                <h1 class="display-4 fw-bold text-white mb-3">
                    <span class="text-gold">SMA NEGERI 1 LEMBAH GUMANTI</span>
                </h1>
                <p class="lead text-white-50 mb-4">
                    Catat perkembangan belajarmu setiap hari secara sistematis. Diskusikan kendala belajarmu dan dapatkan validasi serta umpan balik langsung dari Bapak/Ibu Guru.
                </p>
                <div class="d-flex gap-3 justify-content-center">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($_SESSION['role'] === 'siswa'): ?>
                            <a href="siswa_dashboard.php" class="btn btn-gold btn-lg px-4 py-3">
                                <i class="bi bi-speedometer2 me-2"></i> Ke Dashboard Siswa
                            </a>
                        <?php else: ?>
                            <a href="guru_dashboard.php" class="btn btn-gold btn-lg px-4 py-3">
                                <i class="bi bi-speedometer2 me-2"></i> Ke Dashboard Guru
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-gold btn-lg px-4 py-3">
                            <i class="bi bi-box-arrow-in-right me-2"></i> Masuk Sekarang
                        </a>
                        <a href="#alur" class="btn btn-outline-light btn-lg px-4 py-3">
                            Pelajari Alur
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Statistik Section -->
<section class="container my-5 py-4">
    <div class="row g-4 text-center">
        <div class="col-md-4">
            <div class="card-modern p-4">
                <div class="h1 fw-extrabold text-navy-dark mb-1"><?= $total_siswa; ?></div>
                <div class="text-muted fw-semibold">Siswa Terdaftar</div>
                <div class="small text-gold mt-2"><i class="bi bi-person-check-fill"></i> Terverifikasi Sistem</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-modern p-4">
                <div class="h1 fw-extrabold text-navy-dark mb-1"><?= $total_jurnal; ?></div>
                <div class="text-muted fw-semibold">Jurnal Dikirim</div>
                <div class="small text-gold mt-2"><i class="bi bi-send-fill"></i> Konten Pembelajaran</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-modern p-4">
                <div class="h1 fw-extrabold text-navy-dark mb-1"><?= $jurnal_valid; ?></div>
                <div class="text-muted fw-semibold">Jurnal Tervalidasi</div>
                <div class="small text-gold mt-2"><i class="bi bi-patch-check-fill"></i> Disetujui Guru</div>
            </div>
        </div>
    </div>
</section>

<!-- Alur Kerja Jurnal Section -->
<section id="alur" class="bg-white py-5 border-top border-bottom border-light">
    <div class="container py-4">
        <div class="text-center mb-5">
            <h2 class="fw-bold text-navy-dark">Alur Penggunaan Jurnal Belajar</h2>
            <p class="text-muted">Proses pencatatan hingga validasi jurnal yang mudah dan efisien</p>
        </div>
        
        <div class="row g-4">
            <!-- Step 1 -->
            <div class="col-lg-3 col-md-6 text-center">
                <div class="d-flex flex-column align-items-center">
                    <div class="icon-wrapper-gold">
                        <i class="bi bi-box-arrow-in-right"></i>
                    </div>
                    <h5 class="fw-bold text-navy-dark mb-2">1. Login Akun</h5>
                    <p class="text-muted small px-3">Siswa/Guru masuk menggunakan nomor induk (NIS/NIP) masing-masing.</p>
                </div>
            </div>
            
            <!-- Step 2 -->
            <div class="col-lg-3 col-md-6 text-center">
                <div class="d-flex flex-column align-items-center">
                    <div class="icon-wrapper-gold">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <h5 class="fw-bold text-navy-dark mb-2">2. Isi Jurnal Harian</h5>
                    <p class="text-muted small px-3">Siswa mencatat mapel, materi yang dipelajari, serta kendala yang dialami.</p>
                </div>
            </div>
            
            <!-- Step 3 -->
            <div class="col-lg-3 col-md-6 text-center">
                <div class="d-flex flex-column align-items-center">
                    <div class="icon-wrapper-gold">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h5 class="fw-bold text-navy-dark mb-2">3. Validasi Guru</h5>
                    <p class="text-muted small px-3">Guru memeriksa kesesuaian jurnal, menyetujui, atau memberikan catatan revisi.</p>
                </div>
            </div>
            
            <!-- Step 4 -->
            <div class="col-lg-3 col-md-6 text-center">
                <div class="d-flex flex-column align-items-center">
                    <div class="icon-wrapper-gold">
                        <i class="bi bi-journal-text"></i>
                    </div>
                    <h5 class="fw-bold text-navy-dark mb-2">4. Pantau Riwayat</h5>
                    <p class="text-muted small px-3">Siswa melihat status validasi dan catatan masukan dari guru di dashboard.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Tentang Sistem -->
<section class="container my-5 py-4">
    <div class="row align-items-center g-5">
        <div class="col-lg-6">
            <h2 class="fw-bold text-navy-dark mb-4">Mengapa Menggunakan Jurnal Digital?</h2>
            <div class="d-flex gap-3 mb-4">
                <div class="text-gold pt-1">
                    <i class="bi bi-check-circle-fill h4"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-navy-dark">Pemantauan Real-time</h5>
                    <p class="text-muted small">Guru dapat memantau apa yang dipelajari siswa setiap harinya langsung tanpa harus mengumpulkan buku catatan fisik.</p>
                </div>
            </div>
            <div class="d-flex gap-3 mb-4">
                <div class="text-gold pt-1">
                    <i class="bi bi-check-circle-fill h4"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-navy-dark">Mengidentifikasi Kendala Lebih Cepat</h5>
                    <p class="text-muted small">Siswa dapat menulis kesulitan belajarnya secara jujur, memudahkan guru memberikan bimbingan khusus.</p>
                </div>
            </div>
            <div class="d-flex gap-3">
                <div class="text-gold pt-1">
                    <i class="bi bi-check-circle-fill h4"></i>
                </div>
                <div>
                    <h5 class="fw-bold text-navy-dark">Bebas Kertas (Go Green)</h5>
                    <p class="text-muted small">Mengurangi penggunaan kertas dan mempermudah pencarian arsip jurnal belajar siswa dari bulan-bulan sebelumnya.</p>
                </div>
            </div>
        </div>
        <div class="col-lg-6 text-center">
            <!-- Large decorative card representing navy and white theme -->
            <div class="p-5 bg-navy-gradient text-white rounded-4 shadow-lg text-start position-relative">
                <i class="bi bi-quote text-gold display-1 position-absolute top-0 end-0 opacity-10 p-3"></i>
                <h4 class="fw-bold text-gold mb-3">Motto Pembelajaran</h4>
                <p class="lead italic text-white-50">"Belajar bukan hanya tentang menyelesaikan tugas, tetapi tentang mendokumentasikan setiap proses pemahaman serta bangkit dari setiap kendala yang ditemui."</p>
                <hr class="border-gold border-opacity-50 my-4">
                <div class="d-flex align-items-center">
                    <div class="avatar bg-white bg-opacity-25 rounded-circle d-flex align-items-center justify-content-center text-gold fw-bold me-3" style="width: 50px; height: 50px;">
                        AG
                    </div>
                    <div>
                        <div class="fw-bold">Bimbingan Konseling & Kurikulum</div>
                        <div class="text-white-50 small">Tim E-Learning Sekolah</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
