<?php
require_once '../config/database.php';
requireLogin();

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $roomId = (int)$_GET['id'];
    
    try {
        $conn = getDBConnection();
        
        // Get current status
        $stmt = $conn->prepare("SELECT available FROM rooms WHERE id = ?");
        $stmt->bind_param("i", $roomId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $room = $result->fetch_assoc();
            $newStatus = $room['available'] ? 0 : 1;
            
            // Update status
            $updateStmt = $conn->prepare("UPDATE rooms SET available = ? WHERE id = ?");
            $updateStmt->bind_param("ii", $newStatus, $roomId);
            
            if ($updateStmt->execute()) {
                $statusText = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
                header('Location: rooms.php?success=Kamar berhasil ' . $statusText);
            } else {
                header('Location: rooms.php?error=Gagal mengubah status kamar');
            }
        } else {
            header('Location: rooms.php?error=Kamar tidak ditemukan');
        }
        
        $conn->close();
    } catch (Exception $e) {
        header('Location: rooms.php?error=Error: ' . $e->getMessage());
    }
} else {
    header('Location: rooms.php?error=ID kamar tidak valid');
}

exit();
?>