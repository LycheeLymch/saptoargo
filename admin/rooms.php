<?php
require_once '../config/database.php';
requireLogin();

$pageTitle = 'Kelola Kamar';

$conn = getDBConnection();

// Handle room deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $roomId = (int)$_GET['delete'];

    try {
        // Check if room has active bookings
        $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings WHERE room_id = ? AND status IN ('pending', 'confirmed')");
        $checkStmt->bind_param("i", $roomId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $activeBookings = $result->fetch_assoc()['count'];

        if ($activeBookings > 0) {
            $error = "Tidak dapat menghapus kamar karena masih ada pemesanan aktif.";
        } else {
            // Delete room image if exists
            $imgStmt = $conn->prepare("SELECT image FROM rooms WHERE id = ?");
            $imgStmt->bind_param("i", $roomId);
            $imgStmt->execute();
            $room = $imgStmt->get_result()->fetch_assoc();

            if ($room && $room['image'] && file_exists('../' . $room['image'])) {
                unlink('../' . $room['image']);
            }

            // Delete room
            $deleteStmt = $conn->prepare("DELETE FROM rooms WHERE id = ?");
            $deleteStmt->bind_param("i", $roomId);
            $deleteStmt->execute();

            $success = "Kamar berhasil dihapus.";
        }
    } catch (Exception $e) {
        $error = "Error menghapus kamar: " . $e->getMessage();
    }
}

// Get filter parameters
$typeFilter = isset($_GET['type']) ? $_GET['type'] : 'all';
$availabilityFilter = isset($_GET['availability']) ? $_GET['availability'] : 'all';
$searchTerm = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$whereConditions = [];
$params = [];
$types = '';

if ($typeFilter !== 'all') {
    $whereConditions[] = "type = ?";
    $params[] = $typeFilter;
    $types .= 's';
}

if ($availabilityFilter !== 'all') {
    $whereConditions[] = "available = ?";
    $params[] = $availabilityFilter;
    $types .= 'i';
}

if (!empty($searchTerm)) {
    $whereConditions[] = "name LIKE ?";
    $searchParam = "%$searchTerm%";
    $params[] = $searchParam;
    $types .= 's';
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get rooms
try {
    $query = "SELECT * FROM rooms $whereClause ORDER BY name";
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Get room types for filter
    $roomTypes = $conn->query("SELECT DISTINCT type FROM rooms ORDER BY type")->fetch_all(MYSQLI_ASSOC);

    // Get statistics
    $statsQuery = "SELECT
                      COUNT(*) as total,
                      SUM(CASE WHEN available = 1 THEN 1 ELSE 0 END) as available,
                      SUM(CASE WHEN available = 0 THEN 1 ELSE 0 END) as occupied
                   FROM rooms";
    $stats = $conn->query($statsQuery)->fetch_assoc();

} catch (Exception $e) {
    $error = "Error loading rooms: " . $e->getMessage();
    $rooms = [];
}

$conn->close();

// Prepare content
$content = '
<div class="fade-in">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Kelola Kamar</h1>
            <p class="text-gray-600 mt-1">Kelola inventaris kamar homestay</p>
        </div>
        <div class="flex gap-3">
            <a href="add_room.php" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                Tambah Kamar
            </a>
            <button onclick="exportRooms()" class="btn btn-success">
                <i class="fas fa-download"></i>
                Export Excel
            </button>
        </div>
    </div>';

if (isset($error)) {
    $content .= '
    <div class="alert alert-error mb-6">
        <i class="fas fa-exclamation-triangle"></i>
        ' . $error . '
    </div>';
}

if (isset($success)) {
    $content .= '
    <div class="alert alert-success mb-6">
        <i class="fas fa-check-circle"></i>
        ' . $success . '
    </div>';
}

$content .= '
    <!-- Statistics Cards -->
    <div class="stats-grid mb-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6, #1d4ed8);">
                <i class="fas fa-bed text-white"></i>
            </div>
            <div class="stat-value">' . number_format($stats['total'] ?? 0) . '</div>
            <div class="stat-label">Total Kamar</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                <i class="fas fa-check-circle text-white"></i>
            </div>
            <div class="stat-value">' . number_format($stats['available'] ?? 0) . '</div>
            <div class="stat-label">Tersedia</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444, #dc2626);">
                <i class="fas fa-times-circle text-white"></i>
            </div>
            <div class="stat-value">' . number_format($stats['occupied'] ?? 0) . '</div>
            <div class="stat-label">Terisi</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                <i class="fas fa-percentage text-white"></i>
            </div>
            <div class="stat-value">' . number_format((($stats['available'] ?? 0) / max($stats['total'] ?? 1, 1)) * 100, 1) . '%</div>
            <div class="stat-label">Tingkat Hunian</div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-6">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-filter text-blue-600"></i>
                Filter Kamar
            </h2>
        </div>
        <div class="card-body">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="form-label">Cari</label>
                    <input type="text" name="search" class="form-input" placeholder="Nama kamar..." value="' . htmlspecialchars($searchTerm) . '">
                </div>
                <div>
                    <label class="form-label">Tipe</label>
                    <select name="type" class="form-select">
                        <option value="all">Semua Tipe</option>';

foreach ($roomTypes as $type) {
    $selected = $typeFilter === $type['type'] ? 'selected' : '';
    $content .= '<option value="' . $type['type'] . '" ' . $selected . '>' . htmlspecialchars($type['type']) . '</option>';
}

$content .= '
                    </select>
                </div>
                <div>
                    <label class="form-label">Ketersediaan</label>
                    <select name="availability" class="form-select">
                        <option value="all">Semua</option>
                        <option value="1" ' . ($availabilityFilter === '1' ? 'selected' : '') . '>Tersedia</option>
                        <option value="0" ' . ($availabilityFilter === '0' ? 'selected' : '') . '>Terisi</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                        Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Rooms Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">';

if (!empty($rooms)) {
    foreach ($rooms as $room) {
        $statusBadge = $room['available']
            ? '<span class="badge badge-success">Tersedia</span>'
            : '<span class="badge badge-danger">Terisi</span>';

        $content .= '
        <div class="card">
            <div class="relative">
                <img src="../' . htmlspecialchars($room['image'] ?? 'assets/images/rooms/default.jpg') . '"
                     alt="' . htmlspecialchars($room['name']) . '"
                     class="w-full h-48 object-cover rounded-t-lg">
                <div class="absolute top-4 right-4">
                    ' . $statusBadge . '
                </div>
            </div>
            <div class="card-body">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h3 class="font-bold text-lg text-gray-800">' . htmlspecialchars($room['name']) . '</h3>
                        <p class="text-sm text-gray-600">' . htmlspecialchars($room['type']) . '</p>
                    </div>
                    <div class="text-right">
                        <div class="text-lg font-bold text-green-600">Rp ' . number_format($room['price']) . '</div>
                        <div class="text-sm text-gray-600">per malam</div>
                    </div>
                </div>

                <p class="text-gray-600 text-sm mb-4 line-clamp-2">
                    ' . htmlspecialchars($room['description'] ?? 'Deskripsi tidak tersedia') . '
                </p>

                <div class="grid grid-cols-2 gap-4 mb-4 text-sm">
                    <div>
                        <i class="fas fa-users text-gray-400 mr-2"></i>
                        Kapasitas: ' . $room['capacity'] . ' orang
                    </div>
                    <div>
                        <i class="fas fa-ruler-combined text-gray-400 mr-2"></i>
                        Luas: ' . ($room['size'] ?? 'N/A') . ' m²
                    </div>
                    <div>
                        <i class="fas fa-bed text-gray-400 mr-2"></i>
                        Kasur: ' . ($room['bed_type'] ?? 'N/A') . '
                    </div>
                    <div>
                        <i class="fas fa-tag text-gray-400 mr-2"></i>
                        Tipe: ' . htmlspecialchars($room['type']) . '
                    </div>
                </div>

                <div class="flex gap-2">
                    <a href="edit_room.php?id=' . $room['id'] . '" class="btn btn-primary btn-sm flex-1">
                        <i class="fas fa-edit"></i>
                        Edit
                    </a>
                    <a href="toggle_room.php?id=' . $room['id'] . '"
                       class="btn ' . ($room['available'] ? 'btn-warning' : 'btn-success') . ' btn-sm flex-1"
                       onclick="return confirm(\'Ubah status ketersediaan kamar?\')">
                        <i class="fas ' . ($room['available'] ? 'fa-pause' : 'fa-play') . '"></i>
                        ' . ($room['available'] ? 'Nonaktifkan' : 'Aktifkan') . '
                    </a>
                    <a href="?delete=' . $room['id'] . '"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm(\'Hapus kamar ini? Tindakan tidak dapat dibatalkan.\')">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
        </div>';
    }
} else {
    $content .= '
        <div class="col-span-full text-center py-12">
            <i class="fas fa-bed text-6xl text-gray-300 mb-4"></i>
            <h3 class="text-xl font-semibold text-gray-600 mb-2">Tidak ada kamar ditemukan</h3>
            <p class="text-gray-500 mb-6">Tambahkan kamar pertama Anda atau sesuaikan filter pencarian</p>
            <a href="add_room.php" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                Tambah Kamar
            </a>
        </div>';
}

$content .= '
    </div>
</div>';

// Room data for export
$exportData = json_encode($rooms);
?>

<?php require_once 'includes/header.php'; ?>

<script>
// Export rooms to Excel
function exportRooms() {
    const data = <?php echo $exportData; ?>;

    if (data.length === 0) {
        alert('Tidak ada data untuk diekspor');
        return;
    }

    const exportData = data.map(room => ({
        'Nama': room.name,
        'Tipe': room.type,
        'Harga': room.price,
        'Kapasitas': room.capacity,
        'Luas': room.size || 'N/A',
        'Status': room.available ? 'Tersedia' : 'Terisi',
        'Deskripsi': room.description || ''
    }));

    const ws = XLSX.utils.json_to_sheet(exportData);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Kamar');

    const date = new Date().toISOString().split('T')[0];
    XLSX.writeFile(wb, `Kamar_SaptoArgo_${date}.xlsx`);
}
</script>

<?php require_once 'includes/footer.php'; ?>
