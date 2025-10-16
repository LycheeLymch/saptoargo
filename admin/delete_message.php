<?php
require_once '../config/database.php';
requireLogin();

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $messageId = (int)$_GET['id'];
    
    try {
        $conn = getDBConnection();
        
        // Delete message
        $stmt = $conn->prepare("DELETE FROM messages WHERE id = ?");
        $stmt->bind_param("i", $messageId);
        
        if ($stmt->execute()) {
            header('Location: messages.php?success=Pesan berhasil dihapus');
        } else {
            header('Location: messages.php?error=Gagal menghapus pesan');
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