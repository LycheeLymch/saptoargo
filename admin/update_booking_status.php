<?php
require_once '../config/database.php';
requireLogin();

if (isset($_GET['booking_id']) && is_numeric($_GET['booking_id']) && isset($_GET['status'])) {
    $bookingId = (int)$_GET['booking_id'];
    $newStatus = sanitizeInput($_GET['status']);
    
    // Validate status
    $validStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
    if (!in_array($newStatus, $validStatuses)) {
        header('Location: bookings.php?error=Status tidak valid');
        exit();
    }
    
    try {
        $conn = getDBConnection();
        
        // Update booking status
        $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $newStatus, $bookingId);
        
        if ($stmt->execute()) {
            $statusText = [
                'pending' => 'pending',
                'confirmed' => 'dikonfirmasi',
                'completed' => 'selesai',
                'cancelled' => 'dibatalkan'
            ][$newStatus];
            
            header('Location: bookings.php?success=Pemesanan berhasil diubah menjadi ' . $statusText);
        } else {
            header('Location: bookings.php?error=Gagal mengubah status pemesanan');
        }
        
        $conn->close();
    } catch (Exception $e) {
        header('Location: bookings.php?error=Error: ' . $e->getMessage());
    }
} else {
    header('Location: bookings.php?error=Parameter tidak valid');
}

exit();
?>