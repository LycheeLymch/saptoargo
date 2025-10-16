<?php
/**
 * Database Configuration & Initialization
 * Sapto Argo Homestay
 */

// Start session if not already started
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'saptoargo_homestay');

/**
 * Get database connection
 * @return mysqli
 */
function getDBConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (Exception $e) {
        die("Database connection error: " . $e->getMessage());
    }
}

/**
 * Utility function to sanitize input
 */
function sanitizeInput($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

/**
 * Initialize database schema and seed data
 * @return void
 */
function initDatabase() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Create database
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    $conn->query($sql);
    $conn->select_db(DB_NAME);
    
    // Create rooms table with complete structure
    $sql = "CREATE TABLE IF NOT EXISTS rooms (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        type VARCHAR(50) DEFAULT 'Standard',
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        capacity INT NOT NULL,
        size VARCHAR(20),
        bed_type VARCHAR(50),
        image VARCHAR(500),
        amenities TEXT,
        available BOOLEAN DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
    
    // Create bookings table with complete structure
    $sql = "CREATE TABLE IF NOT EXISTS bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        room_id INT NOT NULL,
        user_id INT NULL,
        guest_name VARCHAR(255) NOT NULL,
        guest_email VARCHAR(255) NOT NULL,
        guest_phone VARCHAR(50) NOT NULL,
        check_in DATE NOT NULL,
        check_out DATE NOT NULL,
        guests INT NOT NULL,
        total_price DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
        payment_method VARCHAR(50),
        payment_status ENUM('unpaid', 'processing', 'paid', 'failed', 'refunded') DEFAULT 'unpaid',
        payment_id VARCHAR(100),
        payment_date TIMESTAMP NULL,
        special_requests TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
    )";
    $conn->query($sql);

    // Add guests column if it doesn't exist
    $result = $conn->query("SHOW COLUMNS FROM bookings LIKE 'guests'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE bookings ADD COLUMN guests INT NOT NULL DEFAULT 1 AFTER check_out");
    }

    // Add missing columns for guest information
    $result = $conn->query("SHOW COLUMNS FROM bookings LIKE 'guest_name'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE bookings ADD COLUMN guest_name VARCHAR(255) NOT NULL DEFAULT '' AFTER room_id");
    }

    $result = $conn->query("SHOW COLUMNS FROM bookings LIKE 'guest_email'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE bookings ADD COLUMN guest_email VARCHAR(255) NOT NULL DEFAULT '' AFTER guest_name");
    }

    $result = $conn->query("SHOW COLUMNS FROM bookings LIKE 'guest_phone'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE bookings ADD COLUMN guest_phone VARCHAR(50) NOT NULL DEFAULT '' AFTER guest_email");
    }

    $result = $conn->query("SHOW COLUMNS FROM bookings LIKE 'special_requests'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE bookings ADD COLUMN special_requests TEXT AFTER total_price");
    }

    // Add payment-related columns
    $payment_columns = [
        'payment_method' => "ALTER TABLE bookings ADD COLUMN payment_method VARCHAR(50) AFTER status",
        'payment_status' => "ALTER TABLE bookings ADD COLUMN payment_status ENUM('unpaid', 'processing', 'paid', 'failed', 'refunded') DEFAULT 'unpaid' AFTER payment_method",
        'payment_id' => "ALTER TABLE bookings ADD COLUMN payment_id VARCHAR(100) AFTER payment_status",
        'payment_date' => "ALTER TABLE bookings ADD COLUMN payment_date TIMESTAMP NULL AFTER payment_id"
    ];

    foreach ($payment_columns as $column_name => $alter_sql) {
        $result = $conn->query("SHOW COLUMNS FROM bookings LIKE '$column_name'");
        if ($result->num_rows == 0) {
            $conn->query($alter_sql);
        }
    }
    $conn->query($sql);
    
    // Create messages table
    $sql = "CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        subject VARCHAR(255),
        message TEXT NOT NULL,
        is_read BOOLEAN DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
    
    // Create admin_users table
    $sql = "CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        role ENUM('admin', 'manager') DEFAULT 'admin',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($sql);

    // Ensure full_name column exists in admin_users table
    $result = $conn->query("SHOW COLUMNS FROM admin_users LIKE 'full_name'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE admin_users ADD COLUMN full_name VARCHAR(100) AFTER email");
    }
    
    // Create gallery table with complete structure
    $sql = "CREATE TABLE IF NOT EXISTS gallery (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        image_path VARCHAR(500) NOT NULL,
        category VARCHAR(50) DEFAULT 'kamar',
        file_size INT,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($sql);

    // Check for and remove old image_url column if it exists
    $result = $conn->query("SHOW COLUMNS FROM gallery LIKE 'image_url'");
    if ($result->num_rows > 0) {
        $conn->query("ALTER TABLE gallery DROP COLUMN image_url");
    }

    // Add missing columns to gallery table
    $columns_to_add = [
        'image_path' => "ALTER TABLE gallery ADD COLUMN image_path VARCHAR(500) NOT NULL DEFAULT ''",
        'category' => "ALTER TABLE gallery ADD COLUMN category VARCHAR(50) DEFAULT 'kamar' AFTER image_path",
        'file_size' => "ALTER TABLE gallery ADD COLUMN file_size INT AFTER category",
        'description' => "ALTER TABLE gallery ADD COLUMN description TEXT AFTER title"
    ];

    foreach ($columns_to_add as $column_name => $alter_sql) {
        $result = $conn->query("SHOW COLUMNS FROM gallery LIKE '$column_name'");
        if ($result->num_rows == 0) {
            $conn->query($alter_sql);
        }
    }
    
    // Create admin_settings table
    $sql = "CREATE TABLE IF NOT EXISTS admin_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(50) UNIQUE NOT NULL,
        setting_value TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
    
    // Create users table for frontend
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100),
        phone VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($sql);

    // Ensure full_name column exists in users table
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'full_name'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN full_name VARCHAR(100) AFTER password");
    }

    // Ensure phone column exists in users table
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN phone VARCHAR(50) AFTER full_name");
    }
    
    // Insert default admin if not exists
    $checkAdmin = $conn->query("SELECT id FROM admin_users WHERE username = 'admin'");
    if ($checkAdmin && $checkAdmin->num_rows == 0) {
        $defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO admin_users (username, password, email, full_name, role) VALUES ('admin', '$defaultPassword', 'admin@saptoargo.com', 'Administrator', 'admin')");
    }
    
    // Insert default settings
    $conn->query("INSERT IGNORE INTO admin_settings (setting_key, setting_value)
                  VALUES ('site_name', 'Saptoargo Homestay'),
                         ('contact_email', 'info@saptoargo.com'),
                         ('phone', '+62-XXX-XXXX-XXXX'),
                         ('address', 'Jl. Saptoargo No. XX, Yogyakarta')");
    
    // Insert sample rooms if empty
    $checkRooms = $conn->query("SELECT id FROM rooms LIMIT 1");
    if ($checkRooms && $checkRooms->num_rows == 0) {
        $sampleRooms = [
            ['Deluxe Room', 'Deluxe', 'Kamar luas dengan view taman, kamar mandi dalam, dan AC.', 350000, 2, '24', 'Queen', 'uploads/rooms/deluxe-room.jpg', 'AC,TV LED,WiFi,Kamar Mandi Dalam,Air Panas'],
            ['Standard Room', 'Standard', 'Pilihan ekonomis, tetap nyaman dan bersih dengan fasilitas esensial.', 250000, 2, '18', 'Double', 'uploads/rooms/standard-room.jpg', 'Kipas Angin,WiFi,Kamar Mandi Dalam'],
            ['Family Room', 'Family', 'Ruang lebih luas untuk keluarga, nyaman dan hangat.', 550000, 4, '32', 'King', 'uploads/rooms/family-room.jpg', 'AC,TV LED,WiFi,Kamar Mandi Dalam,Air Panas,Balkon'],
            ['Suite Room', 'Suite', 'Kamar suite mewah dengan ruang tamu terpisah dan jacuzzi.', 850000, 2, '45', 'King', 'uploads/rooms/suite-room.jpg', 'AC,TV LED,WiFi,Kamar Mandi Dalam,Air Panas,Jacuzzi,Mini Bar']
        ];
        
        $stmt = $conn->prepare("INSERT INTO rooms (name, type, description, price, capacity, size, bed_type, image, amenities) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($sampleRooms as $r) {
            $stmt->bind_param("sssdsssss", $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $r[7], $r[8]);
            $stmt->execute();
        }
        $stmt->close();
    }
    
    // Insert sample gallery if empty
    $checkGallery = $conn->query("SELECT id FROM gallery LIMIT 1");
    if ($checkGallery && $checkGallery->num_rows == 0) {
        $sampleGallery = [
            ['Taman Hijau', 'Area taman yang hijau dan asri', 'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800', 'alam', 1024000],
            ['Ruang Santai', 'Ruang santai untuk tamu', 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=800', 'fasilitas', 856000],
            ['Kamar Deluxe', 'Interior kamar deluxe yang nyaman', 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800', 'kamar', 1200000],
            ['Pemandangan Alam', 'Pemandangan alam sekitar homestay', 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=800', 'alam', 980000]
        ];

        $stmt = $conn->prepare("INSERT INTO gallery (title, description, image_path, category, file_size) VALUES (?, ?, ?, ?, ?)");
        foreach ($sampleGallery as $g) {
            $stmt->bind_param("ssssi", $g[0], $g[1], $g[2], $g[3], $g[4]);
            $stmt->execute();
        }
        $stmt->close();
    }
    
    $conn->close();
}

// Session management functions
function isLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_logged_in']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php?return=admin');
        exit();
    }
}

function loginAdmin($username, $password) {
    $conn = getDBConnection();

    $stmt = $conn->prepare("SELECT id, username, password, full_name, role FROM admin_users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_full_name'] = $user['full_name'];
            $_SESSION['admin_role'] = $user['role'];
            $_SESSION['admin_logged_in'] = true;

            $conn->close();
            return true;
        }
    }

    $conn->close();
    return false;
}

function logoutAdmin() {
    // Clear all session data
    $_SESSION = [];

    // If using session cookies
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }

    // Destroy session
    session_unset();
    session_destroy();

    // Redirect to main website index page (not admin)
    header('Location: ../index.php');
    exit();
}

// CSRF Protection Functions
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Utility functions
function formatCurrency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function formatDate($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

function getUnreadMessagesCount() {
    $conn = getDBConnection();
    $result = $conn->query("SELECT COUNT(*) as count FROM messages WHERE is_read = 0");
    $count = $result->fetch_assoc()['count'];
    $conn->close();
    return $count;
}

function getPendingBookingsCount() {
    $conn = getDBConnection();
    $result = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'");
    $count = $result->fetch_assoc()['count'];
    $conn->close();
    return $count;
}

// Initialize database on first run
initDatabase();
?>
