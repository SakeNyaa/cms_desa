<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = getUserData($_SESSION['user_id']);
$role = $_SESSION['role'];

// Statistik berdasarkan role
if ($role == 'warga') {
    $stmt = $conn->prepare("SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as menunggu,
        SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) as diproses,
        SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai
        FROM pengaduan WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
} else {
    $stmt = $conn->prepare("SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as menunggu,
        SUM(CASE WHEN status = 'diproses' THEN 1 ELSE 0 END) as diproses,
        SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai
        FROM pengaduan");
}
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Pengaduan Terbaru
if ($role == 'warga') {
    $queryPengaduan = "SELECT p.*, k.nama_kategori, k.icon FROM pengaduan p
                       JOIN kategori k ON p.kategori_id = k.id
                       WHERE p.user_id = ? ORDER BY p.tanggal_lapor DESC LIMIT 5";
    $stmt = $conn->prepare($queryPengaduan);
    $stmt->bind_param("i", $_SESSION['user_id']);
} else {
    $queryPengaduan = "SELECT p.*, k.nama_kategori, k.icon, u.nama as nama_pelapor
                       FROM pengaduan p
                       JOIN kategori k ON p.kategori_id = k.id
                       JOIN users u ON p.user_id = u.id
                       ORDER BY p.tanggal_lapor DESC LIMIT 5";
    $stmt = $conn->prepare($queryPengaduan);
}
$stmt->execute();
$pengaduanTerbaru = $stmt->get_result();

// Notifikasi belum dibaca
$stmtNotif = $conn->prepare("SELECT COUNT(*) as unread FROM notifikasi WHERE user_id = ? AND dibaca = 0");
$stmtNotif->bind_param("i", $_SESSION['user_id']);
$stmtNotif->execute();
$unreadNotif = $stmtNotif->get_result()->fetch_assoc()['unread'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .sidebar-transition { transition: margin-left 0.3s ease, width 0.3s ease; }
        .content-transition { transition: margin-left 0.3s ease; }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Sidebar -->
    <aside id="sidebar" class="fixed top-0 left-0 z-40 w-64 h-screen sidebar-transition bg-gradient-to-b from-green-700 to-green-900 text-white">
        <div class="h-full px-3 py-4 overflow-y-auto">
            <!-- Logo -->
            <div class="flex items-center justify-center mb-6 pb-4 border-b border-green-600">
                <div class="bg-white bg-opacity-20 p-3 rounded-lg mr-3">
                    <i class="fas fa-landmark text-2xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold">PENGADUAN</h2>
                    <p class="text-xs text-green-200">Desa Digital</p>
                </div>
            </div>

            <!-- Menu -->
            <ul class="space-y-2">
                <li>
                    <a href="dashboard.php" class="flex items-center p-3 rounded-lg bg-green-800 bg-opacity-50">
                        <i class="fas fa-home w-6"></i>
                        <span class="ml-3">Dashboard</span>
                    </a>
                </li>

                <?php if ($role == 'warga'): ?>
                    <li>
                        <a href="pengaduan-saya.php" class="flex items-center p-3 rounded-lg hover:bg-green-800 hover:bg-opacity-50 transition">
                            <i class="fas fa-file-alt w-6"></i>
                            <span class="ml-3">Pengaduan Saya</span>
                        </a>
                    </li>
                    <li>
                        <a href="buat-pengaduan.php" class="flex items-center p-3 rounded-lg hover:bg-green-800 hover:bg-opacity-50 transition">
                            <i class="fas fa-plus-circle w-6"></i>
                            <span class="ml-3">Buat Pengaduan</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li>
                        <a href="pengaduan.php" class="flex items-center p-3 rounded-lg hover:bg-green-800 hover:bg-opacity-50 transition">
                            <i class="fas fa-inbox w-6"></i>
                            <span class="ml-3">Kelola Pengaduan</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if ($role == 'moderator'): ?>
                    <li>
                        <a href="kelola-users.php" class="flex items-center p-3 rounded-lg hover:bg-green-800 hover:bg-opacity-50 transition">
                            <i class="fas fa-users w-6"></i>
                            <span class="ml-3">Kelola Pengguna</span>
                        </a>
                    </li>
                    <li>
                        <a href="kelola-kategori.php" class="flex items-center p-3 rounded-lg hover:bg-green-800 hover:bg-opacity-50 transition">
                            <i class="fas fa-tags w-6"></i>
                            <span class="ml-3">Kelola Kategori</span>
                        </a>
                    </li>
                    <li>
                        <a href="log-aktivitas.php" class="flex items-center p-3 rounded-lg hover:bg-green-800 hover:bg-opacity-50 transition">
                            <i class="fas fa-history w-6"></i>
                            <span class="ml-3">Log Aktivitas</span>
                        </a>
                    </li>
                <?php endif; ?>

                <li>
                    <a href="profil.php" class="flex items-center p-3 rounded-lg hover:bg-green-800 hover:bg-opacity-50 transition">
                        <i class="fas fa-user w-6"></i>
                        <span class="ml-3">Profil</span>
                    </a>
                </li>

                <li>
                    <a href="logout.php" onclick="return confirm('Yakin ingin keluar?')" class="flex items-center p-3 rounded-lg hover:bg-red-800 hover:bg-opacity-50 transition">
                        <i class="fas fa-sign-out-alt w-6"></i>
                        <span class="ml-3">Keluar</span>
                    </a>
                </li>
            </ul>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="content-transition ml-64">
        <!-- Navbar -->
        <nav class="bg-white shadow-md sticky top-0 z-30">
            <div class="px-4 py-4">
                <div class="flex items-center justify-between">
                    <button onclick="toggleSidebar()" class="text-gray-600 hover:text-gray-900">
                        <i class="fas fa-bars text-xl"></i>
                    </button>

                    <div class="flex items-center space-x-4">
                        <!-- Notifikasi -->
                        <div class="relative">
                            <button class="text-gray-600 hover:text-gray-900 relative">
                                <i class="fas fa-bell text-xl"></i>
                                <?php if ($unreadNotif > 0): ?>
                                    <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center"><?= $unreadNotif ?></span>
                                <?php endif; ?>
                            </button>
                        </div>

                        <!-- User Menu -->
                        <div class="flex items-center space-x-3">
                            <div class="text-right">
                                <p class="font-semibold text-gray-800"><?= htmlspecialchars($user['nama']) ?></p>
                                <p class="text-xs text-gray-500 capitalize"><?= $role ?></p>
                            </div>
                            <img src="<?= $user['foto_profil'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($user['nama']) ?>"
                                 alt="Profile" class="w-10 h-10 rounded-full border-2 border-green-500">
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Content -->
        <div class="p-6">
            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-3xl font-bold text-gray-800">Dashboard</h1>
                <p class="text-gray-600">Selamat datang, <?= htmlspecialchars($user['nama']) ?>!</p>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-blue-100 text-sm mb-1">Total Pengaduan</p>
                            <h3 class="text-3xl font-bold"><?= $stats['total'] ?></h3>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-lg">
                            <i class="fas fa-clipboard-list text-3xl"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-yellow-100 text-sm mb-1">Menunggu</p>
                            <h3 class="text-3xl font-bold"><?= $stats['menunggu'] ?></h3>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-lg">
                            <i class="fas fa-clock text-3xl"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-100 text-sm mb-1">Diproses</p>
                            <h3 class="text-3xl font-bold"><?= $stats['diproses'] ?></h3>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-lg">
                            <i class="fas fa-spinner text-3xl"></i>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm mb-1">Selesai</p>
                            <h3 class="text-3xl font-bold"><?= $stats['selesai'] ?></h3>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-lg">
                            <i class="fas fa-check-circle text-3xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pengaduan Terbaru -->
            <div class="bg-white rounded-xl shadow-md p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold text-gray-800">
                        <i class="fas fa-list-alt text-green-600 mr-2"></i>
                        Pengaduan Terbaru
                    </h2>
                    <a href="<?= $role == 'warga' ? 'pengaduan-saya.php' : 'pengaduan.php' ?>"
                       class="text-green-600 hover:text-green-700 font-semibold text-sm">
                        Lihat Semua <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">No</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Kategori</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Judul</th>
                                <?php if ($role != 'warga'): ?>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Pelapor</th>
                                <?php endif; ?>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Tanggal</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php
                            $no = 1;
                            while ($row = $pengaduanTerbaru->fetch_assoc()):
                            ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-4 text-sm"><?= $no++ ?></td>
                                    <td class="px-4 py-4">
                                        <span class="inline-flex items-center">
                                            <i class="fas <?= $row['icon'] ?> text-green-600 mr-2"></i>
                                            <span class="text-sm font-medium"><?= htmlspecialchars($row['nama_kategori']) ?></span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($row['judul']) ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars(substr($row['deskripsi'], 0, 50)) ?>...</p>
                                    </td>
                                    <?php if ($role != 'warga'): ?>
                                        <td class="px-4 py-4 text-sm"><?= htmlspecialchars($row['nama_pelapor']) ?></td>
                                    <?php endif; ?>
                                    <td class="px-4 py-4 text-sm text-gray-600"><?= formatTanggal($row['tanggal_lapor']) ?></td>
                                    <td class="px-4 py-4"><?= getStatusBadge($row['status']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        let sidebarOpen = true;

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const content = document.querySelector('.content-transition');

            if (sidebarOpen) {
                sidebar.style.marginLeft = '-16rem';
                content.style.marginLeft = '0';
            } else {
                sidebar.style.marginLeft = '0';
                content.style.marginLeft = '16rem';
            }

            sidebarOpen = !sidebarOpen;
        }
    </script>
</body>
</html>
