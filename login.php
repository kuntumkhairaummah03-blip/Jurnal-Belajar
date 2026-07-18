<?php
$page_title = "Masuk";
require_once 'config.php';

// Jika sudah login, langsung alihkan ke dashboard masing-masing
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'siswa') {
        header("Location: siswa_dashboard.php");
    } else {
        header("Location: guru_dashboard.php");
    }
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error_message = 'Username (NIS/NIP) dan password wajib diisi!';
    } else {
        try {
            // Cari user berdasarkan username (NIS/NIP)
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Login berhasil, set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['kelas'] = $user['kelas'];
                $_SESSION['mapel'] = $user['mapel'];

                // Alihkan berdasarkan role
                if ($user['role'] === 'siswa') {
                    header("Location: siswa_dashboard.php");
                } else {
                    header("Location: guru_dashboard.php");
                }
                exit;
            } else {
                $error_message = 'Username (NIS/NIP) atau Password salah!';
            }
        } catch (PDOException $e) {
            $error_message = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="container d-flex align-items-center justify-content-center min-vh-100 py-5">
    <div class="row w-100 justify-content-center">
        <div class="col-lg-5 col-md-8 col-sm-10">
            <!-- Glassmorphism Login Card -->
            <div class="glass-card p-5 border border-gold border-opacity-25 animate-fade-in">
                <!-- Brand logo/Header -->
                <div class="text-center mb-4">
                    <a href="index.php" class="text-decoration-none">
                        <img src="assets/logo.png" alt="Logo SMA N 1 Lembah Gumanti" class="img-fluid mb-3 animate-fade-in" style="max-height: 100px; filter: drop-shadow(0 4px 10px rgba(0,0,0,0.4));">
                    </a>
                    <h3 class="fw-bold text-white mt-2">Masuk ke Sistem</h3>
                    <p class="text-white-50 small">Masukkan NIS (Siswa) atau NIP (Guru) Anda</p>
                </div>

                <!-- Error Message Alert -->
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger border-0 text-white bg-danger bg-opacity-20 d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                        <div><?= htmlspecialchars($error_message); ?></div>
                    </div>
                <?php endif; ?>

                <!-- Form -->
                <form action="login.php" method="POST">
                    <div class="mb-4">
                        <label for="username" class="form-label text-white-50 small fw-bold">NIS / NIP</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white bg-opacity-10 border-0 text-gold"><i class="bi bi-person-fill"></i></span>
                            <input type="text" class="form-control-dark form-control" id="username" name="username" placeholder="Masukkan NIS atau NIP" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                        </div>
                        <div class="form-text text-white-50" style="font-size: 0.75rem;"></div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label text-white-50 small fw-bold">Kata Sandi</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white bg-opacity-10 border-0 text-gold"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" class="form-control-dark form-control" id="password" name="password" placeholder="Masukkan password Anda" required>
                        </div>
                        <div class="form-text text-white-50" style="font-size: 0.75rem;"><span class="text-gold"></span></div>
                    </div>

                    <button type="submit" class="btn btn-gold w-100 py-3 mt-2 rounded-3 text-navy-dark">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Masuk Sekarang
                    </button>
                </form>

                <hr class="border-white border-opacity-10 my-4">

                <!-- Navigation buttons -->
                <div class="text-center">
                    <a href="index.php" class="btn btn-outline-gold btn-sm px-4 py-2 rounded-3">
                        <i class="bi bi-house-door-fill me-1 text-gold"></i> Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
