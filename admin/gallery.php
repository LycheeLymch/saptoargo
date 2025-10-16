<?php
require_once '../config/database.php';
requireLogin();

$pageTitle = 'Kelola Galeri';

$conn = getDBConnection();

// Handle image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['gallery_image'])) {
    $file = $_FILES['gallery_image'];
    $title = sanitizeInput($_POST['image_title']);
    $description = sanitizeInput($_POST['image_description']);

    // Validate file
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $allowedTypes)) {
        $error = "Format file tidak didukung. Gunakan JPG, PNG, atau WebP.";
    } elseif ($file['size'] > $maxSize) {
        $error = "Ukuran file terlalu besar. Maksimal 5MB.";
    } else {
        // Create uploads directory if not exists
        $uploadDir = '../uploads/gallery/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $extension;
        $filepath = $uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Save to database
            try {
                $stmt = $conn->prepare("INSERT INTO gallery (title, description, image_path, file_size, uploaded_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->bind_param("sssi", $title, $description, $filepath, $file['size']);

                if ($stmt->execute()) {
                    $success = "Gambar berhasil diunggah ke galeri.";
                } else {
                    $error = "Gagal menyimpan ke database.";
                    // Delete uploaded file if DB insert fails
                    if (file_exists($filepath)) {
                        unlink($filepath);
                    }
                }
            } catch (Exception $e) {
                $error = "Error menyimpan gambar: " . $e->getMessage();
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
            }
        } else {
            $error = "Gagal mengunggah file.";
        }
    }
}

// Handle image deletion
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $imageId = (int)$_GET['delete'];

    try {
        // Get image path before deletion
        $stmt = $conn->prepare("SELECT image_path FROM gallery WHERE id = ?");
        $stmt->bind_param("i", $imageId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $image = $result->fetch_assoc();

            // Delete from database
            $deleteStmt = $conn->prepare("DELETE FROM gallery WHERE id = ?");
            $deleteStmt->bind_param("i", $imageId);
            $deleteStmt->execute();

            // Delete file
            if (file_exists($image['image_path'])) {
                unlink($image['image_path']);
            }

            $success = "Gambar berhasil dihapus dari galeri.";
        }
    } catch (Exception $e) {
        $error = "Error menghapus gambar: " . $e->getMessage();
    }
}

// Get gallery images
try {
    $images = $conn->query("SELECT * FROM gallery ORDER BY uploaded_at DESC")->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $error = "Error loading gallery: " . $e->getMessage();
    $images = [];
}

$conn->close();

// Prepare content
$content = '
<div class="fade-in">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Kelola Galeri</h1>
            <p class="text-gray-600 mt-1">Kelola foto-foto homestay untuk ditampilkan di website</p>
        </div>
        <div class="flex gap-3">
            <button id="showUploadModalBtn" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                Tambah Foto
            </button>
        </div>
    </div>';

if (isset($error)) {
    $content .= '
    <div class="alert alert-error mb-6">
        <i class="fas fa-exclamation-triangle"></i>
        ' . $error . '
    </div>';
}

if (isset($success)) {
    $content .= '
    <div class="alert alert-success mb-6">
        <i class="fas fa-check-circle"></i>
        ' . $success . '
    </div>';
}

$content .= '
    <!-- Gallery Statistics -->
    <div class="stats-grid mb-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6, #1d4ed8);">
                <i class="fas fa-images text-white"></i>
            </div>
            <div class="stat-value">' . count($images) . '</div>
            <div class="stat-label">Total Foto</div>
        </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                    <i class="fas fa-upload text-white"></i>
                </div>
                <div class="stat-value">' . number_format(array_sum(array_filter(array_column($images, 'file_size'))) / 1024 / 1024, 1) . ' MB</div>
                <div class="stat-label">Total Ukuran</div>
            </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                <i class="fas fa-calendar text-white"></i>
            </div>
            <div class="stat-value">' . (count($images) > 0 ? formatDate(end($images)['uploaded_at'], 'd M Y') : '-') . '</div>
            <div class="stat-label">Upload Terakhir</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                <i class="fas fa-eye text-white"></i>
            </div>
            <div class="stat-value">Website</div>
            <div class="stat-label">Ditampilkan di</div>
        </div>
    </div>

    <!-- Gallery Grid -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-th-large text-blue-600"></i>
                Galeri Foto
            </h2>
        </div>
        <div class="card-body">
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">';

if (!empty($images)) {
    foreach ($images as $image) {
        $content .= '
                <div class="relative group">
                    <img src="../' . htmlspecialchars($image['image_path'] ?? 'assets/images/gallery/placeholder.jpg') . '"
                         alt="' . htmlspecialchars($image['title'] ?? 'Gallery Image') . '"
                         class="w-full h-32 object-cover rounded-lg shadow-md transition-transform duration-200 group-hover:scale-105">

                    <!-- Overlay with actions -->
                    <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-50 transition-all duration-200 rounded-lg flex items-center justify-center">
                        <div class="opacity-0 group-hover:opacity-100 transition-opacity duration-200 flex gap-2">
                            <button class="viewImageBtn bg-white text-gray-800 p-2 rounded-full hover:bg-gray-100 transition-colors"
                                    data-image="' . htmlspecialchars(json_encode($image)) . '">
                                <i class="fas fa-eye"></i>
                            </button>
                            <a href="?delete=' . $image['id'] . '"
                               class="deleteBtn bg-red-600 text-white p-2 rounded-full hover:bg-red-700 transition-colors">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Image info overlay -->
                    <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black to-transparent p-3 rounded-b-lg">
                        <p class="text-white text-sm font-medium truncate">' . htmlspecialchars($image['title']) . '</p>
                        <p class="text-gray-300 text-xs">' . formatDate($image['uploaded_at']) . '</p>
                    </div>
                </div>';
    }
} else {
    $content .= '
                <div class="col-span-full text-center py-12">
                    <i class="fas fa-images text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">Galeri kosong</h3>
                    <p class="text-gray-500 mb-6">Belum ada foto yang diunggah ke galeri</p>
                    <button id="showFirstUploadModalBtn"
                            class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Tambah Foto Pertama
                    </button>
                </div>';
}

$content .= '
            </div>
        </div>
    </div>
</div>';

$content .= '
<!-- Upload Modal -->
<div id="uploadModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50 p-4" style="margin-left: 280px;">
    <div class="bg-white rounded-lg max-w-md w-full mx-auto">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h3 class="text-xl font-semibold text-gray-800">Tambah Foto Galeri</h3>
                <button id="closeUploadModalBtn" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
        </div>
        <form method="POST" enctype="multipart/form-data" class="p-6">
            <div class="form-group">
                <label class="form-label" for="gallery_image">Pilih Foto</label>
                <input type="file"
                       id="gallery_image"
                       name="gallery_image"
                       class="form-input"
                       accept="image/jpeg,image/png,image/webp"
                       required>
                <p class="text-sm text-gray-500 mt-1">Format: JPG, PNG, WebP. Maksimal 5MB.</p>
            </div>

            <div class="form-group">
                <label class="form-label" for="image_title">Judul Foto</label>
                <input type="text"
                       id="image_title"
                       name="image_title"
                       class="form-input"
                       placeholder="Masukkan judul foto"
                       required>
            </div>

            <div class="form-group">
                <label class="form-label" for="image_description">Deskripsi</label>
                <textarea id="image_description"
                          name="image_description"
                          class="form-input form-textarea"
                          rows="3"
                          placeholder="Deskripsi singkat tentang foto ini"></textarea>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="btn btn-primary flex-1">
                    <i class="fas fa-upload"></i>
                    Unggah Foto
                </button>
                <button type="button" id="cancelUploadBtn" class="btn btn-secondary flex-1">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>';

$content .= '
<!-- Image Preview Modal -->
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-90 hidden flex items-center justify-center z-50 p-4" style="margin-left: 280px;">
    <div class="relative max-w-4xl max-h-full mx-auto">
        <button id="closeImageModalBtn" class="absolute top-4 right-4 text-white hover:text-gray-300 z-10">
            <i class="fas fa-times text-2xl"></i>
        </button>
        <img id="previewImage" src="" alt="" class="max-w-full max-h-full object-contain">
    </div>
</div>';

?>

<?php require_once 'includes/header.php'; ?>

<script>
// Modal positioning functions
function adjustModalPosition() {
    const modal = document.getElementById('uploadModal');
    const imageModal = document.getElementById('imageModal');

    if (window.innerWidth <= 768) {
        // Mobile view - no sidebar margin needed
        modal.style.marginLeft = '0';
        imageModal.style.marginLeft = '0';
    } else {
        // Desktop view - account for sidebar
        modal.style.marginLeft = '280px';
        imageModal.style.marginLeft = '280px';
    }
}

// Upload modal functions
function closeUploadModal() {
    document.getElementById('uploadModal').classList.add('hidden');
    document.getElementById('gallery_image').value = '';
    document.getElementById('image_title').value = '';
    document.getElementById('image_description').value = '';
}

// Image preview functions
function viewImage(image) {
    document.getElementById('previewImage').src = '../' + image.image_path;
    showImageModal();
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

// Adjust modal position on window resize
window.addEventListener('resize', adjustModalPosition);

// Show modal functions with proper positioning
function showUploadModal() {
    adjustModalPosition();
    document.getElementById('uploadModal').classList.remove('hidden');
}

function showImageModal() {
    adjustModalPosition();
    document.getElementById('imageModal').classList.remove('hidden');
    document.getElementById('imageModal').classList.add('flex');
}

// Initialize all event listeners when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Upload modal functionality
    const showUploadModalBtn = document.getElementById('showUploadModalBtn');
    const showFirstUploadModalBtn = document.getElementById('showFirstUploadModalBtn');
    const closeUploadModalBtn = document.getElementById('closeUploadModalBtn');
    const cancelUploadBtn = document.getElementById('cancelUploadBtn');

    if (showUploadModalBtn) {
        showUploadModalBtn.addEventListener('click', showUploadModal);
    }
    if (showFirstUploadModalBtn) {
        showFirstUploadModalBtn.addEventListener('click', showUploadModal);
    }
    if (closeUploadModalBtn) {
        closeUploadModalBtn.addEventListener('click', closeUploadModal);
    }
    if (cancelUploadBtn) {
        cancelUploadBtn.addEventListener('click', closeUploadModal);
    }

    // Image modal functionality
    const closeImageModalBtn = document.getElementById('closeImageModalBtn');
    if (closeImageModalBtn) {
        closeImageModalBtn.addEventListener('click', closeImageModal);
    }

    // View image buttons
    const viewImageBtns = document.querySelectorAll('.viewImageBtn');
    viewImageBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const imageData = JSON.parse(this.getAttribute('data-image'));
            viewImage(imageData);
        });
    });

    // Delete confirmation for delete buttons
    const deleteBtns = document.querySelectorAll('.deleteBtn');
    deleteBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Hapus foto ini?')) {
                e.preventDefault();
            }
        });
    });

    // Close modals when clicking outside
    const uploadModal = document.getElementById('uploadModal');
    const imageModal = document.getElementById('imageModal');

    if (uploadModal) {
        uploadModal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeUploadModal();
            }
        });
    }

    if (imageModal) {
        imageModal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeImageModal();
            }
        });
    }

    // Image preview before upload
    const galleryInput = document.getElementById('gallery_image');
    if (galleryInput) {
        galleryInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // You could add image preview here if needed
                };
                reader.readAsDataURL(file);
            }
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
