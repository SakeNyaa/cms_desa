<?php
// components/sidebar.php
// Pastikan file ini dipanggil setelah config.php dan session sudah dimulai
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'];
?>

<!-- Sidebar -->
<aside id="sidebar" class="fixed top-0 left-0 z-40 w-64 h-screen sidebar-transition bg-gradient-to-b from-green-700 to-green-900 text-white">
    <div class="h-full px-3 py-4 overflow-y-auto">
        <!-- Logo -->
        <div class="flex items-center justify-center mb-6 pb-4 border-b border-green-600">
            <div class="bg-white bg-opacity-20 p-3 rounded-lg mr-3 backdrop-blur-sm">
                <i class="fas fa-landmark text-2xl"></i>
            </div>
            <div>
                <h2 class="text-lg font-bold">PENGADUAN</h2>
                <p class="text-xs text-green-200">Desa Digital</p>
            </div>
        </div>

        <!-- Menu Navigation -->
        <ul class="space-y-2">
            <!-- Dashboard - Semua Role -->
            <li>
                <a href="dashboard.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'dashboard.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                    <i class="fas fa-home w-6"></i>
                    <span class="ml-3">Dashboard</span>
                </a>
            </li>

            <?php if ($role == 'warga'): ?>
                <!-- Menu Warga -->
                <li>
                    <a href="pengaduan-saya.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'pengaduan-saya.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                        <i class="fas fa-file-alt w-6"></i>
                        <span class="ml-3">Pengaduan Saya</span>
                    </a>
                </li>
                <li>
                    <a href="buat-pengaduan.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'buat-pengaduan.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                        <i class="fas fa-plus-circle w-6"></i>
                        <span class="ml-3">Buat Pengaduan</span>
                    </a>
                </li>
                <li>
                    <a href="riwayat.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'riwayat.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                        <i class="fas fa-history w-6"></i>
                        <span class="ml-3">Riwayat</span>
                    </a>
                </li>
            <?php else: ?>
                <!-- Menu Admin & Moderator -->
                <li>
                    <a href="pengaduan.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'pengaduan.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                        <i class="fas fa-inbox w-6"></i>
                        <span class="ml-3">Kelola Pengaduan</span>
                    </a>
                </li>
                <li>
                    <a href="laporan.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'laporan.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                        <i class="fas fa-chart-bar w-6"></i>
                        <span class="ml-3">Laporan</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($role == 'moderator'): ?>
                <!-- Menu Khusus Moderator -->
                <li class="pt-4 mt-4 border-t border-green-600">
                    <p class="px-3 text-xs font-semibold text-green-300 uppercase mb-2">Manajemen Sistem</p>
                </li>
                <li>
                    <a href="kelola-users.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'kelola-users.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                        <i class="fas fa-users w-6"></i>
                        <span class="ml-3">Kelola Pengguna</span>
                    </a>
                </li>
                <li>
                    <a href="kelola-kategori.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'kelola-kategori.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                        <i class="fas fa-tags w-6"></i>
                        <span class="ml-3">Kelola Kategori</span>
                    </a>
                </li>
                <li>
                    <a href="log-aktivitas.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'log-aktivitas.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                        <i class="fas fa-history w-6"></i>
                        <span class="ml-3">Log Aktivitas</span>
                    </a>
                </li>
                <li>
                    <a href="pengaturan.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'pengaturan.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                        <i class="fas fa-cog w-6"></i>
                        <span class="ml-3">Pengaturan</span>
                    </a>
                </li>
            <?php endif; ?>

            <!-- Menu Umum -->
            <li class="pt-4 mt-4 border-t border-green-600">
                <a href="profil.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'profil.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                    <i class="fas fa-user w-6"></i>
                    <span class="ml-3">Profil Saya</span>
                </a>
            </li>
            <li>
                <a href="bantuan.php" class="flex items-center p-3 rounded-lg <?= $currentPage == 'bantuan.php' ? 'bg-green-800 bg-opacity-50' : 'hover:bg-green-800 hover:bg-opacity-30' ?> transition">
                    <i class="fas fa-question-circle w-6"></i>
                    <span class="ml-3">Bantuan</span>
                </a>
            </li>
            <li>
                <a href="logout.php" onclick="return confirm('Yakin ingin keluar?')" class="flex items-center p-3 rounded-lg hover:bg-red-800 hover:bg-opacity-50 transition">
                    <i class="fas fa-sign-out-alt w-6"></i>
                    <span class="ml-3">Keluar</span>
                </a>
            </li>
        </ul>

        <!-- User Info at Bottom -->
        <div class="absolute bottom-4 left-3 right-3 bg-green-800 bg-opacity-50 rounded-lg p-3">
            <div class="flex items-center">
                <img src="<?= $_SESSION['foto_profil'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['nama']) ?>"
                     class="w-10 h-10 rounded-full border-2 border-green-400 mr-3">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold truncate"><?= htmlspecialchars($_SESSION['nama']) ?></p>
                    <p class="text-xs text-green-200 capitalize"><?= $role ?></p>
                </div>
            </div>
        </div>
    </div>
</aside>

<style>
    .sidebar-transition {
        transition: margin-left 0.3s ease, width 0.3s ease;
    }
</style>
