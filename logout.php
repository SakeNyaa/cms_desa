<?php
// ==================== logout.php ====================
require_once 'config.php';

if (isLoggedIn()) {
    logActivity($_SESSION['user_id'], 'Logout dari sistem');
}

session_destroy();
header('Location: login.php');
exit;
?>

<?php
// ==================== register.php ====================
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nik = $_POST['nik'] ?? '';
    $nama = $_POST['nama'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $konfirmPassword = $_POST['konfirm_password'] ?? '';
    $telp = $_POST['telp'] ?? '';
    $alamat = $_POST['alamat'] ?? '';

    // Validasi
    if (strlen($nik) != 16) {
        $error = 'NIK harus 16 digit!';
    } elseif ($password !== $konfirmPassword) {
        $error = 'Password tidak cocok!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        // Cek NIK & Email duplikat
        $stmt = $conn->prepare("SELECT id FROM users WHERE nik = ? OR email = ?");
        $stmt->bind_param("ss", $nik, $email);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            $error = 'NIK atau Email sudah terdaftar!';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $role = 'warga';

            $stmt = $conn->prepare("INSERT INTO users (nik, nama, email, password, role, telp, alamat) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss", $nik, $nama, $email, $hashedPassword, $role, $telp, $alamat);

            if ($stmt->execute()) {
                $success = 'Registrasi berhasil! Silakan login.';
            } else {
                $error = 'Registrasi gagal: ' . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - <?= SITE_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-green-400 via-blue-500 to-purple-600">
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden">
            <!-- Header -->
            <div class="bg-gradient-to-r from-green-600 to-blue-600 p-8 text-white text-center">
                <div class="bg-white bg-opacity-20 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4 backdrop-blur-sm">
                    <i class="fas fa-user-plus text-4xl"></i>
                </div>
                <h1 class="text-3xl font-bold mb-2">Registrasi Akun</h1>
                <p class="text-green-100">Daftar untuk membuat pengaduan</p>
            </div>

            <!-- Form -->
            <div class="p-8">
                <?php if ($error): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <p><?= $error ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle mr-2"></i>
                            <p><?= $success ?></p>
                        </div>
                    </div>
                    <div class="text-center">
                        <a href="login.php" class="inline-block bg-gradient-to-r from-green-600 to-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:from-green-700 hover:to-blue-700 transition">
                            <i class="fas fa-sign-in-alt mr-2"></i>Login Sekarang
                        </a>
                    </div>
                <?php else: ?>
                    <form method="POST" class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 font-semibold mb-2">
                                    <i class="fas fa-id-card text-green-600 mr-2"></i>NIK (16 digit)
                                </label>
                                <input type="text" name="nik" required maxlength="16" pattern="[0-9]{16}"
                                    value="<?= htmlspecialchars($_POST['nik'] ?? '') ?>"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                    placeholder="3201010101010001">
                            </div>

                            <div>
                                <label class="block text-gray-700 font-semibold mb-2">
                                    <i class="fas fa-user text-green-600 mr-2"></i>Nama Lengkap
                                </label>
                                <input type="text" name="nama" required
                                    value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                    placeholder="Nama lengkap sesuai KTP">
                            </div>
                        </div>

                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">
                                <i class="fas fa-envelope text-green-600 mr-2"></i>Email
                            </label>
                            <input type="email" name="email" required
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                placeholder="email@example.com">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 font-semibold mb-2">
                                    <i class="fas fa-lock text-green-600 mr-2"></i>Password
                                </label>
                                <input type="password" name="password" required minlength="6"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                    placeholder="Min. 6 karakter">
                            </div>

                            <div>
                                <label class="block text-gray-700 font-semibold mb-2">
                                    <i class="fas fa-lock text-green-600 mr-2"></i>Konfirmasi Password
                                </label>
                                <input type="password" name="konfirm_password" required minlength="6"
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                    placeholder="Ulangi password">
                            </div>
                        </div>

                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">
                                <i class="fas fa-phone text-green-600 mr-2"></i>No. Telepon
                            </label>
                            <input type="tel" name="telp" pattern="[0-9]{10,15}"
                                value="<?= htmlspecialchars($_POST['telp'] ?? '') ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                placeholder="08xxxxxxxxxx">
                        </div>

                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">
                                <i class="fas fa-map-marker-alt text-green-600 mr-2"></i>Alamat
                            </label>
                            <textarea name="alamat" rows="3"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                placeholder="Alamat lengkap (RT/RW, Desa)"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                        </div>

                        <button type="submit"
                            class="w-full bg-gradient-to-r from-green-600 to-blue-600 text-white py-3 rounded-lg font-semibold hover:from-green-700 hover:to-blue-700 transition duration-300 shadow-lg">
                            <i class="fas fa-user-plus mr-2"></i>Daftar
                        </button>
                    </form>

                    <div class="mt-6 text-center">
                        <p class="text-gray-600">Sudah punya akun?</p>
                        <a href="login.php" class="text-green-600 hover:text-green-700 font-semibold">
                            <i class="fas fa-sign-in-alt mr-2"></i>Login Sekarang
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
