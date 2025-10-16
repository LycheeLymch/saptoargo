<?php
require_once '../config/database.php';
requireLogin();

$pageTitle = 'Dashboard';

// Security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Strict-Transport-Security: max-age=31536000; includeSubDomains");

// Get dashboard statistics
$conn = getDBConnection();

try {
    // Total rooms and availability
    $result = $conn->query("SELECT COUNT(*) as total, SUM(CASE WHEN available = 1 THEN 1 ELSE 0 END) as available FROM rooms");
    $roomStats = $result->fetch_assoc();

    // Total bookings and status breakdown
    $result = $conn->query("SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
        FROM bookings");
    $bookingStats = $result->fetch_assoc();

    // Total revenue
    $result = $conn->query("SELECT COALESCE(SUM(total_price), 0) as total_revenue FROM bookings WHERE status = 'completed'");
    $revenueStats = $result->fetch_assoc();

    // Monthly revenue for current month
    $currentMonth = date('Y-m');
    $result = $conn->query("SELECT COALESCE(SUM(total_price), 0) as monthly_revenue
                           FROM bookings
                           WHERE status = 'completed' AND DATE_FORMAT(check_in, '%Y-%m') = '$currentMonth'");
    $monthlyRevenue = $result->fetch_assoc();

    // Messages statistics
    $result = $conn->query("SELECT
        COUNT(*) as total,
        SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread
        FROM messages");
    $messageStats = $result->fetch_assoc();

    // Recent bookings (last 5)
    $recentBookings = $conn->query("SELECT b.*, r.name as room_name, u.username as guest_name
                                   FROM bookings b
                                   JOIN rooms r ON b.room_id = r.id
                                   LEFT JOIN users u ON b.user_id = u.id
                                   ORDER BY b.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

    // Revenue data for chart (last 6 months)
    $revenueData = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $result = $conn->query("SELECT COALESCE(SUM(total_price), 0) as revenue
                               FROM bookings
                               WHERE status = 'completed' AND DATE_FORMAT(created_at, '%Y-%m') = '$month'");
        $revenueData[] = [
            'month' => date('M Y', strtotime($month . '-01')),
            'revenue' => (float)($result->fetch_assoc()['revenue'] ?? 0)
        ];
    }

} catch (Exception $e) {
    $error = "Error loading dashboard data: " . $e->getMessage();
}

$conn->close();

// Prepare content for header
$content = '
<div class="fade-in">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Dashboard</h1>
        </div>
        <div class="flex gap-3">
            <button onclick="exportDashboard()" class="btn btn-success">
                <i class="fas fa-download"></i>
                Export Laporan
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

$content .= '
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6, #1d4ed8);">
                <i class="fas fa-bed text-white"></i>
            </div>
            <div class="stat-value">' . number_format($roomStats['available']) . ' / ' . number_format($roomStats['total']) . '</div>
            <div class="stat-label">Kamar Tersedia</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                <i class="fas fa-calendar-check text-white"></i>
            </div>
            <div class="stat-value">' . number_format($bookingStats['total']) . '</div>
            <div class="stat-label">Total Pemesanan</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                <i class="fas fa-money-bill-wave text-white"></i>
            </div>
            <div class="stat-value">Rp ' . number_format($revenueStats['total_revenue']) . '</div>
            <div class="stat-label">Total Pendapatan</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444, #dc2626);">
                <i class="fas fa-envelope text-white"></i>
            </div>
            <div class="stat-value">' . number_format($messageStats['unread']) . '</div>
            <div class="stat-label">Pesan Baru</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Revenue Chart -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-chart-line text-blue-600"></i>
                    Tren Pendapatan 6 Bulan
                </h2>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="300"></canvas>
            </div>
        </div>

        <!-- Recent Bookings -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-clock text-green-600"></i>
                    Pemesanan Terbaru
                </h2>
            </div>
            <div class="card-body">
                <div class="space-y-4">';

if (!empty($recentBookings)) {
    foreach ($recentBookings as $booking) {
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
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                        <div class="flex-1">
                            <div class="font-semibold text-gray-800">' . htmlspecialchars($booking['room_name']) . '</div>
                            <div class="text-sm text-gray-600">Oleh: ' . htmlspecialchars($booking['guest_name'] ?? 'Tamu') . '</div>
                            <div class="text-sm text-gray-600">Check-in: ' . formatDate($booking['check_in']) . '</div>
                        </div>
                        <div class="text-right">
                            <div class="font-semibold text-gray-800">Rp ' . number_format($booking['total_price']) . '</div>
                            <span class="badge ' . $statusClass . '">' . $statusText . '</span>
                        </div>
                    </div>';
    }
} else {
    $content .= '
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-calendar-alt text-4xl mb-4"></i>
                        <p>Belum ada pemesanan terbaru</p>
                    </div>';
}

$content .= '
                </div>
            </div>
        </div>
    </div>

    <!-- Additional Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-pie text-purple-600"></i>
                    Status Pemesanan
                </h3>
            </div>
            <div class="card-body">
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Pending</span>
                        <span class="font-semibold">' . number_format($bookingStats['pending'] ?? 0) . '</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Dikonfirmasi</span>
                        <span class="font-semibold">' . number_format($bookingStats['confirmed'] ?? 0) . '</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Selesai</span>
                        <span class="font-semibold">' . number_format($bookingStats['completed'] ?? 0) . '</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-comments text-blue-600"></i>
                    Status Pesan
                </h3>
            </div>
            <div class="card-body">
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Total Pesan</span>
                        <span class="font-semibold">' . number_format($messageStats['total']) . '</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Belum Dibaca</span>
                        <span class="font-semibold text-orange-600">' . number_format($messageStats['unread']) . '</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Sudah Dibaca</span>
                        <span class="font-semibold text-green-600">' . number_format($messageStats['total'] - $messageStats['unread']) . '</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-calendar text-green-600"></i>
                    Pendapatan Bulan Ini
                </h3>
            </div>
            <div class="card-body">
                <div class="text-center">
                    <div class="text-3xl font-bold text-green-600 mb-2">Rp ' . number_format($monthlyRevenue['monthly_revenue']) . '</div>
                    <p class="text-sm text-gray-600">' . date('F Y') . '</p>
                    <div class="mt-4">
                        <a href="bookings.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-eye"></i>
                            Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>';

// Revenue Chart Data
$chartData = json_encode($revenueData);
$recentBookingsJson = json_encode($recentBookings);
?>

<?php require_once 'includes/header.php'; ?>

<script>
// Revenue Chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('revenueChart').getContext('2d');
    const revenueData = <?php echo $chartData; ?>;

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: revenueData.map(item => item.month),
            datasets: [{
                label: 'Pendapatan',
                data: revenueData.map(item => item.revenue),
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + (value / 1000000).toFixed(1) + 'M';
                        }
                    }
                }
            }
        }
    });
});

// Export dashboard data to Excel
function exportDashboard() {
    try {
        // Summary sheet
        const summaryData = [
            { 'Metric': 'Total Kamar', 'Value': <?php echo $roomStats['total'] ?? 0; ?> },
            { 'Metric': 'Kamar Tersedia', 'Value': <?php echo $roomStats['available'] ?? 0; ?> },
            { 'Metric': 'Total Pemesanan', 'Value': <?php echo $bookingStats['total'] ?? 0; ?> },
            { 'Metric': 'Pemesanan Pending', 'Value': <?php echo $bookingStats['pending'] ?? 0; ?> },
            { 'Metric': 'Pemesanan Confirmed', 'Value': <?php echo $bookingStats['confirmed'] ?? 0; ?> },
            { 'Metric': 'Pemesanan Completed', 'Value': <?php echo $bookingStats['completed'] ?? 0; ?> },
            { 'Metric': 'Total Pendapatan', 'Value': <?php echo $revenueStats['total_revenue'] ?? 0; ?> },
            { 'Metric': 'Pendapatan Bulan Ini', 'Value': <?php echo $monthlyRevenue['monthly_revenue'] ?? 0; ?> },
            { 'Metric': 'Total Pesan', 'Value': <?php echo $messageStats['total'] ?? 0; ?> },
            { 'Metric': 'Pesan Belum Dibaca', 'Value': <?php echo $messageStats['unread'] ?? 0; ?> }
        ];

        const summaryWs = XLSX.utils.json_to_sheet(summaryData);
        summaryWs['!cols'] = [{ wch: 25 }, { wch: 15 }]; // Auto-width

        // Bookings sheet
        const bookingsData = [
            { 'ID': 'ID', 'Room': 'Room Name', 'Guest': 'Guest Name', 'Check-in': 'Check-in', 'Check-out': 'Check-out', 'Guests': 'Guests', 'Total Price': 'Total Price', 'Status': 'Status', 'Created': 'Created At' },
            ...<?php echo json_encode($recentBookings); ?>.map(b => ({
                'ID': b.id,
                'Room': b.room_name,
                'Guest': b.guest_name || 'Tamu',
                'Check-in': b.check_in,
                'Check-out': b.check_out,
                'Guests': b.guests,
                'Total Price': 'Rp ' + parseInt(b.total_price).toLocaleString('id-ID'),
                'Status': b.status,
                'Created': b.created_at
            }))
        ];

        const bookingsWs = XLSX.utils.json_to_sheet(bookingsData);
        bookingsWs['!cols'] = [
            { wch: 8 }, { wch: 20 }, { wch: 15 }, { wch: 12 }, { wch: 12 },
            { wch: 8 }, { wch: 15 }, { wch: 10 }, { wch: 18 }
        ];

        // Create workbook
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, summaryWs, 'Summary');
        XLSX.utils.book_append_sheet(wb, bookingsWs, 'Recent Bookings');

        const date = new Date().toISOString().split('T')[0];
        XLSX.writeFile(wb, `Dashboard_SaptoArgo_${date}.xlsx`);

        alert('Laporan berhasil diekspor!');
    } catch (e) {
        console.error('Export error:', e);
        alert('Gagal mengekspor laporan: ' + e.message);
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
