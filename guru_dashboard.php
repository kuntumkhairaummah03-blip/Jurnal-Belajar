<?php
$page_title = "Dashboard Guru";
require_once 'config.php';

// Proteksi halaman - wajib login & role guru
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: login.php");
    exit;
}

$guru_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Handle flash messages (Post-Redirect-Get)
if (isset($_SESSION['flash_msg'])) {
    $success_message = $_SESSION['flash_msg'];
    unset($_SESSION['flash_msg']);
}
if (isset($_SESSION['flash_err'])) {
    $error_message = $_SESSION['flash_err'];
    unset($_SESSION['flash_err']);
}

// Proses Aksi Validasi Jurnal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_validation'])) {
    $journal_id = intval($_POST['journal_id']);
    $status = trim($_POST['status']);
    $catatan_guru = trim($_POST['catatan_guru']);

    if (!in_array($status, ['approved', 'rejected'])) {
        $_SESSION['flash_err'] = 'Status validasi tidak valid!';
    } else {
        try {
            // Update status jurnal
            $stmt = $pdo->prepare("
                UPDATE journals 
                SET status = ?, catatan_guru = ?, validated_by = ?, validated_at = CURRENT_TIMESTAMP 
                WHERE id = ?
            ");
            $stmt->execute([$status, $catatan_guru, $guru_id, $journal_id]);

            $_SESSION['flash_msg'] = 'Jurnal berhasil divalidasi dengan status: ' . ($status === 'approved' ? 'Disetujui' : 'Ditolak/Revisi') . '.';
        } catch (PDOException $e) {
            $_SESSION['flash_err'] = 'Gagal memproses validasi: ' . $e->getMessage();
        }
    }
    header("Location: guru_dashboard.php");
    exit;
}

// Ambil mata pelajaran guru
$mapel = isset($_SESSION['mapel']) ? $_SESSION['mapel'] : '';
if (empty($mapel)) {
    try {
        $stmt_mapel = $pdo->prepare("SELECT mapel FROM users WHERE id = ?");
        $stmt_mapel->execute([$guru_id]);
        $mapel = $stmt_mapel->fetchColumn();
        $_SESSION['mapel'] = $mapel;
    } catch (PDOException $e) {
        $mapel = 'Pemrograman Web'; // Fallback
    }
}

// Load data statistik sekolah (khusus mapel guru)
$stat_siswa = 0;
$stat_total_jurnal = 0;
$stat_pending_jurnal = 0;
$stat_approved_jurnal = 0;

try {
    // Total Siswa
    $stat_siswa = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'siswa'")->fetchColumn();

    // Total Jurnal (filter mapel)
    $stmt_tot = $pdo->prepare("SELECT COUNT(*) FROM journals WHERE mata_pelajaran = ?");
    $stmt_tot->execute([$mapel]);
    $stat_total_jurnal = $stmt_tot->fetchColumn();

    // Jurnal Pending (filter mapel)
    $stmt_pend = $pdo->prepare("SELECT COUNT(*) FROM journals WHERE status = 'pending' AND mata_pelajaran = ?");
    $stmt_pend->execute([$mapel]);
    $stat_pending_jurnal = $stmt_pend->fetchColumn();

    // Jurnal Disetujui (filter mapel)
    $stmt_appr = $pdo->prepare("SELECT COUNT(*) FROM journals WHERE status = 'approved' AND mata_pelajaran = ?");
    $stmt_appr->execute([$mapel]);
    $stat_approved_jurnal = $stmt_appr->fetchColumn();

    // Ambil daftar jurnal yang PENDING (Menunggu Validasi)
    $stmt_pending = $pdo->prepare("
        SELECT j.*, u.nama AS nama_siswa, u.username AS nis, u.kelas 
        FROM journals j 
        JOIN users u ON j.siswa_id = u.id 
        WHERE j.status = 'pending' AND j.mata_pelajaran = ? 
        ORDER BY j.tanggal ASC, j.id ASC
    ");
    $stmt_pending->execute([$mapel]);
    $pending_journals = $stmt_pending->fetchAll();

    // Ambil daftar jurnal yang SUDAH DIVALIDASI (approved / rejected)
    $stmt_validated = $pdo->prepare("
        SELECT j.*, u.nama AS nama_siswa, u.username AS nis, u.kelas, g.nama AS nama_guru 
        FROM journals j 
        JOIN users u ON j.siswa_id = u.id 
        LEFT JOIN users g ON j.validated_by = g.id 
        WHERE j.status IN ('approved', 'rejected') AND j.mata_pelajaran = ? 
        ORDER BY j.validated_at DESC, j.id DESC
    ");
    $stmt_validated->execute([$mapel]);
    $validated_journals = $stmt_validated->fetchAll();

    // Ambil daftar data siswa untuk Tab Daftar Siswa
    $stmt_siswa_list = $pdo->prepare("
        SELECT u.id, u.nama, u.username AS nis, u.kelas, 
               (SELECT COUNT(*) FROM journals WHERE siswa_id = u.id AND mata_pelajaran = ?) AS total_jurnal,
               (SELECT COUNT(*) FROM journals WHERE siswa_id = u.id AND status = 'approved' AND mata_pelajaran = ?) AS jurnal_approved
        FROM users u 
        WHERE u.role = 'siswa' 
        ORDER BY u.kelas ASC, u.nama ASC
    ");
    $stmt_siswa_list->execute([$mapel, $mapel]);
    $siswa_list = $stmt_siswa_list->fetchAll();

} catch (PDOException $e) {
    $error_message = 'Terjadi kesalahan pengambilan data database: ' . $e->getMessage();
}

require_once 'includes/header.php';
?>

<div class="container py-5">
    <!-- Top Welcome Banner -->
    <div class="row mb-5 animate-fade-in">
        <div class="col-12">
            <div class="card-modern p-4 bg-navy-gradient text-white position-relative overflow-hidden" style="border-radius: 20px;">
                <i class="bi bi-people-fill text-gold display-1 position-absolute top-50 end-0 translate-middle-y opacity-10 me-4"></i>
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <span class="badge bg-gold text-navy-dark px-3 py-1 rounded-pill fw-bold mb-2">PROFIL GURU / PENDIDIK</span>
                        <h2 class="fw-bold mb-1 text-white"><?= htmlspecialchars($_SESSION['nama']); ?></h2>
                        <div class="d-flex flex-wrap gap-3 mt-2 text-white-50">
                            <span><i class="bi bi-card-text text-gold me-1"></i> NIP: <strong><?= htmlspecialchars($_SESSION['username']); ?></strong></span>
                            <span><i class="bi bi-book-half text-gold me-1"></i> Bidang Studi: <strong class="text-white"><?= htmlspecialchars($mapel); ?></strong></span>
                            <span><i class="bi bi-shield-check text-gold me-1"></i> Hak Akses: <strong>Validator</strong></span>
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
                <i class="bi bi-people text-primary h3 mb-2 d-block"></i>
                <span class="text-muted small fw-bold">Total Siswa Bimbingan</span>
                <h3 class="fw-extrabold text-navy-dark mt-1"><?= $stat_siswa; ?></h3>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-modern p-3 text-center border-bottom border-secondary border-4">
                <i class="bi bi-files text-secondary h3 mb-2 d-block"></i>
                <span class="text-muted small fw-bold">Total Jurnal Masuk</span>
                <h3 class="fw-extrabold text-navy-dark mt-1"><?= $stat_total_jurnal; ?></h3>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 text-warning-glow">
            <div class="card-modern p-3 text-center border-bottom border-warning border-4 bg-warning bg-opacity-5">
                <i class="bi bi-hourglass-split text-warning h3 mb-2 d-block"></i>
                <span class="text-muted small fw-bold">Menunggu Validasi</span>
                <h3 class="fw-extrabold text-warning mt-1"><?= $stat_pending_jurnal; ?></h3>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card-modern p-3 text-center border-bottom border-success border-4">
                <i class="bi bi-check-circle-fill text-success h3 mb-2 d-block"></i>
                <span class="text-muted small fw-bold">Jurnal Disetujui</span>
                <h3 class="fw-extrabold text-success mt-1"><?= $stat_approved_jurnal; ?></h3>
            </div>
        </div>
    </div>

    <!-- Tab Menu (Navy & White style) -->
    <div class="card-modern p-4 mb-4 animate-fade-in" style="animation-delay: 0.2s;">
        <ul class="nav nav-pills mb-3 d-flex gap-2" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active btn-outline-gold text-navy-dark px-4 py-2 fw-bold" id="pills-pending-tab" data-bs-toggle="pill" data-bs-target="#pills-pending" type="button" role="tab" aria-controls="pills-pending" aria-selected="true">
                    <i class="bi bi-clock-history me-2 text-gold"></i>Menunggu Validasi 
                    <span class="badge bg-gold text-navy-dark ms-1"><?= count($pending_journals); ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link btn-outline-gold text-navy-dark px-4 py-2 fw-bold" id="pills-validated-tab" data-bs-toggle="pill" data-bs-target="#pills-validated" type="button" role="tab" aria-controls="pills-validated" aria-selected="false">
                    <i class="bi bi-journal-check me-2 text-gold"></i>Riwayat Validasi
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link btn-outline-gold text-navy-dark px-4 py-2 fw-bold" id="pills-siswa-tab" data-bs-toggle="pill" data-bs-target="#pills-siswa" type="button" role="tab" aria-controls="pills-siswa" aria-selected="false">
                    <i class="bi bi-people me-2 text-gold"></i>Daftar Siswa
                </button>
            </li>
        </ul>
        
        <div class="tab-content" id="pills-tabContent">
            
            <!-- TAB 1: Jurnal Pending -->
            <div class="tab-pane fade show active" id="pills-pending" role="tabpanel" aria-labelledby="pills-pending-tab">
                <?php if (empty($pending_journals)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-clipboard-check text-muted display-4 mb-3 d-block"></i>
                        <h5 class="fw-bold text-navy-medium">Bersih! Tidak Ada Jurnal Pending</h5>
                        <p class="text-muted small mb-0">Semua jurnal belajar siswa yang dikirimkan telah selesai divalidasi.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom w-100">
                            <thead>
                                <tr>
                                    <th>Siswa</th>
                                    <th>Tanggal</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Materi Belajar</th>
                                    <th>Kendala Siswa</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_journals as $journal): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-navy-dark"><?= htmlspecialchars($journal['nama_siswa']); ?></div>
                                            <div class="text-muted small" style="font-size: 0.75rem;">NIS: <?= htmlspecialchars($journal['nis']); ?> | Kelas: <?= htmlspecialchars($journal['kelas']); ?></div>
                                        </td>
                                        <td><span class="fw-semibold text-navy-medium"><?= date('d-m-Y', strtotime($journal['tanggal'])); ?></span></td>
                                        <td><span class="badge bg-navy-dark text-white px-2.5 py-1.5 rounded"><?= htmlspecialchars($journal['mata_pelajaran']); ?></span></td>
                                        <td>
                                            <p class="small text-muted mb-0 text-justify" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= htmlspecialchars($journal['materi']); ?>">
                                                <?= htmlspecialchars($journal['materi']); ?>
                                            </p>
                                        </td>
                                        <td>
                                            <?php if (!empty($journal['kendala'])): ?>
                                                <span class="text-danger small fw-bold d-inline-block text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($journal['kendala']); ?>">
                                                    <i class="bi bi-exclamation-circle-fill me-1"></i><?= htmlspecialchars($journal['kendala']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted small italic">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-gold btn-sm px-3 rounded-pill" 
                                                    data-bs-toggle="modal" data-bs-target="#validateModal"
                                                    data-id="<?= $journal['id']; ?>"
                                                    data-nama="<?= htmlspecialchars($journal['nama_siswa']); ?> (Kelas <?= htmlspecialchars($journal['kelas']); ?>)"
                                                    data-mapel="<?= htmlspecialchars($journal['mata_pelajaran']); ?>"
                                                    data-materi="<?= htmlspecialchars($journal['materi']); ?>"
                                                    data-kendala="<?= htmlspecialchars($journal['kendala']); ?>"
                                                    data-berkas="<?= htmlspecialchars($journal['berkas'] ?? ''); ?>">
                                                <i class="bi bi-shield-check me-1"></i> Validasi
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- TAB 2: Riwayat Validasi -->
            <div class="tab-pane fade" id="pills-validated" role="tabpanel" aria-labelledby="pills-validated-tab">
                <?php if (empty($validated_journals)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-journal-x text-muted display-4 mb-3 d-block"></i>
                        <h5 class="fw-bold text-navy-medium">Belum Ada Riwayat</h5>
                        <p class="text-muted small mb-0">Belum ada jurnal siswa yang pernah divalidasi sebelumnya.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom w-100">
                            <thead>
                                <tr>
                                    <th>Siswa</th>
                                    <th>Tanggal Belajar</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Status</th>
                                    <th>Catatan Guru</th>
                                    <th>Validator</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($validated_journals as $journal): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-navy-dark"><?= htmlspecialchars($journal['nama_siswa']); ?></div>
                                            <div class="text-muted small" style="font-size: 0.75rem;">Kelas: <?= htmlspecialchars($journal['kelas']); ?></div>
                                        </td>
                                        <td><span class="small text-muted"><?= date('d-m-Y', strtotime($journal['tanggal'])); ?></span></td>
                                        <td>
                                            <span class="badge bg-secondary text-white px-2.5 py-1.5 rounded"><?= htmlspecialchars($journal['mata_pelajaran']); ?></span>
                                            <?php if (!empty($journal['berkas'])): ?>
                                                <div class="mt-1">
                                                    <a href="uploads/<?= htmlspecialchars($journal['berkas']); ?>" target="_blank" class="small text-decoration-none text-primary" style="font-size: 0.75rem;">
                                                        <i class="bi bi-paperclip text-gold me-0.5"></i>Lihat Berkas
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($journal['status'] === 'approved'): ?>
                                                <span class="badge-approved"><i class="bi bi-check-circle-fill me-1"></i> Setuju</span>
                                            <?php else: ?>
                                                <span class="badge-rejected"><i class="bi bi-x-circle-fill me-1"></i> Tolak</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="small text-muted italic" style="max-width: 250px; display: inline-block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($journal['catatan_guru']); ?>">
                                                <?= !empty($journal['catatan_guru']) ? '"' . htmlspecialchars($journal['catatan_guru']) . '"' : '<span class="text-white-50">-</span>'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="small fw-bold text-navy-medium"><?= htmlspecialchars($journal['nama_guru']); ?></div>
                                            <div class="text-muted" style="font-size: 0.7rem;"><?= date('d/m/y H:i', strtotime($journal['validated_at'])); ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- TAB 3: Daftar Siswa -->
            <div class="tab-pane fade" id="pills-siswa" role="tabpanel" aria-labelledby="pills-siswa-tab">
                <div class="table-responsive">
                    <table class="table table-custom w-100">
                        <thead>
                            <tr>
                                <th>NIS</th>
                                <th>Nama Siswa</th>
                                <th>Kelas</th>
                                <th class="text-center">Total Jurnal</th>
                                <th class="text-center">Disetujui</th>
                                <th class="text-center">Keaktifan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($siswa_list as $siswa): ?>
                                <tr>
                                    <td><span class="fw-mono text-navy-medium font-monospace"><?= htmlspecialchars($siswa['nis']); ?></span></td>
                                    <td><span class="fw-bold text-navy-dark"><?= htmlspecialchars($siswa['nama']); ?></span></td>
                                    <td><span class="badge bg-navy-dark text-white px-2 py-1"><?= htmlspecialchars($siswa['kelas']); ?></span></td>
                                    <td class="text-center fw-bold text-navy-medium"><?= $siswa['total_jurnal']; ?></td>
                                    <td class="text-center fw-bold text-success"><?= $siswa['jurnal_approved']; ?></td>
                                    <td class="text-center">
                                        <?php 
                                        $percent = $siswa['total_jurnal'] > 0 ? round(($siswa['jurnal_approved'] / $siswa['total_jurnal']) * 100) : 0;
                                        if ($percent >= 80 && $siswa['total_jurnal'] > 0) {
                                            echo '<span class="badge bg-success text-white px-2.5 py-1"><i class="bi bi-star-fill text-gold me-1"></i> Sangat Baik</span>';
                                        } elseif ($percent > 0) {
                                            echo '<span class="badge bg-warning text-dark px-2.5 py-1">Aktif</span>';
                                        } else {
                                            echo '<span class="badge bg-danger text-white px-2.5 py-1">Kurang</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
        </div>
    </div>
</div>

<!-- Modal Validasi Jurnal (Single Reusable Modal) -->
<div class="modal fade" id="validateModal" tabindex="-1" aria-labelledby="validateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 overflow-hidden" style="border-radius: 16px;">
            <!-- Modal Header -->
            <div class="modal-header bg-navy-dark text-white border-0 py-3">
                <h5 class="modal-title fw-bold" id="validateModalLabel">
                    <i class="bi bi-shield-check text-gold me-2"></i> Validasi Jurnal Belajar Siswa
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="guru_dashboard.php" method="POST">
                <input type="hidden" name="action_validation" value="1">
                <input type="hidden" id="modal-journal-id" name="journal_id" value="">
                
                <!-- Modal Body -->
                <div class="modal-body p-4 bg-light">
                    <!-- Info Detail Jurnal -->
                    <div class="card border-0 shadow-sm p-3 mb-4" style="border-radius: 10px;">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="small text-muted fw-bold text-uppercase d-block mb-1">Nama Siswa</label>
                                <span class="fw-bold text-navy-dark" id="modal-nama-siswa">-</span>
                            </div>
                            <div class="col-md-6">
                                <label class="small text-muted fw-bold text-uppercase d-block mb-1">Mata Pelajaran</label>
                                <span class="badge bg-navy-dark text-white" id="modal-mapel">-</span>
                            </div>
                            <div class="col-12">
                                <label class="small text-muted fw-bold text-uppercase d-block mb-1">Materi Yang Dipelajari</label>
                                <div class="bg-light p-3 rounded text-navy-dark small text-justify" id="modal-materi" style="white-space: pre-wrap; max-height: 200px; overflow-y: auto;">
                                    -
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="small text-danger fw-bold text-uppercase d-block mb-1">Kendala / Kesulitan Belajar</label>
                                <div class="p-3 bg-danger bg-opacity-10 text-danger rounded small" id="modal-kendala" style="white-space: pre-wrap;">
                                    -
                                </div>
                            </div>
                            <div class="col-12" id="modal-berkas-container" style="display: none;">
                                <label class="small text-muted fw-bold text-uppercase d-block mb-1">Lampiran Berkas / Tugas</label>
                                <div class="p-3 bg-white border rounded small d-flex align-items-center justify-content-between">
                                    <span class="text-navy-medium text-truncate me-2" style="max-width: 80%;">
                                        <i class="bi bi-paperclip text-gold me-1"></i>
                                        <span id="modal-berkas-text">-</span>
                                    </span>
                                    <a href="#" id="modal-berkas-link" target="_blank" class="btn btn-gold btn-sm py-0.5 px-3 text-navy-dark fw-bold" style="font-size: 0.75rem;">
                                        <i class="bi bi-download me-1"></i>Unduh
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Input Validasi -->
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="status" class="form-label fw-bold text-navy-medium small">Status Kelayakan Jurnal</label>
                            <select class="form-select form-control-modern" id="status" name="status" required>
                                <option value="approved" class="text-success">Disetujui / Layak</option>
                                <option value="rejected" class="text-danger">Ditolak / Butuh Revisi</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="catatan_guru" class="form-label fw-bold text-navy-medium small">Feedback / Umpan Balik Guru</label>
                            <textarea class="form-control form-control-modern" id="catatan_guru" name="catatan_guru" rows="3" placeholder="Masukkan saran perbaikan, apresiasi, atau masukan untuk siswa..."></textarea>
                        </div>
                    </div>
                </div>
                
                <!-- Modal Footer -->
                <div class="modal-footer bg-light border-0 pt-0 px-4 pb-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 py-2" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-gold px-4 py-2 text-navy-dark fw-bold">
                        <i class="bi bi-save-fill me-1"></i> Simpan Validasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Script to populate validation modal data dynamically -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const validateModal = document.getElementById('validateModal');
    if (validateModal) {
        validateModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const nama = button.getAttribute('data-nama');
            const mapel = button.getAttribute('data-mapel');
            const materi = button.getAttribute('data-materi');
            const kendala = button.getAttribute('data-kendala');
            const berkas = button.getAttribute('data-berkas');
            
            document.getElementById('modal-journal-id').value = id;
            document.getElementById('modal-nama-siswa').textContent = nama;
            document.getElementById('modal-mapel').textContent = mapel;
            document.getElementById('modal-materi').textContent = materi;
            
            const kendalaDiv = document.getElementById('modal-kendala');
            if (kendala && kendala.trim() !== '') {
                kendalaDiv.textContent = kendala;
                kendalaDiv.parentElement.style.display = 'block';
            } else {
                kendalaDiv.textContent = '-';
                kendalaDiv.parentElement.style.display = 'none'; // Sembunyikan container kendala jika kosong
            }

            const berkasContainer = document.getElementById('modal-berkas-container');
            const berkasLink = document.getElementById('modal-berkas-link');
            const berkasText = document.getElementById('modal-berkas-text');
            
            if (berkas && berkas.trim() !== '') {
                berkasLink.href = 'uploads/' + berkas;
                berkasText.textContent = berkas;
                berkasContainer.style.display = 'block';
            } else {
                berkasLink.href = '#';
                berkasText.textContent = '-';
                berkasContainer.style.display = 'none';
            }
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
