<?php
// components/navbar.php
// File ini harus di-include setelah config.php dan session sudah aktif
// Contoh penggunaan: <?php include 'components/navbar.php'; ?>

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get notifikasi belum dibaca
$stmtNotif = $conn->prepare("SELECT COUNT(*) as unread FROM notifikasi WHERE user_id = ? AND dibaca = 0");
$stmtNotif->bind_param("i", $_SESSION['user_id']);
$stmtNotif->execute();
$unreadNotif = $stmtNotif->get_result()->fetch_assoc()['unread'];

// Get 5 notifikasi terbaru
$stmtNotifList = $conn->prepare("SELECT * FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$stmtNotifList->bind_param("i", $_SESSION['user_id']);
$stmtNotifList->execute();
$notifList = $stmtNotifList->get_result();

// Handle read notification
if (isset($_GET['read_notif'])) {
    $notifId = $_GET['read_notif'];
    $stmt = $conn->prepare("UPDATE notifikasi SET dibaca = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notifId, $_SESSION['user_id']);
    $stmt->execute();

    if (isset($_GET['goto'])) {
        header('Location: ' . $_GET['goto']);
        exit;
    }
}
?>

<!-- Alpine.js untuk dropdown functionality -->
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

<!-- Navbar -->
<nav class="bg-white shadow-md sticky top-0 z-30">
    <div class="px-4 py-4">
        <div class="flex items-center justify-between">
            <!-- Left Side: Toggle Sidebar Button -->
            <div class="flex items-center space-x-4">
                <button onclick="toggleSidebar()" class="text-gray-600 hover:text-gray-900 transition">
                    <i class="fas fa-bars text-xl"></i>
                </button>

                <!-- Optional: Page Title -->
                <div class="hidden md:block">
                    <h2 class="text-xl font-semibold text-gray-800" id="pageTitle">
                        <!-- Title akan di-set oleh masing-masing halaman via JavaScript -->
                    </h2>
                </div>
            </div>

            <!-- Right Side: Search, Notifications, User Menu -->
            <div class="flex items-center space-x-4">
                <!-- Search Bar (Optional) -->
                <div class="hidden lg:block">
                    <div class="relative">
                        <input type="text" placeholder="Cari..."
                            class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent w-64 text-sm">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                </div>

                <!-- Notifications Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="relative text-gray-600 hover:text-gray-900 transition">
                        <i class="fas fa-bell text-xl"></i>
                        <?php if ($unreadNotif > 0): ?>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center font-semibold">
                                <?= $unreadNotif > 9 ? '9+' : $unreadNotif ?>
                            </span>
                        <?php endif; ?>
                    </button>

                    <!-- Dropdown Notifications Panel -->
                    <div x-show="open"
                         @click.away="open = false"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-xl border border-gray-200 py-2 z-50"
                         style="display: none;">

                        <!-- Header -->
                        <div class="px-4 py-2 border-b border-gray-200">
                            <h3 class="font-semibold text-gray-800">Notifikasi</h3>
                        </div>

                        <!-- Notification List -->
                        <div class="max-h-96 overflow-y-auto">
                            <?php if ($notifList->num_rows > 0): ?>
                                <?php while ($notif = $notifList->fetch_assoc()): ?>
                                    <a href="?read_notif=<?= $notif['id'] ?><?= $notif['pengaduan_id'] ? '&goto=pengaduan-detail.php?id=' . $notif['pengaduan_id'] : '' ?>"
                                       class="block px-4 py-3 hover:bg-gray-50 transition <?= $notif['dibaca'] ? 'bg-white' : 'bg-blue-50' ?>">
                                        <div class="flex items-start">
                                            <div class="flex-shrink-0">
                                                <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                                                    <i class="fas fa-bell text-green-600"></i>
                                                </div>
                                            </div>
                                            <div class="ml-3 flex-1">
                                                <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($notif['judul']) ?></p>
                                                <p class="text-xs text-gray-600 mt-1"><?= htmlspecialchars($notif['pesan']) ?></p>
                                                <p class="text-xs text-gray-400 mt-1">
                                                    <i class="fas fa-clock mr-1"></i>
                                                    <?= formatTanggal($notif['created_at']) ?>
                                                </p>
                                            </div>
                                            <?php if (!$notif['dibaca']): ?>
                                                <div class="flex-shrink-0 ml-2">
                                                    <span class="w-2 h-2 bg-blue-500 rounded-full block"></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </a>
                                <?php endwhile; ?>

                                <!-- View All Link -->
                                <div class="px-4 py-2 border-t border-gray-200 text-center">
                                    <a href="notifikasi.php" class="text-sm text-green-600 hover:text-green-700 font-semibold">
                                        Lihat Semua Notifikasi
                                    </a>
                                </div>
                            <?php else: ?>
                                <!-- Empty State -->
                                <div class="px-4 py-8 text-center text-gray-500">
                                    <i class="fas fa-bell-slash text-3xl mb-2"></i>
                                    <p class="text-sm">Tidak ada notifikasi</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- User Menu Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="flex items-center space-x-3 focus:outline-none">
                        <!-- User Info (hidden on mobile) -->
                        <div class="text-right hidden md:block">
                            <p class="font-semibold text-gray-800 text-sm"><?= htmlspecialchars($_SESSION['nama']) ?></p>
                            <p class="text-xs text-gray-500 capitalize"><?= $_SESSION['role'] ?></p>
                        </div>

                        <!-- Avatar -->
                        <img src="<?= $_SESSION['foto_profil'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['nama']) . '&background=10b981&color=fff' ?>"
                             alt="Profile"
                             class="w-10 h-10 rounded-full border-2 border-green-500 hover:border-green-600 transition cursor-pointer object-cover">

                        <!-- Chevron Icon -->
                        <i class="fas fa-chevron-down text-gray-600 text-xs hidden md:block"></i>
                    </button>

                    <!-- Dropdown User Menu -->
                    <div x-show="open"
                         @click.away="open = false"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl border border-gray-200 py-2 z-50"
                         style="display: none;">

                        <!-- User Info Header -->
                        <div class="px-4 py-2 border-b border-gray-200">
                            <p class="text-sm font-semibold text-gray-800 truncate"><?= htmlspecialchars($_SESSION['nama']) ?></p>
                            <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($_SESSION['email']) ?></p>
                        </div>

                        <!-- Menu Items -->
                        <a href="profil.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition">
                            <i class="fas fa-user w-5"></i>
                            <span class="ml-2">Profil Saya</span>
                        </a>

                        <a href="pengaturan.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition">
                            <i class="fas fa-cog w-5"></i>
                            <span class="ml-2">Pengaturan</span>
                        </a>

                        <a href="bantuan.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition">
                            <i class="fas fa-question-circle w-5"></i>
                            <span class="ml-2">Bantuan</span>
                        </a>

                        <!-- Divider -->
                        <div class="border-t border-gray-200 my-2"></div>

                        <!-- Logout -->
                        <a href="logout.php"
                           onclick="return confirm('Yakin ingin keluar?')"
                           class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition">
                            <i class="fas fa-sign-out-alt w-5"></i>
                            <span class="ml-2">Keluar</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- JavaScript untuk Toggle Sidebar & Set Page Title -->
<script>
    let sidebarOpen = true;

    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const content = document.querySelector('.content-transition');

        if (sidebar && content) {
            if (sidebarOpen) {
                sidebar.style.marginLeft = '-16rem';
                content.style.marginLeft = '0';
            } else {
                sidebar.style.marginLeft = '0';
                content.style.marginLeft = '16rem';
            }

            sidebarOpen = !sidebarOpen;
        }
    }

    // Optional: Set page title dynamically
    function setPageTitle(title) {
        const titleElement = document.getElementById('pageTitle');
        if (titleElement) {
            titleElement.textContent = title;
        }
    }

    // Auto close dropdowns when clicking outside (fallback jika Alpine.js gagal load)
    document.addEventListener('click', function(e) {
        if (!e.target.closest('[x-data]')) {
            // Close all dropdowns
        }
    });
</script>

<style>
    /* Transition untuk sidebar toggle */
    .content-transition {
        transition: margin-left 0.3s ease;
    }

    /* Custom scrollbar untuk notification list */
    .overflow-y-auto::-webkit-scrollbar {
        width: 6px;
    }

    .overflow-y-auto::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    .overflow-y-auto::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 10px;
    }

    .overflow-y-auto::-webkit-scrollbar-thumb:hover {
        background: #555;
    }
</style>
