<?php
// config.php - Konfigurasi Database
session_start();

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Kosongkan jika tidak ada password
define('DB_NAME', 'blesstore');

// Koneksi ke Database
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8");

// Base URL
define('BASE_URL', 'http://localhost/blesstore/');

// Payment configuration - isi dengan data Anda
// Nomor BRIVA (BIAR dipakai otomatis jika diisi)
define('BRIVA_ACCOUNT', '4842 0102 9269 532'); // contoh: '123456789012345'
// Path ke gambar QRIS (upload file ke folder uploads/ lalu isi path relatif ke project root)
define('QRIS_IMAGE', 'uploads/qris.png');
// Merchant / nomor tujuan e-wallet
define('DANA_MERCHANT', '6285250716393'); // contoh: '6285250716393'
define('SHOPEEPAY_MERCHANT', '6285250716393'); // contoh: '6285250716393'

// Fungsi untuk membersihkan input
function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

// Fungsi untuk format rupiah
function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Fungsi untuk cek login
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Fungsi untuk cek admin
function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

// Fungsi untuk cek user (customer, bukan admin)
function is_user() {
    return is_logged_in() && isset($_SESSION['role']) && $_SESSION['role'] == 'customer';
}

// Fungsi untuk memastikan user pages hanya accessible oleh customer role
function require_customer_login() {
    if(!is_logged_in()) {
        redirect('login_user.php');
    }
    if(is_admin()) {
        // Admin tidak boleh akses user pages - redirect ke admin
        redirect('admin/');
    }
}

// Fungsi CSRF
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Fungsi untuk redirect
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Fungsi untuk upload gambar produk
function upload_image($file) {
    // Simpan di folder uploads pada root project (pastikan path konsisten untuk tampilan publik)
    $uploads_dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;
    if (!file_exists($uploads_dir)) {
        mkdir($uploads_dir, 0755, true);
    }
    $basename = basename($file["name"]);
    $target_file = $uploads_dir . $basename;
    $imageFileType = strtolower(pathinfo($basename, PATHINFO_EXTENSION));

    // Validasi gambar
    $check = getimagesize($file["tmp_name"]);
    if ($check === false) return false;
    if ($file["size"] > 5000000) return false;  // Max 5MB
    if (!in_array($imageFileType, ['jpg', 'png', 'jpeg', 'gif'])) return false;

    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        // Kembalikan path relatif dari root project untuk disimpan di DB (untuk penggunaan di frontend)
        return 'uploads/' . $basename;
    }
    return false;
}

// =====================
// Payment helper functions
// =====================

function ensure_order_payment_columns() {
    global $conn;
    $check = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'payment_method'");
    if(mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "ALTER TABLE orders ADD COLUMN payment_method VARCHAR(50) DEFAULT NULL, ADD COLUMN payment_status VARCHAR(20) DEFAULT 'pending', ADD COLUMN payment_reference VARCHAR(255) DEFAULT NULL");
    }
}

// Ensure shipping columns exist
function ensure_shipping_columns() {
    global $conn;
    $check = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'shipping_method'");
    if(mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "ALTER TABLE orders ADD COLUMN shipping_method VARCHAR(50) DEFAULT 'standard', ADD COLUMN shipping_cost DECIMAL(10, 2) DEFAULT 25000");
    }
}

// Mock BRIVA generator (development/test use)
function generate_briva_va($user_id, $order_id) {
    return 'BRV' . date('ymd') . sprintf('%06d', $order_id) . rand(1000,9999);
}

// QR image URL generator (uses Google Chart API for QR code images)
function generate_qr_image_url($payload) {
    $payload_encoded = urlencode($payload);
    return 'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=' . $payload_encoded;
}

// Generate mock deeplink for e-wallets
function generate_ewallet_deeplink($method, $amount, $order_id) {
    $amount_str = number_format($amount, 0, '', '');
    if($method === 'dana') {
        return 'dana://send?amount=' . $amount_str . '&note=Order#' . $order_id;
    } elseif($method === 'shopeepay') {
        return 'shopeepay://pay?amount=' . $amount_str . '&note=Order#' . $order_id;
    }
    return '';
}

?>