<?php
// File: config/database.php
// Konfigurasi koneksi database

session_start();

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'tabungin_db');

// Buat koneksi
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// Fungsi Helper untuk Security
function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

// Fungsi untuk redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Cek apakah user sudah login
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Wajib login untuk mengakses halaman
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

// Format Rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Hitung persentase progress
function hitungProgress($terkumpul, $target) {
    if ($target == 0) return 0;
    $progress = ($terkumpul / $target) * 100;
    return min(round($progress, 2), 100);
}

// Hitung rekomendasi setoran per bulan
function hitungRekomendasi($target, $terkumpul, $deadline) {
    $sisa = $target - $terkumpul;
    if ($sisa <= 0) return 0;
    
    $today = new DateTime();
    $end = new DateTime($deadline);
    $interval = $today->diff($end);
    
    $bulan = $interval->m + ($interval->y * 12);
    
    if ($bulan <= 0) return $sisa;
    
    return ceil($sisa / $bulan);
}

// Hitung sisa hari
function sisaHari($deadline) {
    $today = new DateTime();
    $end = new DateTime($deadline);
    $interval = $today->diff($end);
    return $interval->days;
}

// Format tanggal Indonesia
function formatTanggalIndo($tanggal) {
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    
    $split = explode('-', date('Y-m-d', strtotime($tanggal)));
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}
?>