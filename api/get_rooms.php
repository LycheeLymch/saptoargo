<?php
/**
 * Get Rooms API Endpoint
 * Returns list of available rooms with filtering
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    $conn = getDBConnection();
    
    // Get filter parameters
    $type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : '';
    $minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
    $maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 999999999;
    $capacity = isset($_GET['capacity']) ? (int)$_GET['capacity'] : 0;
    
    // Build query
    $whereConditions = ["available = 1"];
    $params = [];
    $types = '';
    
    if (!empty($type)) {
        $whereConditions[] = "type = ?";
        $params[] = $type;
        $types .= 's';
    }
    
    if ($minPrice > 0) {
        $whereConditions[] = "price >= ?";
        $params[] = $minPrice;
        $types .= 'd';
    }
    
    if ($maxPrice < 999999999) {
        $whereConditions[] = "price <= ?";
        $params[] = $maxPrice;
        $types .= 'd';
    }
    
    if ($capacity > 0) {
        $whereConditions[] = "capacity >= ?";
        $params[] = $capacity;
        $types .= 'i';
    }
    
    $whereClause = "WHERE " . implode(" AND ", $whereConditions);
    $query = "SELECT id, name, type, description, price, capacity, size, bed_type, image, amenities FROM rooms $whereClause ORDER BY price ASC";
    
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $rooms = [];
    while ($row = $result->fetch_assoc()) {
        // Format amenities as array
        $row['amenities'] = !empty($row['amenities']) ? explode(', ', $row['amenities']) : [];
        $rooms[] = $row;
    }
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'data' => $rooms,
        'count' => count($rooms)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>