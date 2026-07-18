# Panduan Walkthrough: Aplikasi Jurnal Harian Belajar Siswa

Proyek web **Jurnal Harian Belajar Siswa** dengan tema **Navy Blue, White, dan Gold** telah selesai dibuat di folder workspace: `C:\Users\LENOVO\.gemini\antigravity\scratch\jurnal-belajar`.

Berikut adalah rangkuman dari apa yang telah diselesaikan serta petunjuk lengkap langkah demi langkah untuk menjalankan proyek ini di laptop/komputer Anda menggunakan XAMPP.

---

## Daftar File yang Dibuat

1. **`database.sql`** (di root): Skrip SQL untuk menginisialisasi database `db_jurnal_belajar`, tabel `users` (guru & siswa), tabel `journals`, dan data dummy.
2. **`config.php`** (di root): File konfigurasi koneksi database PHP menggunakan PDO serta inisialisasi session.
3. **`index.php`** (di root): Landing Page utama interaktif yang menampilkan profil sistem, statistik dinamis dari database, alur kerja jurnal, dan tautan masuk.
4. **`login.php`** (di root): Form masuk terpadu dengan card glassmorphism. Memiliki tombol kembali ke landing page dan login handler otomatis.
5. **`logout.php`** (di root): Skrip pembersih session dan mengalihkan pengguna kembali ke landing page.
6. **`siswa_dashboard.php`** (di root): Dashboard siswa untuk melihat statistik jurnal, profil diri, form tambah jurnal baru, dan riwayat status validasi jurnal.
7. **`guru_dashboard.php`** (di root): Dashboard guru dengan tiga tab (Menunggu Validasi, Riwayat Validasi, Daftar Siswa) dan modal validasi interaktif.
8. **`assets/css/style.css`**: Lembar gaya kustom untuk palet warna Navy-White-Gold, efek hover, shadows, border glowing, scrollbar kustom, dan animasi fade-in.
9. **`includes/header.php`**: Header HTML modular dengan navbar responsif.
10. **`includes/footer.php`**: Footer HTML modular dengan pemanggilan Bootstrap 5 JS.

---

## Panduan Instalasi & Cara Menjalankan (XAMPP)

Untuk membuka website ini di browser Anda, ikuti langkah-langkah mudah di bawah ini:

### Langkah 1: Pindahkan Folder Proyek
1. Buka File Explorer Anda.
2. Salin (Copy) folder `jurnal-belajar` yang terletak di:
   `C:\Users\LENOVO\.gemini\antigravity\scratch\jurnal-belajar`
3. Tempel (Paste) folder tersebut ke dalam direktori **htdocs** XAMPP Anda. Biasanya terletak di:
   `C:\xampp\htdocs\`
4. Pastikan jalurnya menjadi `C:\xampp\htdocs\jurnal-belajar`.

### Langkah 2: Aktifkan XAMPP
1. Buka aplikasi **XAMPP Control Panel**.
2. Klik tombol **Start** pada modul **Apache** dan **MySQL** hingga indikatornya berwarna hijau.

### Langkah 3: Impor Database di phpMyAdmin
1. Buka browser Anda (Google Chrome/Edge/Firefox).
2. Masuk ke halaman phpMyAdmin dengan mengetikkan alamat: [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
3. Buat database baru:
   - Klik menu **New** di panel kiri.
   - Berikan nama database: `db_jurnal_belajar`.
   - Klik **Create**.
4. Impor data SQL:
   - Klik database `db_jurnal_belajar` yang baru dibuat.
   - Klik tab **Import** di bagian atas.
   - Klik tombol **Choose File** (Pilih File) dan arahkan ke file `database.sql` di dalam folder proyek Anda (`C:\xampp\htdocs\jurnal-belajar\database.sql`).
   - Gulir ke bawah dan klik tombol **Import** (atau **Go**).
   - Tunggu hingga proses selesai dan muncul notifikasi sukses berwarna hijau.

### Langkah 4: Buka Website di Browser
1. Ketik URL berikut di browser Anda:
   [http://localhost/jurnal-belajar](http://localhost/jurnal-belajar)
2. Anda akan disambut oleh Landing Page interaktif bernuansa Navy Blue, White, dan Gold!

---

## Data Akun untuk Pengujian (Testing)

Semua akun di bawah ini menggunakan password default: **`password123`**

### 1. Akun Guru (NIP)
- **Guru 1 (Mengajar: Pemrograman Web)**: 
  - NIP/Username: `197508122003121002`
  - Nama: Drs. Fahmi Zaitul Rahman, S.Pd.
- **Guru 2 (Mengajar: Administrasi Infrastruktur Jaringan)**:
  - NIP/Username: `198204152009042003`
  - Nama: Drs. Kuntum Khaira Ummah, S.Pd.

### 2. Akun Siswa (NIS)
- **Siswa 1**:
  - NIS/Username: `00001`
  - Nama: Fahmi (Kelas XII RPL 1)
- **Siswa 2**:
  - NIS/Username: `00002`
  - Nama: Khaira aja (Kelas XII RPL 1)
- **Siswa 3**:
  - NIS/Username: `00003`
  - Nama: Kuntum Cantik (Kelas XII TKJ 2)

---

## Skenario Pengujian Alur Aplikasi

1. **Uji Coba Halaman Utama**: Buka halaman utama, klik "Mulai Mengisi Jurnal" atau "Masuk Sekarang".
2. **Uji Coba Siswa**:
   - Login menggunakan NIS `00001` dan password `password123`.
   - Lihat statistik jurnal Anda di bagian atas dashboard.
   - Isi form "Input Jurnal Harian" (misal: Mapel "Pemrograman Web", Materi "Belajar database CRUD", Kendala "Sedikit kesulitan di awal").
   - Klik "Kirim Jurnal Belajar". Halaman akan dimuat ulang dan jurnal baru akan muncul di daftar riwayat bagian kanan dengan status **Menunggu Validasi** (berbadge kuning).
   - Klik tombol **Keluar** (Logout).
3. **Uji Coba Guru**:
   - Login menggunakan NIP `197508122003121002` dan password `password123`.
   - Di dashboard guru, lihat tab **Menunggu Validasi**. Anda akan melihat jurnal yang baru saja dikirim oleh Ahmad Dhani.
   - Klik tombol **Validasi**. Sebuah modal pop-up interaktif akan muncul menampilkan detail jurnal siswa tersebut.
   - Pilih Status: **Disetujui** (Approved), lalu isi kolom Feedback: "Materi ini memang butuh ketelitian, pelajari link referensi yang saya kirim kemarin ya."
   - Klik **Simpan Validasi**.
   - Periksa tab **Riwayat Validasi**. Jurnal tadi kini terdaftar di sana dengan status sukses.
   - Klik tab **Daftar Siswa** untuk melihat rekapan keaktifan siswa.
   - Logout.
4. **Verifikasi Hasil Akhir (Siswa)**:
   - Login kembali sebagai siswa Ahmad Dhani (`12345`).
   - Cek riwayat jurnal Anda. Status jurnal yang sebelumnya kuning ("Menunggu Validasi") kini telah berubah menjadi hijau (**Disetujui**) lengkap dengan nama guru yang memvalidasi serta catatan feedback dari gurunya!
