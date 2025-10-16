<?php
require_once '../config/database.php';
requireLogin();

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $messageId = (int)$_GET['id'];
    
    try {
        $conn = getDBConnection();
        
        // Mark message as read
        $stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
        $stmt->bind_param("i", $messageId);
        
        if ($stmt->execute()) {
            header('Location: messages.php?success=Pesan telah ditandai sebagai sudah dibaca');
        } else {
            header('Location: messages.php?error=Gagal memperbarui status pesan');
        }
        
        $conn->close();
    } catch (Exception $e) {
        header('Location: messages.php?error=Error: ' . $e->getMessage());
    }
} else {
    header('Location: messages.php?error=ID pesan tidak valid');
}

exit();
?>