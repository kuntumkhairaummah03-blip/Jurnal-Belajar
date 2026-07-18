<?php
$page_title = "Dashboard Siswa";
require_once 'config.php';

// Proteksi halaman - wajib login & role siswa
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    header("Location: login.php");
    exit;
}

$siswa_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Handle flash message
if (isset($_SESSION['flash_msg'])) {
    $success_message = $_SESSION['flash_msg'];
    unset($_SESSION['flash_msg']);
}
if (isset($_SESSION['flash_err'])) {
    $error_message = $_SESSION['flash_err'];
    unset($_SESSION['flash_err']);
}

// Proses Tambah Jurnal (Post-Redirect-Get Pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = trim($_POST['tanggal']);
    $mata_pelajaran = trim($_POST['mata_pelajaran']);
    $materi = trim($_POST['materi']);
    $kendala = trim($_POST['kendala']);

    if (empty($tanggal) || empty($mata_pelajaran) || empty($materi)) {
        $_SESSION['flash_err'] = 'Tanggal, Mata Pelajaran, dan Materi Belajar wajib diisi!';
    } else {
        $berkas_name = null;
        $upload_ok = true;

        // Cek apakah ada berkas yang diunggah
        if (isset($_FILES['berkas']) && $_FILES['berkas']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['berkas']['tmp_name'];
            $file_name = $_FILES['berkas']['name'];
            $file_size = $_FILES['berkas']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Format berkas yang diperbolehkan
            $allowed_extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'jpeg', 'png'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($file_ext, $allowed_extensions)) {
                $_SESSION['flash_err'] = 'Format berkas tidak valid! Hanya diperbolehkan PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, ZIP/RAR, dan Gambar (JPG/PNG).';
                $upload_ok = false;
            } elseif ($file_size > $max_size) {
                $_SESSION['flash_err'] = 'Ukuran berkas terlalu besar! Maksimal ukuran adalah 5MB.';
                $upload_ok = false;
            } else {
                // Buat folder uploads jika belum ada di root
                $upload_dir = 'uploads';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Menghasilkan nama file unik
                $new_file_name = $_SESSION['username'] . '_' . time() . '_' . uniqid() . '.' . $file_ext;
                $upload_path = $upload_dir . '/' . $new_file_name;
                
                if (move_uploaded_file($file_tmp, $upload_path)) {
                    $berkas_name = $new_file_name;
                } else {
                    $_SESSION['flash_err'] = 'Gagal mengunggah berkas ke server.';
                    $upload_ok = false;
                }
            }
        } elseif (isset($_FILES['berkas']) && $_FILES['berkas']['error'] !== UPLOAD_ERR_NO_FILE) {
            $_SESSION['flash_err'] = 'Terjadi kesalahan saat mengunggah berkas.';
            $upload_ok = false;
        }

        if ($upload_ok) {
            try {
                $stmt = $pdo->prepare("INSERT INTO journals (siswa_id, tanggal, mata_pelajaran, materi, kendala, berkas, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$siswa_id, $tanggal, $mata_pelajaran, $materi, $kendala, $berkas_name]);
                
                $_SESSION['flash_msg'] = 'Jurnal harian berhasil ditambahkan dan menunggu validasi guru.';
            } catch (PDOException $e) {
                $_SESSION['flash_err'] = 'Gagal menyimpan jurnal: ' . $e->getMessage();
                // Hapus file yang sudah diunggah jika simpan ke database gagal
                if ($berkas_name && file_exists('uploads/' . $berkas_name)) {
                    unlink('uploads/' . $berkas_name);
                }
            }
        }
    }
    header("Location: siswa_dashboard.php");
    exit;
}

// Ambil data statistik siswa
$stat_total = 0;
$stat_approved = 0;
$stat_pending = 0;
$stat_rejected = 0;

try {
    // Total Jurnal
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM journals WHERE siswa_id = ?");
    $stmt->execute([$siswa_id]);
    $stat_total = $stmt->fetchColumn();

    // Jurnal Disetujui
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM journals WHERE siswa_id = ? AND status = 'approved'");
    $stmt->execute([$siswa_id]);
    $stat_approved = $stmt->fetchColumn();

    // Jurnal Tertunda
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM journals WHERE siswa_id = ? AND status = 'pending'");
    $stmt->execute([$siswa_id]);
    $stat_pending = $stmt->fetchColumn();

    // Jurnal Ditolak
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM journals WHERE siswa_id = ? AND status = 'rejected'");
    $stmt->execute([$siswa_id]);
    $stat_rejected = $stmt->fetchColumn();

    // Ambil riwayat jurnal siswa beserta info guru validator (jika ada)
    $stmt_history = $pdo->prepare("
        SELECT j.*, u.nama AS nama_guru 
        FROM journals j 
        LEFT JOIN users u ON j.validated_by = u.id 
        WHERE j.siswa_id = ? 
        ORDER BY j.tanggal DESC, j.id DESC
    ");
    $stmt_history->execute([$siswa_id]);
    $journals = $stmt_history->fetchAll();

} catch (PDOException $e) {
    $error_message = 'Gagal memuat data statistik: ' . $e->getMessage();
}

require_once 'includes/header.php';
?>

<div class="container py-5">
    <!-- Top Welcome Banner with Profile Info -->
    <div class="row mb-5 animate-fade-in">
        <div class="col-12">
            <div class="card-modern p-4 bg-navy-gradient text-white position-relative overflow-hidden" style="border-radius: 20px;">
                <i class="bi bi-journal-check text-gold display-1 position-absolute top-50 end-0 translate-middle-y opacity-10 me-4"></i>
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <span class="badge bg-gold text-navy-dark px-3 py-1 rounded-pill fw-bold mb-2">PROFIL SISWA</span>
                        <h2 class="fw-bold mb-1 text-white"><?= htmlspecialchars($_SESSION['nama']); ?></h2>
                        <div class="d-flex flex-wrap gap-3 mt-2 text-white-50">
                            <span><i class="bi bi-card-text text-gold me-1"></i> NIS: <strong><?= htmlspecialchars($_SESSION['username']); ?></strong></span>
                            <span><i class="bi bi-mortarboard-fill text-gold me-1"></i> Kelas: <strong><?= htmlspecialchars($_SESSION['kelas']); ?></strong></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert Notifications -->
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 text-white bg-success bg-opacity-25 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success_message); ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 text-white bg-danger bg-opacity-25 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error_message); ?>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Statistik Ringkas Cards -->
    <div class="row g-4 mb-5 animate-fade-in" style="animation-delay: 0.1s;">
        <div class="col-md-3 col-sm-6">
            <div class="card-modern p-3 text-center border-bottom border-primary border-4">
                <i class="bi bi-files text-primary h3 mb-2 d-block"></i>
                <span class="text-muted small fw-bold">Total Jurnal</span>
                <h3 class="fw-extrabold text-navy-dark mt-1"><?= $stat_total; ?></h3>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-modern p-3 text-center border-bottom border-success border-4">
                <i class="bi bi-check-circle-fill text-success h3 mb-2 d-block"></i>
                <span class="text-muted small fw-bold">Disetujui</span>
                <h3 class="fw-extrabold text-success mt-1"><?= $stat_approved; ?></h3>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-modern p-3 text-center border-bottom border-warning border-4">
                <i class="bi bi-hourglass-split text-warning h3 mb-2 d-block"></i>
                <span class="text-muted small fw-bold">Tertunda</span>
                <h3 class="fw-extrabold text-warning mt-1"><?= $stat_pending; ?></h3>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-modern p-3 text-center border-bottom border-danger border-4">
                <i class="bi bi-x-circle-fill text-danger h3 mb-2 d-block"></i>
                <span class="text-muted small fw-bold">Ditolak/Revisi</span>
                <h3 class="fw-extrabold text-danger mt-1"><?= $stat_rejected; ?></h3>
            </div>
        </div>
    </div>

    <!-- Konten Utama: Form Input & Riwayat -->
    <div class="row g-5">
        <!-- Form Input Jurnal -->
        <div class="col-lg-5 animate-fade-in" style="animation-delay: 0.2s;">
            <div class="card-modern p-4" style="border-top: 4px solid var(--gold);">
                <div class="d-flex align-items-center mb-4">
                    <div class="p-2 bg-navy-dark text-gold rounded-3 me-3" style="width: 42px; height: 42px; display: flex; align-items: center; justify-content: center;">
                        <i class="bi bi-journal-plus h5 mb-0"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold text-navy-dark mb-0">Input Jurnal Harian</h4>
                        <span class="text-muted small">Catat apa yang kamu pelajari hari ini</span>
                    </div>
                </div>

                <form action="siswa_dashboard.php" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="tanggal" class="form-label fw-bold text-navy-medium small">Tanggal Belajar</label>
                        <input type="date" class="form-control form-control-modern" id="tanggal" name="tanggal" value="<?= date('Y-m-d'); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="mata_pelajaran" class="form-label fw-bold text-navy-medium small">Mata Pelajaran</label>
                        <input type="text" class="form-control form-control-modern" id="mata_pelajaran" name="mata_pelajaran" placeholder="Contoh: Pemrograman Web" required>
                    </div>

                    <div class="mb-3">
                        <label for="materi" class="form-label fw-bold text-navy-medium small">Materi Yang Dipelajari</label>
                        <textarea class="form-control form-control-modern" id="materi" name="materi" rows="4" placeholder="Jelaskan secara ringkas materi yang kamu pelajari hari ini..." required></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="kendala" class="form-label fw-bold text-navy-medium small">Kendala / Tantangan Belajar</label>
                        <textarea class="form-control form-control-modern" id="kendala" name="kendala" rows="3" placeholder="Tuliskan kesulitan yang kamu temukan (opsional)..."></textarea>
                    </div>

                    <div class="mb-4">
                        <label for="berkas" class="form-label fw-bold text-navy-medium small">Lampiran Berkas / Tugas (Opsional)</label>
                        <input type="file" class="form-control form-control-modern" id="berkas" name="berkas">
                        <div class="form-text text-muted" style="font-size: 0.75rem;">PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, ZIP/RAR, atau Gambar. Maks 5MB.</div>
                    </div>

                    <button type="submit" class="btn btn-gold w-100 py-2.5 rounded-3 text-navy-dark">
                        <i class="bi bi-send-fill me-1"></i> Kirim Jurnal Belajar
                    </button>
                </form>
            </div>
        </div>

        <!-- Riwayat Jurnal -->
        <div class="col-lg-7 animate-fade-in" style="animation-delay: 0.3s;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold text-navy-dark mb-0">Riwayat Jurnal Harian</h4>
                    <span class="text-muted small">Daftar jurnal yang telah kamu kirim</span>
                </div>
                <span class="badge bg-navy-dark text-white py-2 px-3 rounded-pill"><?= count($journals); ?> Entri</span>
            </div>

            <?php if (empty($journals)): ?>
                <div class="card-modern p-5 text-center">
                    <i class="bi bi-journal-x text-muted display-4 mb-3 d-block"></i>
                    <h5 class="fw-bold text-navy-medium">Belum Ada Jurnal</h5>
                    <p class="text-muted small mb-0">Kamu belum pernah mengirimkan jurnal harian belajar. Silakan isi form di sebelah kiri.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($journals as $journal): ?>
                        <div class="card-modern p-4 position-relative border-start border-4 <?= $journal['status'] === 'approved' ? 'border-success' : ($journal['status'] === 'rejected' ? 'border-danger' : 'border-warning'); ?>">
                            
                            <!-- Badges & Header -->
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                                <div>
                                    <h5 class="fw-bold text-navy-dark mb-0"><?= htmlspecialchars($journal['mata_pelajaran']); ?></h5>
                                    <span class="text-muted small"><i class="bi bi-calendar3 text-gold me-1"></i> <?= date('d M Y', strtotime($journal['tanggal'])); ?></span>
                                </div>
                                <div>
                                    <?php if ($journal['status'] === 'approved'): ?>
                                        <span class="badge-approved"><i class="bi bi-check-circle-fill me-1"></i> Disetujui</span>
                                    <?php elseif ($journal['status'] === 'rejected'): ?>
                                        <span class="badge-rejected"><i class="bi bi-x-circle-fill me-1"></i> Ditolak / Revisi</span>
                                    <?php else: ?>
                                        <span class="badge-pending"><i class="bi bi-hourglass-split me-1"></i> Menunggu Validasi</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Content -->
                            <div class="mb-3">
                                <h6 class="fw-bold text-navy-medium mb-1 small text-uppercase">Materi:</h6>
                                <p class="text-muted small mb-2 text-justify"><?= nl2br(htmlspecialchars($journal['materi'])); ?></p>
                                
                                <?php if (!empty($journal['kendala'])): ?>
                                    <h6 class="fw-bold text-danger mb-1 small text-uppercase">Kendala/Kesulitan:</h6>
                                    <p class="text-danger bg-danger bg-opacity-10 p-2 rounded small mb-2"><?= nl2br(htmlspecialchars($journal['kendala'])); ?></p>
                                <?php endif; ?>

                                <?php if (!empty($journal['berkas'])): ?>
                                    <h6 class="fw-bold text-navy-medium mb-1 small text-uppercase mt-2">Lampiran Berkas:</h6>
                                    <div class="bg-white border p-2 rounded d-flex align-items-center justify-content-between">
                                        <span class="small text-muted text-truncate me-2" style="max-width: 80%;" title="<?= htmlspecialchars($journal['berkas']); ?>">
                                            <i class="bi bi-paperclip text-gold me-1"></i><?= htmlspecialchars($journal['berkas']); ?>
                                        </span>
                                        <a href="uploads/<?= htmlspecialchars($journal['berkas']); ?>" target="_blank" class="btn btn-gold btn-sm py-0.5 px-2 text-navy-dark" style="font-size: 0.75rem;">
                                            <i class="bi bi-download me-1"></i>Unduh
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Teacher Validation/Feedback -->
                            <?php if ($journal['status'] !== 'pending'): ?>
                                <hr class="my-3 border-opacity-10">
                                <div class="bg-light p-3 rounded">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small fw-bold text-navy-medium"><i class="bi bi-person-fill-check text-gold me-1"></i> Catatan Guru:</span>
                                        <span class="small text-muted" style="font-size: 0.75rem;">
                                            Oleh: <strong><?= htmlspecialchars($journal['nama_guru']); ?></strong>
                                        </span>
                                    </div>
                                    <p class="text-muted small italic mb-0">
                                        <?= !empty($journal['catatan_guru']) ? '"' . htmlspecialchars($journal['catatan_guru']) . '"' : '<span class="text-muted-50">Tidak ada catatan tambahan.</span>'; ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
