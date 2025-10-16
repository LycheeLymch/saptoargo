<?php
/**
 * Get Gallery API Endpoint
 * Returns gallery images
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    $conn = getDBConnection();
    
    // Get limit parameter
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 0;
    
    $query = "SELECT id, title, description, image_path, uploaded_at FROM gallery ORDER BY uploaded_at DESC";
    if ($limit > 0) {
        $query .= " LIMIT " . $limit;
    }
    
    $result = $conn->query($query);
    
    $gallery = [];
    while ($row = $result->fetch_assoc()) {
        $gallery[] = $row;
    }
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'data' => $gallery,
        'count' => count($gallery)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>