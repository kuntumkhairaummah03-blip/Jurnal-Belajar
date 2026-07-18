<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title . ' - Jurnal Belajar Siswa' : 'Jurnal Belajar Siswa'; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php if (isset($_SESSION['user_id'])): ?>
<!-- Navbar untuk pengguna yang login -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
    <div class="container">
        <a class="navbar-brand navbar-brand-custom text-white d-flex align-items-center" href="index.php">
            <img src="assets/logo.png" alt="Logo SMA N 1 Lembah Gumanti" class="me-2" style="height: 35px; width: auto; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));">
            <span> SMA NEGERI 1 <span class="text-gold">LEMBAH GUMANTI</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item">
                    <span class="nav-link text-white me-3">
                        <i class="bi bi-person-circle text-gold me-1"></i>
                        Halo, <strong><?= htmlspecialchars($_SESSION['nama']); ?></strong> 
                        <span class="badge bg-gold ms-1 text-navy-dark"><?= ucfirst($_SESSION['role']); ?></span>
                    </span>
                </li>
                <?php if ($_SESSION['role'] === 'siswa'): ?>
                    <li class="nav-item">
                        <a class="nav-link text-white <?= (basename($_SERVER['PHP_SELF']) == 'siswa_dashboard.php') ? 'active border-bottom border-gold' : ''; ?>" href="siswa_dashboard.php">Dashboard</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link text-white <?= (basename($_SERVER['PHP_SELF']) == 'guru_dashboard.php') ? 'active border-bottom border-gold' : ''; ?>" href="guru_dashboard.php">Dashboard</a>
                    </li>
                <?php endif; ?>
                <li class="nav-item ms-lg-3 mt-2 mt-lg-0">
                    <a class="btn btn-outline-gold btn-sm d-flex align-items-center" href="logout.php">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>
