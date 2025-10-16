<?php
require_once '../config/database.php';
requireLogin();

$pageTitle = 'Kelola Pemesanan';

$conn = getDBConnection();

// Handle booking status update
if (isset($_GET['update_status']) && isset($_GET['booking_id'])) {
    $bookingId = (int)$_GET['booking_id'];
    $newStatus = $_GET['update_status'];

    try {
        $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $newStatus, $bookingId);

        if ($stmt->execute()) {
        } else {
            $success = "Status pemesanan berhasil diperbarui.";
            $error = "Gagal memperbarui status pemesanan.";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get filter parameters
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';
$dateFilter = isset($_GET['date']) ? $_GET['date'] : '';
$searchTerm = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$whereConditions = [];
$params = [];
$types = '';

if ($statusFilter !== 'all') {
    $whereConditions[] = "b.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

if (!empty($dateFilter)) {
    $whereConditions[] = "DATE(b.created_at) = ?";
    $params[] = $dateFilter;
    $types .= 's';
}

if (!empty($searchTerm)) {
    $whereConditions[] = "(r.name LIKE ? OR u.username LIKE ? OR b.id LIKE ?)";
    $searchParam = "%$searchTerm%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'sss';
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get bookings
try {
    $query = "SELECT b.*, r.name as room_name, r.image as room_image, u.username as guest_name, u.email as guest_email
              FROM bookings b
              JOIN rooms r ON b.room_id = r.id
              LEFT JOIN users u ON b.user_id = u.id
              $whereClause
              ORDER BY b.created_at DESC";

    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Get statistics
    $statsQuery = "SELECT
                      COUNT(*) as total,
                      SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                      SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                      SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                      SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                   FROM bookings";
    $stats = $conn->query($statsQuery)->fetch_assoc();

} catch (Exception $e) {
    $error = "Error loading bookings: " . $e->getMessage();
    $bookings = [];
}

$conn->close();

// Prepare content
$content = '
<div class="fade-in">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Kelola Pemesanan</h1>
            <p class="text-gray-600 mt-1">Pantau dan kelola semua pemesanan homestay</p>
        </div>
        <div class="flex gap-3">
            <button onclick="exportBookings()" class="btn btn-success" title="Export semua data ke Excel (fallback ke CSV jika diperlukan)">
                <i class="fas fa-download"></i>
                Export Excel
            </button>
            <button onclick="exportBookingsWithFilter()" class="btn btn-primary" title="Export data dengan filter aktif ke Excel">
                <i class="fas fa-filter"></i>
                Export dengan Filter
            </button>
            <button onclick="testXLSXLibrary()" class="btn btn-secondary btn-sm" title="Test apakah library Excel tersedia">
                <i class="fas fa-vial"></i>
                Test Library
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
                <i class="fas fa-calendar-check text-white"></i>
            </div>
            <div class="stat-value">' . number_format($stats['total']) . '</div>
            <div class="stat-label">Total Pemesanan</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                <i class="fas fa-clock text-white"></i>
            </div>
            <div class="stat-value">' . number_format($stats['pending'] ?? 0) . '</div>
            <div class="stat-label">Menunggu Konfirmasi</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                <i class="fas fa-check-circle text-white"></i>
            </div>
            <div class="stat-value">' . number_format($stats['confirmed'] ?? 0) . '</div>
            <div class="stat-label">Dikonfirmasi</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #059669, #047857);">
                <i class="fas fa-flag-checkered text-white"></i>
            </div>
            <div class="stat-value">' . number_format($stats['completed'] ?? 0) . '</div>
            <div class="stat-label">Selesai</div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-6">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-filter text-blue-600"></i>
                Filter Pemesanan
            </h2>
        </div>
        <div class="card-body">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="form-label">Cari</label>
                    <input type="text" name="search" class="form-input" placeholder="ID, kamar, atau tamu..." value="' . htmlspecialchars($searchTerm) . '">
                </div>
                <div>
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="all">Semua Status</option>
                        <option value="pending" ' . ($statusFilter === 'pending' ? 'selected' : '') . '>Menunggu</option>
                        <option value="confirmed" ' . ($statusFilter === 'confirmed' ? 'selected' : '') . '>Dikonfirmasi</option>
                        <option value="completed" ' . ($statusFilter === 'completed' ? 'selected' : '') . '>Selesai</option>
                        <option value="cancelled" ' . ($statusFilter === 'cancelled' ? 'selected' : '') . '>Dibatalkan</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="date" class="form-input" value="' . htmlspecialchars($dateFilter) . '">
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

    <!-- Bookings Table -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-list text-blue-600"></i>
                Daftar Pemesanan
            </h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Kamar</th>
                            <th>Tamu</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Tanggal Pesan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>';

if (!empty($bookings)) {
    foreach ($bookings as $booking) {
        $statusClass = [
            'pending' => 'badge-warning',
            'confirmed' => 'badge-info',
            'completed' => 'badge-success',
            'cancelled' => 'badge-danger'
        ][$booking['status']] ?? 'badge-info';

        $statusText = [
            'pending' => 'Menunggu',
            'confirmed' => 'Dikonfirmasi',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan'
        ][$booking['status']] ?? $booking['status'];

        $content .= '
                        <tr>
                            <td class="font-semibold">#' . $booking['id'] . '</td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="../' . htmlspecialchars($booking['room_image'] ?? 'assets/images/rooms/default.jpg') . '"
                                         alt="' . htmlspecialchars($booking['room_name']) . '"
                                         class="w-12 h-12 object-cover rounded-lg">
                                    <div>
                                        <div class="font-semibold">' . htmlspecialchars($booking['room_name']) . '</div>
                                        <div class="text-sm text-gray-600">Kamar</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div class="font-semibold">' . htmlspecialchars($booking['guest_name'] ?? 'Tamu') . '</div>
                                    <div class="text-sm text-gray-600">' . htmlspecialchars($booking['guest_email'] ?? '') . '</div>
                                </div>
                            </td>
                            <td>' . formatDate($booking['check_in']) . '</td>
                            <td>' . formatDate($booking['check_out']) . '</td>
                            <td class="font-semibold text-green-600">Rp ' . number_format($booking['total_price']) . '</td>
                            <td><span class="badge ' . $statusClass . '">' . $statusText . '</span></td>
                            <td>' . formatDate($booking['created_at']) . '</td>
                            <td class="text-center">
                                <div class="flex gap-2 justify-center">';

        if ($booking['status'] === 'pending') {
            $content .= '
                                    <a href="update_booking_status.php?booking_id=' . $booking['id'] . '&status=confirmed"
                                       class="btn btn-success btn-sm"
                                       onclick="return confirm(\'Konfirmasi pemesanan ini?\')">
                                        <i class="fas fa-check"></i>
                                        Konfirmasi
                                    </a>';
        }

        if ($booking['status'] === 'confirmed') {
            $content .= '
                                    <a href="update_booking_status.php?booking_id=' . $booking['id'] . '&status=completed"
                                       class="btn btn-primary btn-sm"
                                       onclick="return confirm(\'Tandai pemesanan sebagai selesai?\')">
                                        <i class="fas fa-flag-checkered"></i>
                                        Selesai
                                    </a>';
        }

        $content .= '
                                    <a href="booking_detail.php?id=' . $booking['id'] . '" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-eye"></i>
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>';
    }
} else {
    $content .= '
                        <tr>
                            <td colspan="9" class="text-center py-8 text-gray-500">
                                <i class="fas fa-calendar-alt text-4xl mb-4"></i>
                                <p>Tidak ada pemesanan ditemukan</p>
                            </td>
                        </tr>';
}

$content .= '
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>';

// Booking data for export
$exportData = json_encode($bookings);
$filterParams = json_encode([
    'status' => $statusFilter,
    'date' => $dateFilter,
    'search' => $searchTerm,
    'total' => count($bookings)
]);
?>

<?php require_once 'includes/header.php'; ?>

<script>
// Export functions
function checkXLSXAvailability() {
    return new Promise((resolve) => {
        // Cek jika XLSX sudah tersedia
        if (typeof XLSX !== 'undefined') {
            console.log('XLSX library berhasil dimuat');
            resolve(true);
            return;
        }

        console.log('Menunggu library XLSX dimuat...');

        // Tunggu hingga 3 detik untuk library load
        let attempts = 0;
        const checkInterval = setInterval(() => {
            attempts++;
            if (typeof XLSX !== 'undefined') {
                clearInterval(checkInterval);
                resolve(true);
            } else if (attempts >= 30) { // 3 detik = 30 * 100ms
                clearInterval(checkInterval);
                resolve(false);
            }
        }, 100);
    });
}

function exportToCSV(data, filename) {
    const headers = [
        'No', 'ID Pemesanan', 'Nama Kamar', 'Nama Tamu', 'Email Tamu', 'Nomor Telepon',
        'Check-in', 'Check-out', 'Jumlah Malam', 'Total Harga (Rp)', 'Status',
        'Tanggal Pemesanan', 'Catatan'
    ];

    const csvContent = [
        headers.join(','),
        ...data.map((row, index) => [
            index + 1,
            row['ID Pemesanan'],
            `"${row['Nama Kamar']}"`,
            `"${row['Nama Tamu']}"`,
            `"${row['Email Tamu']}"`,
            `"${row['Nomor Telepon']}"`,
            row['Check-in'],
            row['Check-out'],
            row['Jumlah Malam'],
            row['Total Harga (Rp)'],
            `"${row['Status']}"`,
            row['Tanggal Pemesanan'],
            `"${row['Catatan']}"`
        ].join(','))
    ].join('\n');

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', filename.replace('.xlsx', '.csv'));
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}

function showLoading(message = 'Mempersiapkan export...') {
    const loading = document.createElement('div');
    loading.id = 'exportLoading';
    loading.innerHTML = `
        <div style="
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        ">
            <div style="
                background: white;
                padding: 2rem;
                border-radius: 12px;
                text-align: center;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
                position: relative;
            ">
                <button onclick="forceHideLoading()" style="
                    position: absolute;
                    top: 0.5rem;
                    right: 0.5rem;
                    background: #ef4444;
                    color: white;
                    border: none;
                    border-radius: 50%;
                    width: 24px;
                    height: 24px;
                    font-size: 12px;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                " title="Force Close Loading">×</button>
                <div class="spinner" style="margin: 0 auto 1rem;"></div>
                <p style="margin: 0; color: #4b5563; font-weight: 500;">${message}</p>
                <p style="margin: 0.5rem 0 0 0; font-size: 0.75rem; color: #6b7280;">Klik × jika loading tidak hilang</p>
            </div>
        </div>
    `;
    document.body.appendChild(loading);

    // Auto-hide setelah 5 detik sebagai ultimate fallback
    setTimeout(() => {
        if (document.getElementById('exportLoading')) {
            forceHideLoading();
        }
    }, 5000);
}

function hideLoading() {
    const loading = document.getElementById('exportLoading');
    if (loading) {
        loading.remove();
    }
}

// Force hide loading dengan manual intervention
function forceHideLoading() {
    hideLoading();
    if (window.currentExportFileName) {
        alert(`Data berhasil diekspor ke ${window.currentExportFileName}`);
        window.currentExportFileName = null;
    }
}

// Force hide loading dengan manual intervention
function forceHideLoading() {
    hideLoading();
    if (window.currentExportFileName) {
        alert(`Data berhasil diekspor ke ${window.currentExportFileName}`);
        window.currentExportFileName = null;
    }
}

// Alternative method untuk hide loading ketika window mendapat focus kembali (setelah download)
function setupDownloadDetection() {
    window.addEventListener('focus', function() {
        // Ketika window mendapat focus kembali setelah download dialog
        setTimeout(() => {
            if (window.currentExportFileName) {
                hideLoading();
                setTimeout(() => {
                    alert(`Data berhasil diekspor ke ${window.currentExportFileName}`);
                    window.currentExportFileName = null;
                }, 200);
            }
        }, 1000);
    });
}

// Enhanced download detection dengan multiple methods
document.addEventListener('DOMContentLoaded', function() {
    // Polling method untuk cek loading setiap 500ms
    setInterval(() => {
        if (window.currentExportFileName && !document.getElementById('exportLoading')) {
            // Loading sudah hilang tapi masih ada currentExportFileName
            setTimeout(() => {
                if (window.currentExportFileName) {
                    alert(`Data berhasil diekspor ke ${window.currentExportFileName}`);
                    window.currentExportFileName = null;
                }
            }, 1000);
        }
    }, 500);

    // Track kapan export dimulai untuk detection yang lebih akurat
    const originalExportBookings = exportBookings;
    const originalExportBookingsWithFilter = exportBookingsWithFilter;

    window.exportBookings = function() {
        // Reset state sebelum export baru
        window.currentExportFileName = null;
        return originalExportBookings.apply(this, arguments);
    };

    window.exportBookingsWithFilter = function() {
        // Reset state sebelum export baru
        window.currentExportFileName = null;
        return originalExportBookingsWithFilter.apply(this, arguments);
    };
});

async function testXLSXLibrary() {
    const xlsxAvailable = await checkXLSXAvailability();

    if (xlsxAvailable) {
        alert('✓ Library XLSX berhasil dimuat dan siap digunakan untuk export Excel');
        console.log('XLSX Version:', XLSX.version);
    } else {
        alert('✗ Library XLSX tidak tersedia. Export akan menggunakan format CSV sebagai alternatif.\n\nTips:\n1. Refresh halaman\n2. Periksa koneksi internet\n3. Coba lagi dalam beberapa saat');
    }
}

function formatDateForExcel(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatCurrencyForExcel(amount) {
    return parseInt(amount || 0);
}

function formatStatusForExcel(status) {
    const statusMap = {
        'pending': 'Menunggu Konfirmasi',
        'confirmed': 'Dikonfirmasi',
        'completed': 'Selesai',
        'cancelled': 'Dibatalkan'
    };
    return statusMap[status] || status;
}

// Export semua data bookings
async function exportBookings() {
    const data = <?php echo $exportData; ?>;
    const filterParams = <?php echo $filterParams; ?>;

    if (!data || data.length === 0) {
        alert('Tidak ada data untuk diekspor');
        return;
    }

    // Konfirmasi untuk data besar
    if (data.length > 100) {
        if (!confirm(`Anda akan mengekspor ${data.length} data pemesanan. Ini mungkin memerlukan waktu beberapa saat. Lanjutkan?`)) {
            return;
        }
    }

    exportToExcel(data, 'Semua_Pemesanan', filterParams);
}

// Export dengan filter yang sedang aktif
async function exportBookingsWithFilter() {
    const data = <?php echo $exportData; ?>;
    const filterParams = <?php echo $filterParams; ?>;

    if (!data || data.length === 0) {
        alert('Tidak ada data dengan filter yang dipilih');
        return;
    }

    let filterDescription = 'Data dengan filter: ';
    if (filterParams.status !== 'all') {
        filterDescription += `Status: ${formatStatusForExcel(filterParams.status)}, `;
    }
    if (filterParams.date) {
        filterDescription += `Tanggal: ${filterParams.date}, `;
    }
    if (filterParams.search) {
        filterDescription += `Pencarian: ${filterParams.search}, `;
    }

    filterDescription = filterDescription.slice(0, -2); // Hapus koma terakhir

    if (data.length > 100) {
        if (!confirm(`Export ${data.length} data dengan filter?\n${filterDescription}\n\nIni mungkin memerlukan waktu beberapa saat. Lanjutkan?`)) {
            return;
        }
    }

    exportToExcel(data, 'Pemesanan_Filter', filterParams);
}

// Fungsi utama export ke Excel
async function exportToExcel(bookingsData, sheetName, filterParams) {
    try {
        // Cek ketersediaan library XLSX dengan timeout
        const xlsxAvailable = await checkXLSXAvailability();

        if (!xlsxAvailable) {
            console.warn('XLSX library tidak tersedia, menggunakan fallback CSV');
            if (confirm('Library Excel tidak dapat dimuat. Gunakan export CSV sebagai alternatif?')) {
                exportToCSV(bookingsData, sheetName.replace('_', '') + '.csv');
                hideLoading();
                alert('Data berhasil diekspor ke format CSV');
                return;
            } else {
                hideLoading();
                alert('Export dibatalkan. Silakan refresh halaman dan coba lagi.');
                return;
            }
        }

        showLoading('Mempersiapkan data...');

        setTimeout(() => {
            try {
                // Format data untuk Excel
                const exportData = bookingsData.map((booking, index) => ({
                    'No': index + 1,
                    'ID Pemesanan': booking.id,
                    'Nama Kamar': booking.room_name || '',
                    'Nama Tamu': booking.guest_name || 'Tamu',
                    'Email Tamu': booking.guest_email || '',
                    'Nomor Telepon': booking.phone || '',
                    'Check-in': formatDateForExcel(booking.check_in),
                    'Check-out': formatDateForExcel(booking.check_out),
                    'Jumlah Malam': booking.check_in && booking.check_out ?
                        Math.ceil((new Date(booking.check_out) - new Date(booking.check_in)) / (1000 * 60 * 60 * 24)) : 0,
                    'Total Harga (Rp)': formatCurrencyForExcel(booking.total_price),
                    'Status': formatStatusForExcel(booking.status),
                    'Tanggal Pemesanan': formatDateForExcel(booking.created_at),
                    'Catatan': booking.notes || ''
                }));

                showLoading('Membuat file Excel...');

                setTimeout(() => {
                    try {
                        // Membuat workbook
                        const ws = XLSX.utils.json_to_sheet(exportData);

                        // Mengatur lebar kolom
                        const colWidths = [
                            { wch: 5 },  // No
                            { wch: 10 }, // ID
                            { wch: 20 }, // Nama Kamar
                            { wch: 15 }, // Nama Tamu
                            { wch: 20 }, // Email
                            { wch: 15 }, // Telepon
                            { wch: 15 }, // Check-in
                            { wch: 15 }, // Check-out
                            { wch: 12 }, // Jumlah Malam
                            { wch: 15 }, // Total Harga
                            { wch: 15 }, // Status
                            { wch: 15 }, // Tanggal Pesan
                            { wch: 20 }  // Catatan
                        ];
                        ws['!cols'] = colWidths;

                        // Membuat workbook baru
                        const wb = XLSX.utils.book_new();

                        // Menambahkan worksheet
                        XLSX.utils.book_append_sheet(wb, ws, sheetName);

                        // Menambahkan informasi metadata
                        if (filterParams) {
                            const infoData = [
                                ['Informasi Export'],
                                ['Tanggal Export', new Date().toLocaleString('id-ID')],
                                ['Total Data', filterParams.total],
                                ['Filter Status', filterParams.status !== 'all' ? formatStatusForExcel(filterParams.status) : 'Semua'],
                                ['Filter Tanggal', filterParams.date || 'Semua'],
                                ['Pencarian', filterParams.search || 'Tidak ada'],
                                [''],
                                ['Diekspor dari: Saptoargo Homestay Admin Panel']
                            ];

                            const infoWs = XLSX.utils.aoa_to_sheet(infoData);
                            XLSX.utils.book_append_sheet(wb, infoWs, 'Info');
                        }

                        // Generate nama file dengan timestamp
                        const now = new Date();
                        const dateStr = now.toISOString().split('T')[0];
                        const timeStr = now.toTimeString().split(' ')[0].replace(/:/g, '-');
                        const fileName = `Pemesanan_SaptoArgo_${dateStr}_${timeStr}.xlsx`;

                        showLoading('Menyimpan file...');

                        setTimeout(() => {
                            try {
                                // Simpan nama file untuk tracking
                                window.currentExportFileName = fileName;

                                XLSX.writeFile(wb, fileName);

                                // Setelah writeFile dipanggil, tunggu sebentar lalu hide loading
                                // Aggressive loading hide dengan multiple triggers
                                setTimeout(() => {
                                    hideLoading();
                                    setTimeout(() => {
                                        alert(`Data berhasil diekspor ke ${fileName}`);
                                        window.currentExportFileName = null;
                                    }, 200);
                                }, 2000); // Kurangi jadi 2 detik

                                // Force hide loading setelah 4 detik maximum
                                setTimeout(() => {
                                    if (document.getElementById('exportLoading')) {
                                        hideLoading();
                                        if (window.currentExportFileName === fileName) {
                                            alert(`Data berhasil diekspor ke ${fileName}`);
                                            window.currentExportFileName = null;
                                        }
                                    }
                                }, 4000);

                            } catch (error) {
                                hideLoading();
                                console.error('Error saving file:', error);
                                alert('Gagal menyimpan file. Error: ' + error.message);
                                window.currentExportFileName = null;
                            }
                        }, 500);

                    } catch (error) {
                        hideLoading();
                        console.error('Error creating Excel:', error);
                        alert('Gagal membuat file Excel. Error: ' + error.message);
                    }
                }, 800);

            } catch (error) {
                hideLoading();
                console.error('Error preparing data:', error);
                alert('Gagal mempersiapkan data. Error: ' + error.message);
            }
        }, 300);

    } catch (error) {
        hideLoading();
        console.error('Export error:', error);
        alert('Error saat export: ' + error.message);
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
