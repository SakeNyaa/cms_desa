<?php
require_once 'config.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';
$step = 1;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $step = $_POST['step'] ?? 1;

    // Step 1: Data Pribadi
    if ($step == 1 && isset($_POST['next_step1'])) {
        $nik = $_POST['nik'] ?? '';
        $nama = $_POST['nama'] ?? '';

        // Validasi NIK
        if (strlen($nik) != 16) {
            $error = 'NIK harus 16 digit!';
        } elseif (!ctype_digit($nik)) {
            $error = 'NIK hanya boleh berisi angka!';
        } else {
            // Cek NIK duplikat
            $stmt = $conn->prepare("SELECT id FROM users WHERE nik = ?");
            $stmt->bind_param("s", $nik);
            $stmt->execute();

            if ($stmt->get_result()->num_rows > 0) {
                $error = 'NIK sudah terdaftar!';
            } else {
                $step = 2;
                $_SESSION['register_data'] = [
                    'nik' => $nik,
                    'nama' => $nama
                ];
            }
        }
    }

    // Step 2: Kontak & Alamat
    if ($step == 2 && isset($_POST['next_step2'])) {
        $email = $_POST['email'] ?? '';
        $telp = $_POST['telp'] ?? '';
        $alamat = $_POST['alamat'] ?? '';

        // Cek email duplikat
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Email sudah terdaftar!';
        } else {
            $_SESSION['register_data']['email'] = $email;
            $_SESSION['register_data']['telp'] = $telp;
            $_SESSION['register_data']['alamat'] = $alamat;
            $step = 3;
        }
    }

    // Step 3: Password & Final
    if ($step == 3 && isset($_POST['register'])) {
        $password = $_POST['password'] ?? '';
        $konfirmPassword = $_POST['konfirm_password'] ?? '';

        if ($password !== $konfirmPassword) {
            $error = 'Konfirmasi password tidak cocok!';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter!';
        } else {
            $regData = $_SESSION['register_data'];
            $role = 'warga';

            $stmt = $conn->prepare("INSERT INTO users (nik, nama, email, password, role, telp, alamat) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssss",
                $regData['nik'],
                $regData['nama'],
                $regData['email'],
                $password,
                $role,
                $regData['telp'],
                $regData['alamat']
            );

            if ($stmt->execute()) {
                unset($_SESSION['register_data']);
                $success = 'Registrasi berhasil! Silakan login.';
                $step = 4; // Success step
            } else {
                $error = 'Registrasi gagal: ' . $conn->error;
            }
        }
    }

    // Back button
    if (isset($_POST['back'])) {
        $step = max(1, $step - 1);
    }
}

// Load data jika ada
$regData = $_SESSION['register_data'] ?? [];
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
<body class="bg-gradient-to-br from-green-400 via-blue-500 to-purple-600 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-green-600 to-blue-600 p-8 text-white text-center">
            <div class="bg-white bg-opacity-20 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4 backdrop-blur-sm">
                <i class="fas fa-user-plus text-4xl"></i>
            </div>
            <h1 class="text-3xl font-bold mb-2">Registrasi Akun</h1>
            <p class="text-green-100">Daftar untuk mengakses sistem pengaduan desa</p>
        </div>

        <!-- Progress Bar -->
        <?php if ($step < 4): ?>
        <div class="px-8 pt-6">
            <div class="flex items-center justify-between mb-2">
                <div class="flex-1">
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold <?= $step >= 1 ? 'bg-green-600 text-white' : 'bg-gray-300 text-gray-600' ?>">
                            <?= $step > 1 ? '<i class="fas fa-check"></i>' : '1' ?>
                        </div>
                        <div class="flex-1 h-1 mx-2 <?= $step >= 2 ? 'bg-green-600' : 'bg-gray-300' ?>"></div>
                    </div>
                    <p class="text-xs text-gray-600 mt-1 text-center">Data Pribadi</p>
                </div>

                <div class="flex-1">
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold <?= $step >= 2 ? 'bg-green-600 text-white' : 'bg-gray-300 text-gray-600' ?>">
                            <?= $step > 2 ? '<i class="fas fa-check"></i>' : '2' ?>
                        </div>
                        <div class="flex-1 h-1 mx-2 <?= $step >= 3 ? 'bg-green-600' : 'bg-gray-300' ?>"></div>
                    </div>
                    <p class="text-xs text-gray-600 mt-1 text-center">Kontak</p>
                </div>

                <div class="flex-1">
                    <div class="flex items-center justify-end">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold <?= $step >= 3 ? 'bg-green-600 text-white' : 'bg-gray-300 text-gray-600' ?>">
                            3
                        </div>
                    </div>
                    <p class="text-xs text-gray-600 mt-1 text-center">Password</p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Form Content -->
        <div class="p-8">
            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <p><?= $error ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($step == 1): ?>
                <!-- Step 1: Data Pribadi -->
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-id-card text-green-600 mr-2"></i>
                    Data Pribadi
                </h2>

                <form method="POST" class="space-y-6">
                    <input type="hidden" name="step" value="1">
                    <input type="hidden" name="next_step1" value="1">

                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-id-card text-green-600 mr-2"></i>
                            NIK (Nomor Induk Kependudukan)
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nik" required maxlength="16" pattern="[0-9]{16}"
                            value="<?= htmlspecialchars($regData['nik'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="3201010101010001">
                        <p class="text-xs text-gray-500 mt-1">
                            <i class="fas fa-info-circle mr-1"></i>
                            16 digit angka sesuai KTP
                        </p>
                    </div>

                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-user text-green-600 mr-2"></i>
                            Nama Lengkap
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama" required
                            value="<?= htmlspecialchars($regData['nama'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="Nama lengkap sesuai KTP">
                    </div>

                    <button type="submit"
                        class="w-full bg-gradient-to-r from-green-600 to-blue-600 text-white py-3 rounded-lg font-semibold hover:from-green-700 hover:to-blue-700 transition duration-300 shadow-lg">
                        Selanjutnya <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </form>

            <?php elseif ($step == 2): ?>
                <!-- Step 2: Kontak & Alamat -->
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-address-book text-green-600 mr-2"></i>
                    Informasi Kontak
                </h2>

                <form method="POST" class="space-y-6">
                    <input type="hidden" name="step" value="2">

                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-envelope text-green-600 mr-2"></i>
                            Email
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="email" required
                            value="<?= htmlspecialchars($regData['email'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="email@example.com">
                    </div>

                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-phone text-green-600 mr-2"></i>
                            No. Telepon
                        </label>
                        <input type="tel" name="telp" pattern="[0-9]{10,15}"
                            value="<?= htmlspecialchars($regData['telp'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="08xxxxxxxxxx">
                        <p class="text-xs text-gray-500 mt-1">
                            <i class="fas fa-info-circle mr-1"></i>
                            Opsional - untuk notifikasi via WhatsApp
                        </p>
                    </div>

                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-map-marker-alt text-green-600 mr-2"></i>
                            Alamat Lengkap
                        </label>
                        <textarea name="alamat" rows="4"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="RT/RW, Desa, Kecamatan"><?= htmlspecialchars($regData['alamat'] ?? '') ?></textarea>
                    </div>

                    <div class="flex space-x-4">
                        <button type="submit" name="back" value="1"
                            class="flex-1 bg-gray-200 text-gray-700 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                            <i class="fas fa-arrow-left mr-2"></i>Kembali
                        </button>
                        <button type="submit" name="next_step2" value="1"
                            class="flex-1 bg-gradient-to-r from-green-600 to-blue-600 text-white py-3 rounded-lg font-semibold hover:from-green-700 hover:to-blue-700 transition shadow-lg">
                            Selanjutnya <i class="fas fa-arrow-right ml-2"></i>
                        </button>
                    </div>
                </form>

            <?php elseif ($step == 3): ?>
                <!-- Step 3: Password -->
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-lock text-green-600 mr-2"></i>
                    Keamanan Akun
                </h2>

                <form method="POST" class="space-y-6">
                    <input type="hidden" name="step" value="3">

                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-key text-green-600 mr-2"></i>
                            Password
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="password" required minlength="6" id="password"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="Minimal 6 karakter">
                        <p class="text-xs text-gray-500 mt-1">
                            <i class="fas fa-info-circle mr-1"></i>
                            Gunakan kombinasi huruf dan angka untuk keamanan lebih baik
                        </p>
                    </div>

                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-lock text-green-600 mr-2"></i>
                            Konfirmasi Password
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="password" name="konfirm_password" required minlength="6" id="konfirm_password"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="Ulangi password">
                        <p class="text-xs text-red-500 mt-1 hidden" id="password-error">
                            <i class="fas fa-exclamation-circle mr-1"></i>
                            Password tidak cocok
                        </p>
                    </div>

                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <h4 class="font-semibold text-blue-800 mb-2">
                            <i class="fas fa-clipboard-check mr-2"></i>
                            Ringkasan Data Anda:
                        </h4>
                        <div class="text-sm text-blue-700 space-y-1">
                            <p><strong>NIK:</strong> <?= htmlspecialchars($regData['nik'] ?? '') ?></p>
                            <p><strong>Nama:</strong> <?= htmlspecialchars($regData['nama'] ?? '') ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($regData['email'] ?? '') ?></p>
                            <p><strong>Telepon:</strong> <?= htmlspecialchars($regData['telp'] ?? '-') ?></p>
                        </div>
                    </div>

                    <div class="flex items-start">
                        <input type="checkbox" id="agree" required class="mt-1 mr-2">
                        <label for="agree" class="text-sm text-gray-600">
                            Saya menyetujui <a href="#" class="text-green-600 hover:underline">Syarat dan Ketentuan</a>
                            serta <a href="#" class="text-green-600 hover:underline">Kebijakan Privasi</a> yang berlaku
                        </label>
                    </div>

                    <div class="flex space-x-4">
                        <button type="submit" name="back" value="1"
                            class="flex-1 bg-gray-200 text-gray-700 py-3 rounded-lg font-semibold hover:bg-gray-300 transition">
                            <i class="fas fa-arrow-left mr-2"></i>Kembali
                        </button>
                        <button type="submit" name="register" value="1"
                            class="flex-1 bg-gradient-to-r from-green-600 to-blue-600 text-white py-3 rounded-lg font-semibold hover:from-green-700 hover:to-blue-700 transition shadow-lg">
                            <i class="fas fa-user-check mr-2"></i>Daftar Sekarang
                        </button>
                    </div>
                </form>

            <?php else: ?>
                <!-- Step 4: Success -->
                <div class="text-center py-8">
                    <div class="bg-green-100 w-24 h-24 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-check-circle text-green-600 text-5xl"></i>
                    </div>
                    <h2 class="text-3xl font-bold text-gray-800 mb-4">Registrasi Berhasil!</h2>
                    <p class="text-gray-600 mb-8">
                        Akun Anda telah berhasil dibuat. Silakan login untuk mulai menggunakan sistem pengaduan.
                    </p>
                    <a href="login.php"
                        class="inline-block bg-gradient-to-r from-green-600 to-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:from-green-700 hover:to-blue-700 transition shadow-lg">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login Sekarang
                    </a>
                </div>
            <?php endif; ?>

            <?php if ($step < 4): ?>
                <div class="mt-6 text-center">
                    <p class="text-gray-600">Sudah punya akun?</p>
                    <a href="login.php" class="text-green-600 hover:text-green-700 font-semibold">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login Sekarang
                    </a>
                </div>

                <!-- Prototype Notice -->
                <div class="mt-6 p-3 bg-yellow-50 rounded-lg border border-yellow-200">
                    <p class="text-xs text-yellow-800 text-center">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <strong>PROTOTYPE MODE:</strong> Password disimpan tanpa enkripsi untuk kemudahan testing
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Password validation
        document.getElementById('konfirm_password')?.addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const konfirm = this.value;
            const error = document.getElementById('password-error');

            if (konfirm && password !== konfirm) {
                error.classList.remove('hidden');
                this.classList.add('border-red-500');
            } else {
                error.classList.add('hidden');
                this.classList.remove('border-red-500');
            }
        });
    </script>
</body>
</html>
