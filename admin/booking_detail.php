<?php
require_once '../config/database.php';
requireLogin();

$pageTitle = 'Detail Pemesanan';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: bookings.php?error=ID pemesanan tidak valid');
    exit();
}

$bookingId = (int)$_GET['id'];
$conn = getDBConnection();

try {
    // Get booking details with room and user info
    $stmt = $conn->prepare("SELECT b.*, r.name as room_name, r.image as room_image, r.type as room_type, 
                           r.capacity as room_capacity, r.amenities as room_amenities,
                           u.username as user_name, u.email as user_email, u.phone as user_phone
                           FROM bookings b
                           JOIN rooms r ON b.room_id = r.id
                           LEFT JOIN users u ON b.user_id = u.id
                           WHERE b.id = ?");
    $stmt->bind_param("i", $bookingId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        header('Location: bookings.php?error=Pemesanan tidak ditemukan');
        exit();
    }
    
    $booking = $result->fetch_assoc();
    
} catch (Exception $e) {
    $error = "Error loading booking details: " . $e->getMessage();
}

$conn->close();

// Prepare content
$content = '
<div class="fade-in">
    <div class="flex items-center gap-4 mb-6">
        <a href="bookings.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i>
            Kembali
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Detail Pemesanan #' . $booking['id'] . '</h1>
            <p class="text-gray-600 mt-1">Informasi lengkap pemesanan homestay</p>
        </div>
    </div>';

if (isset($error)) {
    $content .= '
    <div class="alert alert-error mb-6">
        <i class="fas fa-exclamation-triangle"></i>
        ' . $error . '
    </div>';
}

$statusClass = [
    'pending' => 'badge-warning',
    'confirmed' => 'badge-info',
    'completed' => 'badge-success',
    'cancelled' => 'badge-danger'
][$booking['status']] ?? 'badge-info';

$statusText = [
    'pending' => 'Menunggu Konfirmasi',
    'confirmed' => 'Dikonfirmasi',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan'
][$booking['status']] ?? $booking['status'];

$content .= '
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Booking Information -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Status Card -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-info-circle text-blue-600"></i>
                        Status Pemesanan
                    </h2>
                </div>
                <div class="card-body">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="badge ' . $statusClass . ' text-lg">' . $statusText . '</span>
                            <p class="text-sm text-gray-600 mt-2">ID Pemesanan: #' . $booking['id'] . '</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-600">Tanggal Pesan</p>
                            <p class="font-semibold">' . formatDate($booking['created_at'], 'd M Y H:i') . '</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Room Information -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-bed text-green-600"></i>
                        Informasi Kamar
                    </h2>
                </div>
                <div class="card-body">
                    <div class="flex gap-4">
                        <img src="../' . htmlspecialchars($booking['room_image'] ?? 'assets/images/rooms/default.jpg') . '"
                             alt="' . htmlspecialchars($booking['room_name']) . '"
                             class="w-24 h-24 object-cover rounded-lg">
                        <div class="flex-1">
                            <h3 class="text-lg font-semibold text-gray-800">' . htmlspecialchars($booking['room_name']) . '</h3>
                            <p class="text-gray-600">Tipe: ' . htmlspecialchars($booking['room_type']) . '</p>
                            <p class="text-gray-600">Kapasitas: ' . $booking['room_capacity'] . ' orang</p>
                            <p class="text-gray-600">Fasilitas: ' . htmlspecialchars($booking['room_amenities'] ?? 'Tidak ada') . '</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Guest Information -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-user text-purple-600"></i>
                        Informasi Tamu
                    </h2>
                </div>
                <div class="card-body">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Lengkap</label>
                            <p class="text-gray-800">' . htmlspecialchars($booking['guest_name']) . '</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                            <p class="text-gray-800">' . htmlspecialchars($booking['guest_email']) . '</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Nomor Telepon</label>
                            <p class="text-gray-800">' . htmlspecialchars($booking['guest_phone']) . '</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Jumlah Tamu</label>
                            <p class="text-gray-800">' . $booking['guests'] . ' orang</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Special Requests -->
            ' . (!empty($booking['special_requests']) ? '
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-comment text-orange-600"></i>
                        Permintaan Khusus
                    </h2>
                </div>
                <div class="card-body">
                    <p class="text-gray-700">' . nl2br(htmlspecialchars($booking['special_requests'])) . '</p>
                </div>
            </div>' : '') . '
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Booking Dates -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-calendar text-blue-600"></i>
                        Tanggal Pemesanan
                    </h2>
                </div>
                <div class="card-body">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Check-in</label>
                            <p class="text-lg font-semibold text-gray-800">' . formatDate($booking['check_in'], 'd M Y') . '</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Check-out</label>
                            <p class="text-lg font-semibold text-gray-800">' . formatDate($booking['check_out'], 'd M Y') . '</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Durasi</label>
                            <p class="text-lg font-semibold text-gray-800">' . 
                                (strtotime($booking['check_out']) - strtotime($booking['check_in'])) / (60 * 60 * 24) . ' malam</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pricing -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-money-bill-wave text-green-600"></i>
                        Rincian Harga
                    </h2>
                </div>
                <div class="card-body">
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Harga per malam</span>
                            <span class="font-semibold">' . formatCurrency($booking['total_price'] / ((strtotime($booking['check_out']) - strtotime($booking['check_in'])) / (60 * 60 * 24))) . '</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Durasi</span>
                            <span class="font-semibold">' . (strtotime($booking['check_out']) - strtotime($booking['check_in'])) / (60 * 60 * 24) . ' malam</span>
                        </div>
                        <hr class="border-gray-200">
                        <div class="flex justify-between text-lg">
                            <span class="font-semibold">Total</span>
                            <span class="font-bold text-green-600">' . formatCurrency($booking['total_price']) . '</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-cogs text-gray-600"></i>
                        Aksi
                    </h2>
                </div>
                <div class="card-body">
                    <div class="space-y-3">';

if ($booking['status'] === 'pending') {
    $content .= '
                        <a href="update_booking_status.php?booking_id=' . $booking['id'] . '&status=confirmed" 
                           class="btn btn-success w-full"
                           onclick="return confirm(\'Konfirmasi pemesanan ini?\')">
                            <i class="fas fa-check"></i>
                            Konfirmasi Pemesanan
                        </a>';
}

if ($booking['status'] === 'confirmed') {
    $content .= '
                        <a href="update_booking_status.php?booking_id=' . $booking['id'] . '&status=completed" 
                           class="btn btn-primary w-full"
                           onclick="return confirm(\'Tandai pemesanan sebagai selesai?\')">
                            <i class="fas fa-flag-checkered"></i>
                            Tandai Selesai
                        </a>';
}

$content .= '
                        <button onclick="printInvoice()" class="btn btn-secondary w-full">
                            <i class="fas fa-print"></i>
                            Cetak Invoice
                        </button>
                        
                        <a href="mailto:' . htmlspecialchars($booking['guest_email']) . '?subject=Konfirmasi Pemesanan #' . $booking['id'] . '" 
                           class="btn btn-primary w-full">
                            <i class="fas fa-envelope"></i>
                            Kirim Email
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>';

?>

<?php require_once 'includes/header.php'; ?>

<script>
function printInvoice() {
    const printContent = `
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="text-align: center; border-bottom: 2px solid #1a5f7a; padding-bottom: 20px; margin-bottom: 30px;">
                <h1 style="color: #1a5f7a; margin: 0;">Saptoargo Homestay</h1>
                <p style="margin: 5px 0; color: #666;">Invoice Pemesanan</p>
            </div>
            
            <div style="display: flex; justify-content: space-between; margin-bottom: 30px;">
                <div>
                    <h3 style="color: #1a5f7a; margin-bottom: 10px;">Detail Pemesanan</h3>
                    <p><strong>ID Pemesanan:</strong> #<?php echo $booking['id']; ?></p>
                    <p><strong>Tanggal Pesan:</strong> <?php echo formatDate($booking['created_at'], 'd M Y H:i'); ?></p>
                    <p><strong>Status:</strong> <?php echo $statusText; ?></p>
                </div>
                <div>
                    <h3 style="color: #1a5f7a; margin-bottom: 10px;">Informasi Tamu</h3>
                    <p><strong>Nama:</strong> <?php echo htmlspecialchars($booking['guest_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($booking['guest_email']); ?></p>
                    <p><strong>Telepon:</strong> <?php echo htmlspecialchars($booking['guest_phone']); ?></p>
                </div>
            </div>
            
            <div style="margin-bottom: 30px;">
                <h3 style="color: #1a5f7a; margin-bottom: 15px;">Detail Kamar</h3>
                <p><strong>Kamar:</strong> <?php echo htmlspecialchars($booking['room_name']); ?></p>
                <p><strong>Tipe:</strong> <?php echo htmlspecialchars($booking['room_type']); ?></p>
                <p><strong>Check-in:</strong> <?php echo formatDate($booking['check_in'], 'd M Y'); ?></p>
                <p><strong>Check-out:</strong> <?php echo formatDate($booking['check_out'], 'd M Y'); ?></p>
                <p><strong>Durasi:</strong> <?php echo (strtotime($booking['check_out']) - strtotime($booking['check_in'])) / (60 * 60 * 24); ?> malam</p>
                <p><strong>Jumlah Tamu:</strong> <?php echo $booking['guests']; ?> orang</p>
            </div>
            
            <div style="border-top: 1px solid #ddd; padding-top: 20px;">
                <div style="text-align: right;">
                    <h2 style="color: #1a5f7a; margin: 0;">Total: <?php echo formatCurrency($booking['total_price']); ?></h2>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 40px; color: #666; font-size: 12px;">
                <p>Terima kasih telah memilih Saptoargo Homestay!</p>
                <p>Invoice ini dibuat pada <?php echo date('d M Y H:i'); ?></p>
            </div>
        </div>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(printContent);
    printWindow.document.close();
    printWindow.print();
}
</script>

<?php require_once 'includes/footer.php'; ?>