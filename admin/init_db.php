<?php
require_once '../config/database.php';

// Initialize database
try {
    initDatabase();

    // Create gallery table if not exists
    $conn = getDBConnection();
    $conn->query("CREATE TABLE IF NOT EXISTS gallery (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        image_path VARCHAR(500) NOT NULL,
        file_size INT,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $conn->close();

    echo "Database berhasil diinisialisasi!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
