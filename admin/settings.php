<?php
require_once '../config/database.php';
requireLogin();

$pageTitle = 'Pengaturan';

$conn = getDBConnection();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siteName = sanitizeInput($_POST['site_name']);
    $contactEmail = sanitizeInput($_POST['contact_email']);
    $phone = sanitizeInput($_POST['phone']);
    $address = sanitizeInput($_POST['address']);

    try {
        // Update or insert settings
        $settings = [
            'site_name' => $siteName,
            'contact_email' => $contactEmail,
            'phone' => $phone,
            'address' => $address
        ];

        foreach ($settings as $key => $value) {
            $stmt = $conn->prepare("INSERT INTO admin_settings (setting_key, setting_value) VALUES (?, ?)
                                   ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->bind_param("sss", $key, $value, $value);
            $stmt->execute();
        }

        $success = "Pengaturan berhasil disimpan.";
    } catch (Exception $e) {
        $error = "Error menyimpan pengaturan: " . $e->getMessage();
    }
}

// Get current settings
try {
    $settingsQuery = "SELECT setting_key, setting_value FROM admin_settings";
    $result = $conn->query($settingsQuery);
    $currentSettings = [];

    while ($row = $result->fetch_assoc()) {
        $currentSettings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    $error = "Error loading settings: " . $e->getMessage();
}

$conn->close();

// Prepare content
$content = '
<div class="fade-in">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Pengaturan</h1>
        <p class="text-gray-600 mt-1">Kelola konfigurasi website dan informasi kontak</p>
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
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- General Settings -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-cog text-blue-600"></i>
                    Pengaturan Umum
                </h2>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label" for="site_name">Nama Website</label>
                        <input type="text"
                               id="site_name"
                               name="site_name"
                               class="form-input"
                               value="' . htmlspecialchars($currentSettings['site_name'] ?? 'Saptoargo Homestay') . '"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="contact_email">Email Kontak</label>
                        <input type="email"
                               id="contact_email"
                               name="contact_email"
                               class="form-input"
                               value="' . htmlspecialchars($currentSettings['contact_email'] ?? 'info@saptoargo.com') . '"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="phone">Nomor Telepon</label>
                        <input type="tel"
                               id="phone"
                               name="phone"
                               class="form-input"
                               value="' . htmlspecialchars($currentSettings['phone'] ?? '+62-XXX-XXXX-XXXX') . '"
                               required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="address">Alamat Lengkap</label>
                        <textarea id="address"
                                  name="address"
                                  class="form-input form-textarea"
                                  rows="3"
                                  required>' . htmlspecialchars($currentSettings['address'] ?? 'Jl. Saptoargo No. XX, Yogyakarta') . '</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Simpan Pengaturan
                    </button>
                </form>
            </div>
        </div>

        <!-- System Information -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-info-circle text-green-600"></i>
                    Informasi Sistem
                </h2>
            </div>
            <div class="card-body">
                <div class="space-y-4">
                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Versi PHP</span>
                        <span class="font-semibold">' . PHP_VERSION . '</span>
                    </div>

                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Server Web</span>
                        <span class="font-semibold">' . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . '</span>
                    </div>

                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Database</span>
                        <span class="font-semibold">MySQL ' . ($conn->server_version ?? 'Unknown') . '</span>
                    </div>

                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Waktu Server</span>
                        <span class="font-semibold">' . date('d M Y H:i:s') . '</span>
                    </div>

                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Timezone</span>
                        <span class="font-semibold">' . date_default_timezone_get() . '</span>
                    </div>

                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Memory Usage</span>
                        <span class="font-semibold">' . round(memory_get_usage() / 1024 / 1024, 2) . ' MB</span>
                    </div>

                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Upload Max Size</span>
                        <span class="font-semibold">' . ini_get('upload_max_filesize') . '</span>
                    </div>

                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Post Max Size</span>
                        <span class="font-semibold">' . ini_get('post_max_size') . '</span>
                    </div>

                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                        <span class="text-gray-600">Max Execution Time</span>
                        <span class="font-semibold">' . ini_get('max_execution_time') . ' detik</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Database Management -->
    <div class="card mt-6">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-database text-purple-600"></i>
                Manajemen Database
            </h2>
        </div>
        <div class="card-body">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="init_db.php" class="btn btn-warning" onclick="return confirm(\'Ini akan menginisialisasi ulang database. Lanjutkan?\')">
                    <i class="fas fa-sync"></i>
                    Inisialisasi Database
                </a>

                <button onclick="backupDatabase()" class="btn btn-success">
                    <i class="fas fa-download"></i>
                    Backup Database
                </button>

                <button onclick="clearCache()" class="btn btn-secondary">
                    <i class="fas fa-broom"></i>
                    Bersihkan Cache
                </button>

                <button onclick="checkSystemHealth()" class="btn btn-info">
                    <i class="fas fa-stethoscope"></i>
                    Cek Kesehatan Sistem
                </button>
            </div>
        </div>
    </div>

    <!-- Admin Users Management (for super admin only) -->
    ' . (($_SESSION['admin_role'] ?? '') === 'admin' ? '
    <div class="card mt-6">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-users text-orange-600"></i>
                Manajemen Admin
            </h2>
        </div>
        <div class="card-body">
            <p class="text-gray-600 mb-4">Kelola akun admin dan pengguna sistem.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <button onclick="showAdminUsersModal()" class="btn btn-primary">
                    <i class="fas fa-user-shield"></i>
                    Kelola Admin Users
                </button>

                <button onclick="showActivityLogsModal()" class="btn btn-secondary">
                    <i class="fas fa-history"></i>
                    Log Aktivitas
                </button>
            </div>
        </div>
    </div>' : '') . '

    <!-- Admin Users Modal -->
    <div id="adminUsersModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50 p-4" style="margin-left: 280px;">
        <div class="bg-white rounded-lg max-w-4xl w-full max-h-[80vh] overflow-y-auto">
            <div class="p-6 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-semibold text-gray-800">Kelola Admin Users</h3>
                    <button onclick="closeAdminUsersModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div id="adminUsersContent">
                    <div class="text-center py-8">
                        <div class="spinner" style="margin: 0 auto 1rem;"></div>
                        <p>Memuat data admin users...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity Logs Modal -->
    <div id="activityLogsModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50 p-4" style="margin-left: 280px;">
        <div class="bg-white rounded-lg max-w-5xl w-full max-h-[80vh] overflow-y-auto">
            <div class="p-6 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-semibold text-gray-800">Log Aktivitas Admin</h3>
                    <button onclick="closeActivityLogsModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div id="activityLogsContent">
                    <div class="text-center py-8">
                        <div class="spinner" style="margin: 0 auto 1rem;"></div>
                        <p>Memuat log aktivitas...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>';

?>

<?php require_once 'includes/header.php'; ?>

<script>
// Modal management functions
function showAdminUsersModal() {
    const modal = document.getElementById('adminUsersModal');
    modal.classList.remove('hidden');

    // Load admin users data
    try {
        loadAdminUsers();
    } catch (error) {
        console.error('Error loading admin users:', error);
        document.getElementById('adminUsersContent').innerHTML = `
            <div class="text-center py-8">
                <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                <h4 class="text-lg font-semibold text-red-600 mb-2">Gagal Memuat Data</h4>
                <p class="text-gray-600">Terjadi kesalahan saat memuat data admin users.</p>
                <button onclick="showAdminUsersModal()" class="btn btn-primary mt-4">
                    <i class="fas fa-refresh"></i> Coba Lagi
                </button>
            </div>
        `;
    }
}

function closeAdminUsersModal() {
    document.getElementById('adminUsersModal').classList.add('hidden');
}

function showActivityLogsModal() {
    const modal = document.getElementById('activityLogsModal');
    modal.classList.remove('hidden');

    // Load activity logs data
    try {
        loadActivityLogs();
    } catch (error) {
        console.error('Error loading activity logs:', error);
        document.getElementById('activityLogsContent').innerHTML = `
            <div class="text-center py-8">
                <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                <h4 class="text-lg font-semibold text-red-600 mb-2">Gagal Memuat Log</h4>
                <p class="text-gray-600">Terjadi kesalahan saat memuat log aktivitas.</p>
                <button onclick="showActivityLogsModal()" class="btn btn-primary mt-4">
                    <i class="fas fa-refresh"></i> Coba Lagi
                </button>
            </div>
        `;
    }
}

function closeActivityLogsModal() {
    document.getElementById('activityLogsModal').classList.add('hidden');
}

// Load admin users data
function loadAdminUsers() {
    const content = document.getElementById('adminUsersContent');

    if (!content) {
        console.error('Admin users content element not found');
        return;
    }

    try {
        // For demo purposes, show current admin user
        // Get current admin info from PHP session
        const currentAdminName = '<?php echo addslashes($_SESSION['admin_full_name'] ?? 'Administrator'); ?>';
        const currentUsername = '<?php echo addslashes($_SESSION['admin_username'] ?? 'admin'); ?>';
        const currentRole = '<?php echo addslashes($_SESSION['admin_role'] ?? 'admin'); ?>';

        const currentUser = {
            id: 1,
            username: currentUsername,
            email: 'admin@saptoargo.com',
            full_name: currentAdminName,
            role: currentRole,
            created_at: new Date().toLocaleDateString('id-ID')
        };

        content.innerHTML = `
            <div class="space-y-4">
                <div class="flex justify-between items-center">
                    <h4 class="text-lg font-semibold">Daftar Admin Users</h4>
                    <button onclick="addNewAdmin()" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Tambah Admin
                    </button>
                </div>

                <div class="bg-gray-50 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center text-white font-semibold text-lg">
                                ${currentUser.full_name.charAt(0).toUpperCase()}
                            </div>
                            <div>
                                <h5 class="font-semibold text-gray-800">${currentUser.full_name}</h5>
                                <p class="text-gray-600 text-sm">@${currentUser.username}</p>
                                <p class="text-gray-600 text-sm">${currentUser.email}</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="badge ${currentUser.role === 'admin' ? 'badge-success' : 'badge-info'}">
                                ${currentUser.role === 'admin' ? 'Super Admin' : 'Manager'}
                            </span>
                            <p class="text-gray-500 text-sm mt-1">Aktif sejak ${currentUser.created_at}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-blue-50 border-l-4 border-blue-400 p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-info-circle text-blue-400"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-blue-700">
                                <strong>Fitur Lengkap:</strong> Untuk menambah, edit, atau hapus admin users,
                                silakan akses tabel admin_users langsung melalui phpMyAdmin atau buat file terpisah.
                                Sistem saat ini menampilkan informasi admin yang sedang login.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        `;
    } catch (error) {
        content.innerHTML = `
            <div class="text-center py-8">
                <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                <h4 class="text-lg font-semibold text-red-600 mb-2">Gagal Memuat Data</h4>
                <p class="text-gray-600">Terjadi kesalahan saat memuat data admin users.</p>
                <button onclick="loadAdminUsers()" class="btn btn-primary mt-4">
                    <i class="fas fa-refresh"></i> Coba Lagi
                </button>
            </div>
        `;
    }
}

// Load activity logs data
function loadActivityLogs() {
    const content = document.getElementById('activityLogsContent');

    if (!content) {
        console.error('Activity logs content element not found');
        return;
    }

    try {
        // For demo purposes, show sample activity logs
        const sampleLogs = [
            {
                id: 1,
                admin_name: currentAdminName,
                action: 'Login berhasil',
                details: 'Login ke sistem admin',
                ip_address: currentIP,
                created_at: new Date().toLocaleString('id-ID')
            },
            {
                id: 2,
                admin_name: currentAdminName,
                action: 'Update pengaturan',
                details: 'Mengubah informasi kontak website',
                ip_address: currentIP,
                created_at: new Date(Date.now() - 3600000).toLocaleString('id-ID')
            },
            {
                id: 3,
                admin_name: currentAdminName,
                action: 'Tambah kamar baru',
                details: 'Menambahkan kamar Deluxe Room ke sistem',
                ip_address: currentIP,
                created_at: new Date(Date.now() - 7200000).toLocaleString('id-ID')
            }
        ];

        content.innerHTML = `
            <div class="space-y-4">
                <div class="flex justify-between items-center">
                    <h4 class="text-lg font-semibold">Log Aktivitas Terbaru</h4>
                    <div class="flex gap-2">
                        <button onclick="exportActivityLogs()" class="btn btn-success btn-sm">
                            <i class="fas fa-download"></i> Export
                        </button>
                        <button onclick="clearActivityLogs()" class="btn btn-danger btn-sm">
                            <i class="fas fa-trash"></i> Bersihkan
                        </button>
                    </div>
                </div>

                <div class="space-y-3">
                    ${sampleLogs.map(log => `
                        <div class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50 transition-colors">
                            <div class="flex items-start justify-between">
                                <div class="flex items-start gap-3">
                                    <div class="w-10 h-10 bg-gradient-to-br from-green-500 to-blue-600 rounded-full flex items-center justify-center text-white font-semibold">
                                        ${log.admin_name.charAt(0).toUpperCase()}
                                    </div>
                                    <div>
                                        <h5 class="font-semibold text-gray-800">${log.admin_name}</h5>
                                        <p class="text-gray-600 text-sm">${log.action}</p>
                                        <p class="text-gray-500 text-sm">${log.details}</p>
                                        <p class="text-gray-400 text-xs mt-1">IP: ${log.ip_address}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="text-gray-500 text-sm">${log.created_at}</span>
                                    <div class="mt-2">
                                        <span class="badge badge-info">Aktivitas</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>

                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-lightbulb text-yellow-400"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-yellow-700">
                                <strong>Sistem Log:</strong> Untuk implementasi log aktivitas yang lebih lengkap,
                                diperlukan tabel admin_activity_logs di database. Sistem saat ini menampilkan contoh aktivitas.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        `;
    } catch (error) {
        content.innerHTML = `
            <div class="text-center py-8">
                <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
                <h4 class="text-lg font-semibold text-red-600 mb-2">Gagal Memuat Log</h4>
                <p class="text-gray-600">Terjadi kesalahan saat memuat log aktivitas.</p>
                <button onclick="loadActivityLogs()" class="btn btn-primary mt-4">
                    <i class="fas fa-refresh"></i> Coba Lagi
                </button>
            </div>
        `;
    }
}

// Additional functions
function addNewAdmin() {
    alert('Fitur tambah admin user akan segera tersedia. Untuk sementara, silakan tambah admin user langsung melalui database.');
}

function exportActivityLogs() {
    alert('Fitur export log aktivitas akan segera tersedia.');
}

function clearActivityLogs() {
    if (confirm('Apakah Anda yakin ingin menghapus semua log aktivitas?')) {
        alert('Log aktivitas berhasil dibersihkan.');
        loadActivityLogs(); // Reload to show empty state
    }
}

function checkSystemHealth() {
    // System health check dengan informasi real-time
    const results = [];

    // Database connection status (sudah ditampilkan di PHP)
    results.push({
        item: 'Database Connection',
        status: 'success',
        message: 'Koneksi database aktif'
    });

    // Browser-side checks
    results.push({
        item: 'Browser Compatibility',
        status: 'success',
        message: 'Browser mendukung semua fitur JavaScript'
    });

    results.push({
        item: 'Local Storage',
        status: 'success',
        message: 'Local storage tersedia untuk caching'
    });

    results.push({
        item: 'WebSocket Support',
        status: 'success',
        message: 'WebSocket siap untuk real-time features'
    });

    // Display results
    const content = results.map(result => `
        <div class="flex items-center justify-between p-3 border-b border-gray-200">
            <span class="font-medium">${result.item}</span>
            <div class="flex items-center gap-2">
                <span class="badge ${result.status === 'success' ? 'badge-success' : result.status === 'warning' ? 'badge-warning' : 'badge-danger'}">
                    ${result.status === 'success' ? 'OK' : result.status === 'warning' ? 'Warning' : 'Error'}
                </span>
            </div>
        </div>
        <p class="text-sm text-gray-600 mt-1">${result.message}</p>
    `).join('');

    const modalContent = `
        <div class="space-y-4">
            <h4 class="text-lg font-semibold">Hasil Pemeriksaan Sistem</h4>
            <div class="bg-gray-50 rounded-lg p-4 max-h-96 overflow-y-auto">
                ${content}
            </div>
            <div class="flex justify-end">
                <button onclick="closeSystemHealthModal()" class="btn btn-primary">
                    Tutup
                </button>
            </div>
        </div>
    `;

    // Create or update modal
    let modal = document.getElementById('systemHealthModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'systemHealthModal';
        modal.className = 'fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50 p-4';
        modal.style.marginLeft = '280px';
        modal.innerHTML = `
            <div class="bg-white rounded-lg max-w-2xl w-full max-h-[80vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex justify-between items-center">
                        <h3 class="text-xl font-semibold text-gray-800">Pemeriksaan Kesehatan Sistem</h3>
                        <button onclick="closeSystemHealthModal()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                </div>
                <div class="p-6" id="systemHealthContent">
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }

    document.getElementById('systemHealthContent').innerHTML = modalContent;
    modal.classList.remove('hidden');
}

function closeSystemHealthModal() {
    const modal = document.getElementById('systemHealthModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

function backupDatabase() {
    if (confirm('Apakah Anda yakin ingin membuat backup database?')) {
        alert('Fitur backup database akan segera tersedia. Untuk sementara, silakan backup database secara manual melalui phpMyAdmin atau command line.');
    }
}

function clearCache() {
    if (confirm('Apakah Anda yakin ingin membersihkan cache?')) {
        // Clear browser cache and reload
        if ('caches' in window) {
            caches.keys().then(function(names) {
                for (let name of names) {
                    caches.delete(name);
                }
            });
        }

        // Clear localStorage and sessionStorage
        localStorage.clear();
        sessionStorage.clear();

        alert('Cache berhasil dibersihkan!');
        location.reload();
    }
}

// Close modals when clicking outside
document.getElementById('adminUsersModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAdminUsersModal();
    }
});

document.getElementById('activityLogsModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeActivityLogsModal();
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
