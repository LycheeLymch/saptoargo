<?php
require_once '../config/database.php';

// Session is handled in config/database.php

// Force logout with fallback
try {
    // Log logout activity if possible
    try {
        $conn = getDBConnection();
        if (isset($_SESSION['admin_id'])) {
            // Could log logout activity here if activity table exists
            // For now, just ensure clean logout
        }
        $conn->close();
    } catch (Exception $e) {
        // Ignore database errors during logout
    }

    // Log out admin - this will redirect and exit
    logoutAdmin();

} catch (Exception $e) {
    // Ultimate fallback if logoutAdmin fails
    $_SESSION = [];
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    session_unset();
    session_destroy();

    // Redirect to main website
    header('Location: ../index.php');
    exit();
}
?>
