<?php
require_once '../config/database.php';
requireLogin();

$pageTitle = isset($_GET['id']) ? 'Edit Kamar' : 'Tambah Kamar';

$conn = getDBConnection();

// Get room data if editing
$room = null;
$roomId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($roomId > 0) {
    try {
        $stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
        $stmt->bind_param("i", $roomId);
        $stmt->execute();
        $room = $stmt->get_result()->fetch_assoc();

        if (!$room) {
            header('Location: rooms.php?error=Kamar tidak ditemukan');
            exit();
        }
    } catch (Exception $e) {
        header('Location: rooms.php?error=Error loading room data');
        exit();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name']);
    $type = sanitizeInput($_POST['type']);
    $description = sanitizeInput($_POST['description']);
    $price = (float)$_POST['price'];
    $capacity = (int)$_POST['capacity'];
    $size = sanitizeInput($_POST['size']);
    $bed_type = sanitizeInput($_POST['bed_type']);
    $amenities = isset($_POST['amenities']) ? $_POST['amenities'] : [];

    // Handle image upload
    $imagePath = $room['image'] ?? null; // Keep existing image if editing
    
    if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/rooms/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $file = $_FILES['room_image'];
        
        if (in_array($file['type'], $allowedTypes)) {
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $name) . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $imagePath = 'uploads/rooms/' . $filename;
                
                // Delete old image if updating
                if ($roomId > 0 && $room['image'] && file_exists('../' . $room['image'])) {
                    unlink('../' . $room['image']);
                }
            } else {
                $error = "Gagal mengunggah gambar.";
            }
        } else {
            $error = "Format file tidak didukung. Gunakan JPG, PNG, atau WebP.";
        }
    }

    // Validate required fields
    if (empty($name) || empty($type) || $price <= 0 || $capacity <= 0) {
        $error = "Semua field yang wajib diisi harus diisi dengan benar.";
    } elseif (!isset($error)) {
        try {
            if ($roomId > 0) {
                // Update existing room
                $stmt = $conn->prepare("UPDATE rooms SET name=?, type=?, description=?, price=?, capacity=?, size=?, bed_type=?, amenities=?, image=?, available=1 WHERE id=?");
                $amenitiesStr = implode(', ', $amenities);
                $stmt->bind_param("sssdssssii", $name, $type, $description, $price, $capacity, $size, $bed_type, $amenitiesStr, $imagePath, 1, $roomId);

                if ($stmt->execute()) {
                    header('Location: rooms.php?success=Kamar berhasil diperbarui');
                    exit();
                } else {
                    $error = "Gagal memperbarui kamar.";
                }
            } else {
                // Insert new room
                $available = 1; // Default to available
                $stmt = $conn->prepare("INSERT INTO rooms (name, type, description, price, capacity, size, bed_type, amenities, image, available) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $amenitiesStr = implode(', ', $amenities);
                $stmt->bind_param("sssdssssii", $name, $type, $description, $price, $capacity, $size, $bed_type, $amenitiesStr, $imagePath, $available);

                if ($stmt->execute()) {
                    header('Location: rooms.php?success=Kamar berhasil ditambahkan');
                    exit();
                } else {
                    $error = "Gagal menambahkan kamar.";
                }
            }
        } catch (Exception $e) {
            $error = "Error menyimpan kamar: " . $e->getMessage();
        }
    }
}

$conn->close();

// Prepare content
$content = '
<div class="fade-in">
    <div class="flex items-center gap-4 mb-6">
        <a href="rooms.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i>
            Kembali
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">' . $pageTitle . '</h1>
            <p class="text-gray-600 mt-1">' . ($roomId > 0 ? 'Perbarui informasi kamar' : 'Tambahkan kamar baru ke homestay') . '</p>
        </div>
    </div>';

if (isset($error)) {
    $content .= '
    <div class="alert alert-error mb-6">
        <i class="fas fa-exclamation-triangle"></i>
        ' . $error . '
    </div>';
}

$content .= '
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-edit text-blue-600"></i>
                Form ' . ($roomId > 0 ? 'Edit' : 'Tambah') . ' Kamar
            </h2>
        </div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Basic Information -->
                    <div class="space-y-6">
                        <h3 class="text-lg font-semibold text-gray-800 border-b border-gray-200 pb-2">Informasi Dasar</h3>

                        <div class="form-group">
                            <label class="form-label" for="name">Nama Kamar *</label>
                            <input type="text"
                                   id="name"
                                   name="name"
                                   class="form-input"
                                   value="' . htmlspecialchars($room['name'] ?? '') . '"
                                   required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="type">Tipe Kamar *</label>
                            <select id="type" name="type" class="form-select" required>
                                <option value="">Pilih Tipe</option>
                                <option value="Standard" ' . (($room['type'] ?? '') === 'Standard' ? 'selected' : '') . '>Standard</option>
                                <option value="Deluxe" ' . (($room['type'] ?? '') === 'Deluxe' ? 'selected' : '') . '>Deluxe</option>
                                <option value="Suite" ' . (($room['type'] ?? '') === 'Suite' ? 'selected' : '') . '>Suite</option>
                                <option value="Family" ' . (($room['type'] ?? '') === 'Family' ? 'selected' : '') . '>Family</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="price">Harga per Malam (Rp) *</label>
                            <input type="number"
                                   id="price"
                                   name="price"
                                   class="form-input"
                                   min="0"
                                   step="1000"
                                   value="' . htmlspecialchars($room['price'] ?? '') . '"
                                   required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="capacity">Kapasitas *</label>
                            <input type="number"
                                   id="capacity"
                                   name="capacity"
                                   class="form-input"
                                   min="1"
                                   max="10"
                                   value="' . htmlspecialchars($room['capacity'] ?? '') . '"
                                   required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="room_image">Gambar Kamar</label>
                            <input type="file"
                                   id="room_image"
                                   name="room_image"
                                   class="form-input"
                                   accept="image/jpeg,image/png,image/webp">
                            <p class="text-sm text-gray-500 mt-1">Format: JPG, PNG, WebP. Maksimal 5MB.</p>
                            ' . ($roomId > 0 && $room['image'] ? '
                            <div class="mt-2">
                                <p class="text-sm text-gray-600 mb-2">Gambar saat ini:</p>
                                <img src="../' . htmlspecialchars($room['image']) . '" 
                                     alt="Current image" 
                                     class="w-32 h-24 object-cover rounded-lg border">
                            </div>' : '') . '
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div class="space-y-6">
                        <h3 class="text-lg font-semibold text-gray-800 border-b border-gray-200 pb-2">Detail Tambahan</h3>

                        <div class="form-group">
                            <label class="form-label" for="size">Luas Kamar (m²)</label>
                            <input type="text"
                                   id="size"
                                   name="size"
                                   class="form-input"
                                   placeholder="Contoh: 24"
                                   value="' . htmlspecialchars($room['size'] ?? '') . '">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="bed_type">Tipe Kasur</label>
                            <select id="bed_type" name="bed_type" class="form-select">
                                <option value="">Pilih Tipe Kasur</option>
                                <option value="Single" ' . (($room['bed_type'] ?? '') === 'Single' ? 'selected' : '') . '>Single</option>
                                <option value="Double" ' . (($room['bed_type'] ?? '') === 'Double' ? 'selected' : '') . '>Double</option>
                                <option value="Queen" ' . (($room['bed_type'] ?? '') === 'Queen' ? 'selected' : '') . '>Queen</option>
                                <option value="King" ' . (($room['bed_type'] ?? '') === 'King' ? 'selected' : '') . '>King</option>
                                <option value="Twin" ' . (($room['bed_type'] ?? '') === 'Twin' ? 'selected' : '') . '>Twin</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="description">Deskripsi</label>
                            <textarea id="description"
                                      name="description"
                                      class="form-input form-textarea"
                                      rows="4"
                                      placeholder="Deskripsikan fasilitas dan keunggulan kamar ini...">' . htmlspecialchars($room['description'] ?? '') . '</textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Fasilitas</label>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex items-center">
                                    <input type="checkbox" name="amenities[]" value="WiFi" class="mr-2" ' . (strpos(($room['amenities'] ?? ''), 'WiFi') !== false ? 'checked' : '') . '>
                                    WiFi Gratis
                                </label>
                                <label class="flex items-center">
                                    <input type="checkbox" name="amenities[]" value="AC" class="mr-2" ' . (strpos(($room['amenities'] ?? ''), 'AC') !== false ? 'checked' : '') . '>
                                    AC
                                </label>
                                <label class="flex items-center">
                                    <input type="checkbox" name="amenities[]" value="TV" class="mr-2" ' . (strpos(($room['amenities'] ?? ''), 'TV') !== false ? 'checked' : '') . '>
                                    TV
                                </label>
                                <label class="flex items-center">
                                    <input type="checkbox" name="amenities[]" value="Kulkas" class="mr-2" ' . (strpos(($room['amenities'] ?? ''), 'Kulkas') !== false ? 'checked' : '') . '>
                                    Kulkas
                                </label>
                                <label class="flex items-center">
                                    <input type="checkbox" name="amenities[]" value="Breakfast" class="mr-2" ' . (strpos(($room['amenities'] ?? ''), 'Breakfast') !== false ? 'checked' : '') . '>
                                    Sarapan
                                </label>
                                <label class="flex items-center">
                                    <input type="checkbox" name="amenities[]" value="Parking" class="mr-2" ' . (strpos(($room['amenities'] ?? ''), 'Parking') !== false ? 'checked' : '') . '>
                                    Parkir
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-8 pt-6 border-t border-gray-200">
                    <div class="flex gap-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            ' . ($roomId > 0 ? 'Perbarui Kamar' : 'Tambah Kamar') . '
                        </button>
                        <a href="rooms.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i>
                            Batal
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>';

?>

<?php require_once 'includes/header.php'; ?>

<?php require_once 'includes/footer.php'; ?>
