<?php
// Konfigurasi Database XAMPP standar
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_jurnal_belajar');

try {
    // Membuat koneksi database menggunakan PDO
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    
    // Set error mode ke exception untuk penanganan error yang lebih baik
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set default fetch mode ke associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Auto-migration: Tambahkan kolom berkas jika belum ada
    try {
        $checkCol = $pdo->query("SHOW COLUMNS FROM `journals` LIKE 'berkas'");
        if (!$checkCol->fetch()) {
            $pdo->exec("ALTER TABLE `journals` ADD COLUMN `berkas` VARCHAR(255) DEFAULT NULL AFTER `kendala`");
        }
    } catch (PDOException $e) {
        // Abaikan jika tabel journals belum diimpor oleh user
    }
} catch (PDOException $e) {
    // Tampilkan pesan error yang ramah jika gagal terhubung
    die("Koneksi database gagal: " . $e->getMessage());
}

// Memulai session secara global jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
