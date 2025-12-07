<?php
require_once 'config.php';
checkRole(['moderator']);

$success = '';
$error = '';

// Tambah User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $nik = $_POST['nik'];
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $password = $_POST['password']; // Password tidak di-hash untuk prototype
    $role = $_POST['role'];
    $telp = $_POST['telp'];
    $alamat = $_POST['alamat'];

    // Cek NIK duplikat
    $checkNik = $conn->prepare("SELECT id FROM users WHERE nik = ?");
    $checkNik->bind_param("s", $nik);
    $checkNik->execute();
    if ($checkNik->get_result()->num_rows > 0) {
        $error = "NIK sudah terdaftar!";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (nik, nama, email, password, role, telp, alamat) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $nik, $nama, $email, $password, $role, $telp, $alamat);

        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], "Menambah user baru: $nama ($role)");
            $success = "User berhasil ditambahkan!";
        } else {
            $error = "Gagal menambah user: " . $conn->error;
        }
    }
}

// Update Status User
if (isset($_GET['toggle_status'])) {
    $userId = $_GET['toggle_status'];
    $user = getUserData($userId);
    $newStatus = $user['status'] == 'aktif' ? 'nonaktif' : 'aktif';

    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $newStatus, $userId);

    if ($stmt->execute()) {
        logActivity($_SESSION['user_id'], "Mengubah status user #{$userId} menjadi $newStatus");
        header("Location: kelola-users.php?success=Status berhasil diubah");
        exit;
    }
}

// Hapus User
if (isset($_GET['delete'])) {
    $userId = $_GET['delete'];

    // Tidak bisa hapus diri sendiri
    if ($userId == $_SESSION['user_id']) {
        $error = "Tidak dapat menghapus akun sendiri!";
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);

        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], "Menghapus user #$userId");
            header("Location: kelola-users.php?success=User berhasil dihapus");
            exit;
        }
    }
}

// Get Users
$filterRole = $_GET['role'] ?? '';
$search = $_GET['search'] ?? '';

$query = "SELECT * FROM users WHERE 1=1";
$params = [];
$types = '';

if ($filterRole) {
    $query .= " AND role = ?";
    $params[] = $filterRole;
    $types .= 's';
}

if ($search) {
    $query .= " AND (nama LIKE ? OR email LIKE ? OR nik LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'sss';
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$usersList = $stmt->get_result();

if (isset($_GET['success'])) {
    $success = $_GET['success'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-100">
    <?php include 'components/sidebar.php'; ?>

    <div class="ml-64 p-6">
        <?php include 'components/navbar.php'; ?>

        <div class="mt-6">
            <!-- Header -->
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800">
                        <i class="fas fa-users text-green-600 mr-2"></i>
                        Kelola Pengguna
                    </h1>
                    <p class="text-gray-600 mt-2">Manajemen pengguna sistem pengaduan</p>
                </div>
                <button onclick="showAddModal()" class="bg-gradient-to-r from-green-600 to-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:from-green-700 hover:to-blue-700 transition shadow-lg">
                    <i class="fas fa-user-plus mr-2"></i>Tambah Pengguna
                </button>
            </div>

            <!-- Alerts -->
            <?php if ($success): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-2"></i>
                        <p><?= $success ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <p><?= $error ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                <?php
                $statsQuery = $conn->query("SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN role = 'warga' THEN 1 ELSE 0 END) as warga,
                    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin,
                    SUM(CASE WHEN role = 'moderator' THEN 1 ELSE 0 END) as moderator
                    FROM users");
                $statsData = $statsQuery->fetch_assoc();
                ?>
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-blue-100 text-sm mb-1">Total Pengguna</p>
                            <h3 class="text-3xl font-bold"><?= $statsData['total'] ?></h3>
                        </div>
                        <i class="fas fa-users text-3xl opacity-20"></i>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm mb-1">Warga</p>
                            <h3 class="text-3xl font-bold"><?= $statsData['warga'] ?></h3>
                        </div>
                        <i class="fas fa-user text-3xl opacity-20"></i>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-100 text-sm mb-1">Admin</p>
                            <h3 class="text-3xl font-bold"><?= $statsData['admin'] ?></h3>
                        </div>
                        <i class="fas fa-user-shield text-3xl opacity-20"></i>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-orange-100 text-sm mb-1">Moderator</p>
                            <h3 class="text-3xl font-bold"><?= $statsData['moderator'] ?></h3>
                        </div>
                        <i class="fas fa-user-cog text-3xl opacity-20"></i>
                    </div>
                </div>
            </div>

            <!-- Filter -->
            <div class="bg-white rounded-xl shadow-md p-6 mb-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Role</label>
                        <select name="role" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            <option value="">Semua Role</option>
                            <option value="warga" <?= $filterRole == 'warga' ? 'selected' : '' ?>>Warga</option>
                            <option value="admin" <?= $filterRole == 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="moderator" <?= $filterRole == 'moderator' ? 'selected' : '' ?>>Moderator</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Pencarian</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                            placeholder="Cari nama, email, NIK...">
                    </div>

                    <div class="flex items-end space-x-2">
                        <button type="submit" class="flex-1 bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-search mr-2"></i>Filter
                        </button>
                        <a href="kelola-users.php" class="bg-gray-200 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-300 transition">
                            <i class="fas fa-redo"></i>
                        </a>
                    </div>
                </form>
            </div>

            <!-- Users Table -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gradient-to-r from-green-600 to-blue-600 text-white">
                            <tr>
                                <th class="px-4 py-4 text-left text-sm font-semibold">ID</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">NIK</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Nama</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Email</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Role</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Status</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Terdaftar</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php while ($user = $usersList->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-4 text-sm font-semibold">#<?= $user['id'] ?></td>
                                    <td class="px-4 py-4 text-sm"><?= htmlspecialchars($user['nik']) ?></td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center">
                                            <img src="<?= $user['foto_profil'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($user['nama']) ?>"
                                                 class="w-10 h-10 rounded-full mr-3">
                                            <div>
                                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($user['nama']) ?></p>
                                                <p class="text-xs text-gray-500"><?= htmlspecialchars($user['telp']) ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-sm"><?= htmlspecialchars($user['email']) ?></td>
                                    <td class="px-4 py-4">
                                        <?php
                                        $roleBadges = [
                                            'warga' => '<span class="px-3 py-1 text-xs font-semibold text-blue-800 bg-blue-100 rounded-full"><i class="fas fa-user mr-1"></i>Warga</span>',
                                            'admin' => '<span class="px-3 py-1 text-xs font-semibold text-purple-800 bg-purple-100 rounded-full"><i class="fas fa-user-shield mr-1"></i>Admin</span>',
                                            'moderator' => '<span class="px-3 py-1 text-xs font-semibold text-orange-800 bg-orange-100 rounded-full"><i class="fas fa-user-cog mr-1"></i>Moderator</span>'
                                        ];
                                        echo $roleBadges[$user['role']];
                                        ?>
                                    </td>
                                    <td class="px-4 py-4">
                                        <?php if ($user['status'] == 'aktif'): ?>
                                            <span class="px-3 py-1 text-xs font-semibold text-green-800 bg-green-100 rounded-full">
                                                <i class="fas fa-check-circle mr-1"></i>Aktif
                                            </span>
                                        <?php else: ?>
                                            <span class="px-3 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">
                                                <i class="fas fa-ban mr-1"></i>Nonaktif
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-gray-600"><?= formatTanggal($user['created_at']) ?></td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center space-x-2">
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <a href="?toggle_status=<?= $user['id'] ?>"
                                                   onclick="return confirm('Yakin mengubah status user ini?')"
                                                   class="text-blue-600 hover:text-blue-800" title="Toggle Status">
                                                    <i class="fas fa-toggle-on"></i>
                                                </a>
                                                <a href="?delete=<?= $user['id'] ?>"
                                                   onclick="return confirm('Yakin menghapus user ini? Data tidak dapat dikembalikan!')"
                                                   class="text-red-600 hover:text-red-800" title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-xs">(Anda)</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah User -->
    <div id="addModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-gradient-to-r from-green-600 to-blue-600 text-white p-6 rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <h2 class="text-2xl font-bold">
                        <i class="fas fa-user-plus mr-2"></i>Tambah Pengguna Baru
                    </h2>
                    <button onclick="closeAddModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>

            <div class="p-6">
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="add_user" value="1">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">NIK <span class="text-red-500">*</span></label>
                            <input type="text" name="nik" required maxlength="16" pattern="[0-9]{16}"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                placeholder="16 digit NIK">
                        </div>

                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Nama Lengkap <span class="text-red-500">*</span></label>
                            <input type="text" name="nama" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                placeholder="Nama lengkap">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Email <span class="text-red-500">*</span></label>
                            <input type="email" name="email" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                placeholder="email@example.com">
                        </div>

                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Password <span class="text-red-500">*</span></label>
                            <input type="password" name="password" required minlength="6"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                placeholder="Min. 6 karakter">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Role <span class="text-red-500">*</span></label>
                            <select name="role" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                <option value="warga">Warga</option>
                                <option value="admin">Admin</option>
                                <option value="moderator">Moderator</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">No. Telepon</label>
                            <input type="tel" name="telp" pattern="[0-9]{10,15}"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                placeholder="08xxxxxxxxxx">
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">Alamat</label>
                        <textarea name="alamat" rows="3"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                            placeholder="Alamat lengkap"></textarea>
                    </div>

                    <div class="flex items-center space-x-4 pt-4">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-green-600 to-blue-600 text-white py-3 rounded-lg font-semibold hover:from-green-700 hover:to-blue-700 transition">
                            <i class="fas fa-save mr-2"></i>Simpan
                        </button>
                        <button type="button" onclick="closeAddModal()" class="flex-1 bg-gray-200 text-gray-700 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                            <i class="fas fa-times mr-2"></i>Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showAddModal() {
            document.getElementById('addModal').classList.remove('hidden');
        }

        function closeAddModal() {
            document.getElementById('addModal').classList.add('hidden');
        }
    </script>
</body>
</html>
