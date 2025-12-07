<?php
require_once 'config.php';
checkRole(['admin', 'moderator']);

// Filter
$filterStatus = $_GET['status'] ?? '';
$filterKategori = $_GET['kategori'] ?? '';
$search = $_GET['search'] ?? '';

// Build Query
$query = "SELECT p.*, k.nama_kategori, k.icon, u.nama as nama_pelapor, u.telp
          FROM pengaduan p
          JOIN kategori k ON p.kategori_id = k.id
          JOIN users u ON p.user_id = u.id
          WHERE 1=1";

$params = [];
$types = '';

if ($filterStatus) {
    $query .= " AND p.status = ?";
    $params[] = $filterStatus;
    $types .= 's';
}

if ($filterKategori) {
    $query .= " AND p.kategori_id = ?";
    $params[] = $filterKategori;
    $types .= 'i';
}

if ($search) {
    $query .= " AND (p.judul LIKE ? OR p.deskripsi LIKE ? OR u.nama LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'sss';
}

$query .= " ORDER BY p.tanggal_lapor DESC";

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$pengaduanList = $stmt->get_result();

// Get Kategori untuk filter
$kategoriList = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori");

// Update Status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $pengaduanId = $_POST['pengaduan_id'];
    $newStatus = $_POST['status'];
    $tanggapan = $_POST['tanggapan'] ?? '';
    $catatanAdmin = $_POST['catatan_admin'] ?? '';

    $updateQuery = "UPDATE pengaduan SET status = ?, tanggapan = ?, catatan_admin = ?, admin_id = ?";

    if ($newStatus == 'diproses') {
        $updateQuery .= ", tanggal_proses = NOW()";
    } elseif ($newStatus == 'selesai') {
        $updateQuery .= ", tanggal_selesai = NOW()";
    }

    $updateQuery .= " WHERE id = ?";

    $stmtUpdate = $conn->prepare($updateQuery);
    $stmtUpdate->bind_param("sssii", $newStatus, $tanggapan, $catatanAdmin, $_SESSION['user_id'], $pengaduanId);

    if ($stmtUpdate->execute()) {
        // Get pengaduan details
        $pengaduanData = $conn->query("SELECT * FROM pengaduan WHERE id = $pengaduanId")->fetch_assoc();

        // Notifikasi ke pelapor
        createNotification($pengaduanData['user_id'], 'Update Status Pengaduan', "Pengaduan Anda '$pengaduanData[judul]' telah diupdate menjadi: $newStatus", $pengaduanId);

        logActivity($_SESSION['user_id'], "Mengupdate status pengaduan #$pengaduanId menjadi $newStatus");

        echo "<script>alert('Status berhasil diupdate!'); window.location.href='pengaduan.php';</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengaduan - <?= SITE_NAME ?></title>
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
                    <i class="fas fa-inbox text-green-600 mr-2"></i>
                    Kelola Pengaduan
                </h1>
                <p class="text-gray-600 mt-2">Tinjau dan tanggapi pengaduan dari masyarakat</p>
            </div>

            <!-- Filter & Search -->
            <div class="bg-white rounded-xl shadow-md p-6 mb-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            <option value="">Semua Status</option>
                            <option value="menunggu" <?= $filterStatus == 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                            <option value="diproses" <?= $filterStatus == 'diproses' ? 'selected' : '' ?>>Diproses</option>
                            <option value="selesai" <?= $filterStatus == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                            <option value="ditolak" <?= $filterStatus == 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Kategori</label>
                        <select name="kategori" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                            <option value="">Semua Kategori</option>
                            <?php
                            $kategoriList->data_seek(0);
                            while ($kat = $kategoriList->fetch_assoc()):
                            ?>
                                <option value="<?= $kat['id'] ?>" <?= $filterKategori == $kat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($kat['nama_kategori']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Pencarian</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                            placeholder="Cari pengaduan...">
                    </div>

                    <div class="flex items-end space-x-2">
                        <button type="submit" class="flex-1 bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-search mr-2"></i>Filter
                        </button>
                        <a href="pengaduan.php" class="bg-gray-200 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-300 transition">
                            <i class="fas fa-redo"></i>
                        </a>
                    </div>
                </form>
            </div>

            <!-- Pengaduan List -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gradient-to-r from-green-600 to-blue-600 text-white">
                            <tr>
                                <th class="px-4 py-4 text-left text-sm font-semibold">ID</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Kategori</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Judul</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Pelapor</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Tanggal</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Prioritas</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Status</th>
                                <th class="px-4 py-4 text-left text-sm font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if ($pengaduanList->num_rows > 0): ?>
                                <?php while ($row = $pengaduanList->fetch_assoc()): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-4 text-sm font-semibold">#<?= $row['id'] ?></td>
                                        <td class="px-4 py-4">
                                            <span class="inline-flex items-center">
                                                <i class="fas <?= $row['icon'] ?> text-green-600 mr-2"></i>
                                                <span class="text-sm"><?= htmlspecialchars($row['nama_kategori']) ?></span>
                                            </span>
                                        </td>
                                        <td class="px-4 py-4">
                                            <p class="font-semibold text-gray-900"><?= htmlspecialchars($row['judul']) ?></p>
                                            <p class="text-xs text-gray-500"><?= htmlspecialchars(substr($row['deskripsi'], 0, 60)) ?>...</p>
                                            <?php if ($row['lokasi']): ?>
                                                <p class="text-xs text-gray-600 mt-1">
                                                    <i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($row['lokasi']) ?>
                                                </p>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-4">
                                            <p class="text-sm font-medium"><?= htmlspecialchars($row['nama_pelapor']) ?></p>
                                            <p class="text-xs text-gray-500"><?= htmlspecialchars($row['telp']) ?></p>
                                        </td>
                                        <td class="px-4 py-4 text-sm text-gray-600"><?= formatTanggal($row['tanggal_lapor']) ?></td>
                                        <td class="px-4 py-4"><?= getPrioritasBadge($row['prioritas']) ?></td>
                                        <td class="px-4 py-4"><?= getStatusBadge($row['status']) ?></td>
                                        <td class="px-4 py-4">
                                            <button onclick="showDetail(<?= htmlspecialchars(json_encode($row)) ?>)"
                                                class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 transition text-sm">
                                                <i class="fas fa-eye mr-1"></i>Detail
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                        <i class="fas fa-inbox text-4xl mb-2"></i>
                                        <p>Tidak ada pengaduan ditemukan</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail -->
    <div id="detailModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-gradient-to-r from-green-600 to-blue-600 text-white p-6 rounded-t-2xl">
                <div class="flex items-center justify-between">
                    <h2 class="text-2xl font-bold">
                        <i class="fas fa-file-alt mr-2"></i>Detail Pengaduan
                    </h2>
                    <button onclick="closeModal()" class="text-white hover:text-gray-200">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>

            <div id="modalContent" class="p-6">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        function showDetail(data) {
            const modal = document.getElementById('detailModal');
            const content = document.getElementById('modalContent');

            let fotoHtml = '';
            if (data.foto) {
                fotoHtml = `
                    <div class="mb-6">
                        <label class="block text-gray-700 font-semibold mb-2">Foto Pendukung:</label>
                        <img src="uploads/pengaduan/${data.foto}" class="max-w-full rounded-lg shadow-md" alt="Foto">
                    </div>
                `;
            }

            content.innerHTML = `
                <div class="space-y-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-600 text-sm mb-1">ID Pengaduan</label>
                            <p class="font-semibold text-lg">#${data.id}</p>
                        </div>
                        <div>
                            <label class="block text-gray-600 text-sm mb-1">Status</label>
                            <div>${getStatusBadge(data.status)}</div>
                        </div>
                        <div>
                            <label class="block text-gray-600 text-sm mb-1">Kategori</label>
                            <p class="font-semibold"><i class="fas ${data.icon} text-green-600 mr-2"></i>${data.nama_kategori}</p>
                        </div>
                        <div>
                            <label class="block text-gray-600 text-sm mb-1">Prioritas</label>
                            <div>${getPrioritasBadge(data.prioritas)}</div>
                        </div>
                        <div>
                            <label class="block text-gray-600 text-sm mb-1">Pelapor</label>
                            <p class="font-semibold">${data.nama_pelapor}</p>
                            <p class="text-sm text-gray-600">${data.telp}</p>
                        </div>
                        <div>
                            <label class="block text-gray-600 text-sm mb-1">Tanggal Lapor</label>
                            <p class="font-semibold">${formatDate(data.tanggal_lapor)}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">Lokasi:</label>
                        <p class="text-gray-800"><i class="fas fa-map-marker-alt text-red-500 mr-2"></i>${data.lokasi}</p>
                    </div>

                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">Judul:</label>
                        <p class="text-gray-800 text-lg font-medium">${data.judul}</p>
                    </div>

                    <div>
                        <label class="block text-gray-700 font-semibold mb-2">Deskripsi:</label>
                        <p class="text-gray-700 leading-relaxed">${data.deskripsi}</p>
                    </div>

                    ${fotoHtml}

                    ${data.tanggapan ? `
                        <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded">
                            <label class="block text-green-800 font-semibold mb-2">Tanggapan Admin:</label>
                            <p class="text-gray-700">${data.tanggapan}</p>
                        </div>
                    ` : ''}

                    <form method="POST" class="space-y-4 border-t pt-6">
                        <input type="hidden" name="pengaduan_id" value="${data.id}">
                        <input type="hidden" name="update_status" value="1">

                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Update Status:</label>
                            <select name="status" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                                <option value="menunggu" ${data.status == 'menunggu' ? 'selected' : ''}>Menunggu</option>
                                <option value="diproses" ${data.status == 'diproses' ? 'selected' : ''}>Diproses</option>
                                <option value="selesai" ${data.status == 'selesai' ? 'selected' : ''}>Selesai</option>
                                <option value="ditolak" ${data.status == 'ditolak' ? 'selected' : ''}>Ditolak</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Tanggapan:</label>
                            <textarea name="tanggapan" rows="4" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                placeholder="Berikan tanggapan untuk warga...">${data.tanggapan || ''}</textarea>
                        </div>

                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Catatan Internal (tidak terlihat oleh warga):</label>
                            <textarea name="catatan_admin" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                placeholder="Catatan untuk admin lain...">${data.catatan_admin || ''}</textarea>
                        </div>

                        <button type="submit" class="w-full bg-gradient-to-r from-green-600 to-blue-600 text-white py-3 rounded-lg font-semibold hover:from-green-700 hover:to-blue-700 transition">
                            <i class="fas fa-save mr-2"></i>Simpan Perubahan
                        </button>
                    </form>
                </div>
            `;

            modal.classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('detailModal').classList.add('hidden');
        }

        function getStatusBadge(status) {
            const badges = {
                'menunggu': '<span class="px-3 py-1 text-xs font-semibold text-yellow-800 bg-yellow-100 rounded-full">Menunggu</span>',
                'diproses': '<span class="px-3 py-1 text-xs font-semibold text-blue-800 bg-blue-100 rounded-full">Diproses</span>',
                'selesai': '<span class="px-3 py-1 text-xs font-semibold text-green-800 bg-green-100 rounded-full">Selesai</span>',
                'ditolak': '<span class="px-3 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">Ditolak</span>'
            };
            return badges[status] || status;
        }

        function getPrioritasBadge(prioritas) {
            const badges = {
                'rendah': '<span class="px-3 py-1 text-xs font-semibold text-gray-800 bg-gray-100 rounded-full">Rendah</span>',
                'sedang': '<span class="px-3 py-1 text-xs font-semibold text-yellow-800 bg-yellow-100 rounded-full">Sedang</span>',
                'tinggi': '<span class="px-3 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">Tinggi</span>'
            };
            return badges[prioritas] || prioritas;
        }

        function formatDate(dateStr) {
            const date = new Date(dateStr);
            const options = { year: 'numeric', month: 'long', day: 'numeric' };
            return date.toLocaleDateString('id-ID', options);
        }
    </script>
</body>
</html>
