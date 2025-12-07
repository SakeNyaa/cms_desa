<?php
// config.php - Konfigurasi Database dan Session

session_start();

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sistem_pengaduan_desa');

// Koneksi Database
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Konfigurasi Aplikasi
define('SITE_NAME', 'Sistem Pengaduan Desa');
define('BASE_URL', 'http://localhost/pengaduan-desa/');
define('UPLOAD_PATH', 'uploads/');

// Fungsi Helper
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function checkRole($allowedRoles) {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }

    if (!in_array($_SESSION['role'], $allowedRoles)) {
        header('Location: dashboard.php');
        exit;
    }
}

function getUserData($userId) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function logActivity($userId, $aktivitas) {
    global $conn;
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $conn->prepare("INSERT INTO log_aktivitas (user_id, aktivitas, ip_address) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $aktivitas, $ip);
    $stmt->execute();
}

function createNotification($userId, $judul, $pesan, $pengaduanId = null) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO notifikasi (user_id, pengaduan_id, judul, pesan) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $userId, $pengaduanId, $judul, $pesan);
    $stmt->execute();
}

function uploadFile($file, $targetDir = 'uploads/') {
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];

    if (!in_array($fileExt, $allowedExts)) {
        return ['success' => false, 'message' => 'Format file tidak diizinkan'];
    }

    $fileName = uniqid() . '_' . time() . '.' . $fileExt;
    $targetFile = $targetDir . $fileName;

    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return ['success' => true, 'filename' => $fileName, 'path' => $targetFile];
    }

    return ['success' => false, 'message' => 'Gagal upload file'];
}

function formatTanggal($tanggal) {
    if (!$tanggal) return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $split = explode('-', date('Y-n-j', strtotime($tanggal)));
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

function getStatusBadge($status) {
    $badges = [
        'menunggu' => '<span class="px-3 py-1 text-xs font-semibold text-yellow-800 bg-yellow-100 rounded-full">Menunggu</span>',
        'diproses' => '<span class="px-3 py-1 text-xs font-semibold text-blue-800 bg-blue-100 rounded-full">Diproses</span>',
        'selesai' => '<span class="px-3 py-1 text-xs font-semibold text-green-800 bg-green-100 rounded-full">Selesai</span>',
        'ditolak' => '<span class="px-3 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">Ditolak</span>'
    ];
    return $badges[$status] ?? $status;
}

function getPrioritasBadge($prioritas) {
    $badges = [
        'rendah' => '<span class="px-3 py-1 text-xs font-semibold text-gray-800 bg-gray-100 rounded-full">Rendah</span>',
        'sedang' => '<span class="px-3 py-1 text-xs font-semibold text-yellow-800 bg-yellow-100 rounded-full">Sedang</span>',
        'tinggi' => '<span class="px-3 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">Tinggi</span>'
    ];
    return $badges[$prioritas] ?? $prioritas;
}
?>
