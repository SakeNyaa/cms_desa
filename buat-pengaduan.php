<?php
require_once 'config.php';
checkRole(['warga']);

$success = '';
$error = '';

// Get Kategori
$kategoriList = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kategoriId = $_POST['kategori_id'] ?? '';
    $judul = $_POST['judul'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $lokasi = $_POST['lokasi'] ?? '';
    $prioritas = $_POST['prioritas'] ?? 'sedang';
    $foto = null;

    // Upload foto jika ada
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $uploadResult = uploadFile($_FILES['foto'], 'uploads/pengaduan/');
        if ($uploadResult['success']) {
            $foto = $uploadResult['filename'];
        } else {
            $error = $uploadResult['message'];
        }
    }

    if (!$error) {
        $stmt = $conn->prepare("INSERT INTO pengaduan (user_id, kategori_id, judul, deskripsi, lokasi, prioritas, foto) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisssss", $_SESSION['user_id'], $kategoriId, $judul, $deskripsi, $lokasi, $prioritas, $foto);

        if ($stmt->execute()) {
            $pengaduanId = $conn->insert_id;
            logActivity($_SESSION['user_id'], "Membuat pengaduan baru: $judul");

            // Notifikasi ke admin
            $adminQuery = $conn->query("SELECT id FROM users WHERE role IN ('admin', 'moderator')");
            while ($admin = $adminQuery->fetch_assoc()) {
                createNotification($admin['id'], 'Pengaduan Baru', "Pengaduan baru: $judul", $pengaduanId);
            }

            $success = 'Pengaduan berhasil dibuat!';
            // Reset form
            $_POST = [];
        } else {
            $error = 'Gagal membuat pengaduan!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pengaduan - <?= SITE_NAME ?></title>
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
            <div class="mb-6">
                <h1 class="text-3xl font-bold text-gray-800">
                    <i class="fas fa-plus-circle text-green-600 mr-2"></i>
                    Buat Pengaduan Baru
                </h1>
                <p class="text-gray-600 mt-2">Sampaikan keluhan atau aspirasi Anda kepada pemerintah desa</p>
            </div>

            <!-- Alert -->
            <?php if ($success): ?>
                <script>
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: '<?= $success ?>',
                        confirmButtonColor: '#10b981'
                    }).then(() => {
                        window.location.href = 'pengaduan-saya.php';
                    });
                </script>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <p><?= $error ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <div class="bg-white rounded-xl shadow-md p-8">
                <form method="POST" enctype="multipart/form-data" class="space-y-6">
                    <!-- Kategori -->
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-tags text-green-600 mr-2"></i>Kategori Pengaduan
                            <span class="text-red-500">*</span>
                        </label>
                        <select name="kategori_id" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            <option value="">-- Pilih Kategori --</option>
                            <?php while ($kat = $kategoriList->fetch_assoc()): ?>
                                <option value="<?= $kat['id'] ?>" <?= (isset($_POST['kategori_id']) && $_POST['kategori_id'] == $kat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($kat['nama_kategori']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Prioritas -->
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-exclamation-triangle text-green-600 mr-2"></i>Tingkat Prioritas
                        </label>
                        <div class="grid grid-cols-3 gap-4">
                            <label class="flex items-center justify-center p-4 border-2 rounded-lg cursor-pointer hover:bg-gray-50 transition
                                <?= (!isset($_POST['prioritas']) || $_POST['prioritas'] == 'rendah') ? 'border-gray-400 bg-gray-50' : 'border-gray-200' ?>">
                                <input type="radio" name="prioritas" value="rendah" class="mr-2" <?= (!isset($_POST['prioritas']) || $_POST['prioritas'] == 'rendah') ? 'checked' : '' ?>>
                                <span class="font-semibold">Rendah</span>
                            </label>
                            <label class="flex items-center justify-center p-4 border-2 rounded-lg cursor-pointer hover:bg-yellow-50 transition
                                <?= (isset($_POST['prioritas']) && $_POST['prioritas'] == 'sedang') ? 'border-yellow-400 bg-yellow-50' : 'border-gray-200' ?>">
                                <input type="radio" name="prioritas" value="sedang" class="mr-2" <?= (isset($_POST['prioritas']) && $_POST['prioritas'] == 'sedang') ? 'checked' : '' ?>>
                                <span class="font-semibold">Sedang</span>
                            </label>
                            <label class="flex items-center justify-center p-4 border-2 rounded-lg cursor-pointer hover:bg-red-50 transition
                                <?= (isset($_POST['prioritas']) && $_POST['prioritas'] == 'tinggi') ? 'border-red-400 bg-red-50' : 'border-gray-200' ?>">
                                <input type="radio" name="prioritas" value="tinggi" class="mr-2" <?= (isset($_POST['prioritas']) && $_POST['prioritas'] == 'tinggi') ? 'checked' : '' ?>>
                                <span class="font-semibold">Tinggi</span>
                            </label>
                        </div>
                    </div>

                    <!-- Judul -->
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-heading text-green-600 mr-2"></i>Judul Pengaduan
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="judul" required maxlength="200"
                            value="<?= htmlspecialchars($_POST['judul'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="Contoh: Jalan Rusak di RT 01 RW 03">
                    </div>

                    <!-- Lokasi -->
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-map-marker-alt text-green-600 mr-2"></i>Lokasi Kejadian
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="lokasi" required maxlength="200"
                            value="<?= htmlspecialchars($_POST['lokasi'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="Contoh: RT 01 RW 03, Desa Sukamaju">
                    </div>

                    <!-- Deskripsi -->
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-align-left text-green-600 mr-2"></i>Deskripsi Detail
                            <span class="text-red-500">*</span>
                        </label>
                        <textarea name="deskripsi" required rows="6"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                            placeholder="Jelaskan masalah secara detail..."><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
                        <p class="text-sm text-gray-500 mt-2">
                            <i class="fas fa-info-circle mr-1"></i>
                            Jelaskan masalah dengan detail agar dapat ditangani dengan baik
                        </p>
                    </div>

                    <!-- Foto -->
                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">
                            <i class="fas fa-camera text-green-600 mr-2"></i>Foto Pendukung (Opsional)
                        </label>
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center hover:border-green-500 transition">
                            <input type="file" name="foto" id="foto" accept="image/*" class="hidden" onchange="previewImage(this)">
                            <label for="foto" class="cursor-pointer">
                                <div id="preview" class="mb-4">
                                    <i class="fas fa-cloud-upload-alt text-gray-400 text-5xl mb-3"></i>
                                    <p class="text-gray-600">Klik untuk upload foto</p>
                                    <p class="text-sm text-gray-500 mt-2">Format: JPG, PNG, GIF (Max: 5MB)</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Buttons -->
                    <div class="flex items-center space-x-4 pt-4">
                        <button type="submit"
                            class="flex-1 bg-gradient-to-r from-green-600 to-blue-600 text-white py-3 px-6 rounded-lg font-semibold hover:from-green-700 hover:to-blue-700 transition duration-300 shadow-lg">
                            <i class="fas fa-paper-plane mr-2"></i>Kirim Pengaduan
                        </button>
                        <a href="dashboard.php"
                            class="flex-1 bg-gray-200 text-gray-700 py-3 px-6 rounded-lg font-semibold hover:bg-gray-300 transition text-center">
                            <i class="fas fa-times mr-2"></i>Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <img src="${e.target.result}" class="max-w-full max-h-64 mx-auto rounded-lg shadow-md mb-2">
                        <p class="text-sm text-green-600"><i class="fas fa-check-circle mr-1"></i>Foto berhasil dipilih</p>
                    `;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
