<?php
require_once '../config/database.php';
requireLogin();

$conn = getDBConnection();

// Delete room
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $roomId = (int)$_GET['id'];

    try {
        // Check if room has active bookings
        $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings WHERE room_id = ? AND status IN ('pending', 'confirmed')");
        $checkStmt->bind_param("i", $roomId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $activeBookings = $result->fetch_assoc()['count'];

        if ($activeBookings > 0) {
            header('Location: rooms.php?error=Tidak dapat menghapus kamar karena masih ada pemesanan aktif');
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

            if ($deleteStmt->execute()) {
                header('Location: rooms.php?success=Kamar berhasil dihapus');
            } else {
                header('Location: rooms.php?error=Gagal menghapus kamar');
            }
        }
    } catch (Exception $e) {
        header('Location: rooms.php?error=' . urlencode($e->getMessage()));
    }
} else {
    header('Location: rooms.php');
}

$conn->close();
?>
