<?php
require_once __DIR__.'/../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';

// Fetch user bookings from database
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT b.*, r.name as room_name, r.image as room_image FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.user_id = ? ORDER BY b.created_at DESC");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Riwayat Pemesanan - Saptoargo Homestay</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #1b5e20;
      --secondary: #43a047;
      --gold: #d4b04c;
      --ink: #1f2937;
      --muted: #6b7280;
      --bg: #faf7ef;
      --white: #ffffff;
      --shadow: 0 10px 30px rgba(0,0,0,.08);
      --radius: 14px;
    }
    body { font-family: Inter, sans-serif; background: var(--bg); min-height: 100vh; margin: 0; padding: 2rem 1rem; }
    .container { max-width: 1200px; margin: 0 auto; }
    .header { background: var(--white); border-radius: var(--radius); box-shadow: var(--shadow); padding: 2rem; margin-bottom: 2rem; }
    h1 { margin: 0 0 0.5rem 0; color: var(--primary); font-size: 1.8rem; }
    .subtitle { color: var(--muted); margin: 0; }

    .bookings-grid { display: grid; gap: 1.5rem; }
    .booking-card { background: var(--white); border-radius: var(--radius); box-shadow: var(--shadow); padding: 1.5rem; border: 1px solid #eef0ea; }
    .booking-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; }
    .booking-id { font-weight: 700; color: var(--primary); font-size: 1.1rem; }
    .booking-status { padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
    .status-pending { background: #fef3c7; color: #d97706; }
    .status-confirmed { background: #d1fae5; color: #065f46; }
    .status-cancelled { background: #fee2e2; color: #991b1b; }

    .booking-details { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }
    .detail-item { display: flex; justify-content: space-between; }
    .detail-label { color: var(--muted); font-size: 0.9rem; }
    .detail-value { font-weight: 600; color: var(--ink); }

    .room-info { display: flex; gap: 1rem; align-items: center; background: #f8fafb; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; }
    .room-image { width: 80px; height: 60px; object-fit: cover; border-radius: 6px; }
    .room-details h4 { margin: 0 0 0.3rem 0; color: var(--primary); }
    .room-price { font-weight: 700; color: var(--secondary); margin: 0; }

    .booking-actions { display: flex; gap: 0.75rem; flex-wrap: wrap; }
    .btn { padding: 0.6rem 1rem; border: 0; border-radius: 6px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.9rem; transition: 0.2s; cursor: pointer; }
    .btn-primary { background: var(--secondary); color: var(--white); }
    .btn-primary:hover { background: #388e3c; }
    .btn-outline { background: transparent; color: var(--primary); border: 1px solid var(--primary); }
    .btn-outline:hover { background: var(--primary); color: var(--white); }

    .empty-state { text-align: center; padding: 3rem 1rem; color: var(--muted); }
    .empty-icon { font-size: 4rem; margin-bottom: 1rem; }

    @media (max-width: 768px) {
      body { padding: 1rem; }
      .header { padding: 1.5rem; }
      .booking-details { grid-template-columns: 1fr; }
      .room-info { flex-direction: column; text-align: center; }
      .booking-actions { flex-direction: column; }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Riwayat Pemesanan</h1>
      <p class="subtitle">Kelola dan pantau status pemesanan kamar Anda</p>
    </div>

    <?php if (empty($bookings)): ?>
      <div class="empty-state">
        <div class="empty-icon">📋</div>
        <h2>Belum ada pemesanan</h2>
        <p>Anda belum pernah melakukan pemesanan kamar. Yuk mulai pesan kamar pertama Anda!</p>
        <a href="../kamar.php" class="btn btn-primary" style="margin-top: 1rem;">Lihat Kamar</a>
      </div>
    <?php else: ?>
      <div class="bookings-grid">
        <?php foreach ($bookings as $booking): ?>
          <div class="booking-card">
            <div class="booking-header">
              <div class="booking-id">#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></div>
              <div class="booking-status status-<?php echo $booking['status']; ?>">
                <?php echo ucfirst($booking['status']); ?>
              </div>
            </div>

            <div class="room-info">
              <img src="<?php echo htmlspecialchars($booking['room_image'] ?: 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=1000'); ?>"
                   alt="<?php echo htmlspecialchars($booking['room_name']); ?>"
                   class="room-image" />
              <div class="room-details">
                <h4><?php echo htmlspecialchars($booking['room_name']); ?></h4>
                <div class="room-price">Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></div>
              </div>
            </div>

            <div class="booking-details">
              <div class="detail-item">
                <span class="detail-label">Check-in:</span>
                <span class="detail-value"><?php echo date('d M Y', strtotime($booking['check_in'])); ?></span>
              </div>
              <div class="detail-item">
                <span class="detail-label">Check-out:</span>
                <span class="detail-value"><?php echo date('d M Y', strtotime($booking['check_out'])); ?></span>
              </div>
              <div class="detail-item">
                <span class="detail-label">Jumlah Tamu:</span>
                <span class="detail-value"><?php echo $booking['guests']; ?> orang</span>
              </div>
              <div class="detail-item">
                <span class="detail-label">Tanggal Pesan:</span>
                <span class="detail-value"><?php echo date('d M Y', strtotime($booking['created_at'])); ?></span>
              </div>
            </div>

            <?php if (!empty($booking['special_requests'])): ?>
              <div style="margin-bottom: 1rem; padding: 1rem; background: #f8fafb; border-radius: 6px;">
                <div style="font-size: 0.9rem; color: var(--muted); margin-bottom: 0.5rem;">Permintaan Khusus:</div>
                <div style="color: var(--ink);"><?php echo htmlspecialchars($booking['special_requests']); ?></div>
              </div>
            <?php endif; ?>

            <div class="booking-actions">
              <?php if ($booking['status'] === 'pending'): ?>
                <button class="btn btn-outline" onclick="cancelBooking(<?php echo $booking['id']; ?>)">Batalkan</button>
              <?php endif; ?>
              <a href="booking-detail.php?id=<?php echo $booking['id']; ?>" class="btn btn-primary">Detail</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <script>
    function cancelBooking(bookingId) {
      if (confirm('Apakah Anda yakin ingin membatalkan pemesanan ini?')) {
        // Here you would make an AJAX call to cancel the booking
        // For now, we'll just show a message
        alert('Fitur pembatalan akan segera hadir. Silakan hubungi admin untuk pembatalan.');
      }
    }
  </script>
</body>
</html>
