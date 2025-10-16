<?php
require_once '../config/database.php';
requireLogin();

$pageTitle = 'Kelola Pesan';

$conn = getDBConnection();

// Handle message status update
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $messageId = (int)$_GET['mark_read'];

    try {
        $stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
        $stmt->bind_param("i", $messageId);

        if ($stmt->execute()) {
            $success = "Pesan telah ditandai sebagai sudah dibaca.";
        } else {
            $error = "Gagal memperbarui status pesan.";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get filter parameters
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';
$dateFilter = isset($_GET['date']) ? $_GET['date'] : '';
$searchTerm = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$whereConditions = [];
$params = [];
$types = '';

if ($statusFilter !== 'all') {
    $whereConditions[] = "is_read = ?";
    $params[] = $statusFilter == 'unread' ? 0 : 1;
    $types .= 'i';
}

if (!empty($dateFilter)) {
    $whereConditions[] = "DATE(created_at) = ?";
    $params[] = $dateFilter;
    $types .= 's';
}

if (!empty($searchTerm)) {
    $whereConditions[] = "(name LIKE ? OR email LIKE ? OR message LIKE ?)";
    $searchParam = "%$searchTerm%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'sss';
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get messages
try {
    $query = "SELECT * FROM messages $whereClause ORDER BY created_at DESC";
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Get statistics
    $statsQuery = "SELECT
                      COUNT(*) as total,
                      SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread,
                      SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) as `read`
                   FROM messages";
    $statsResult = $conn->query($statsQuery);
    $stats = $statsResult ? $statsResult->fetch_assoc() : ['total' => 0, 'unread' => 0, 'read' => 0];

} catch (Exception $e) {
    $error = "Error loading messages: " . $e->getMessage();
    $messages = [];
}

$conn->close();

// Prepare content
$content = '
<div class="fade-in">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Kelola Pesan</h1>
            <p class="text-gray-600 mt-1">Kelola pesan dan pertanyaan dari pengunjung</p>
        </div>
        <div class="flex gap-3">
            <button onclick="exportMessages()" class="btn btn-success">
                <i class="fas fa-download"></i>
                Export Excel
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
    <!-- Statistics Cards -->
    <div class="stats-grid mb-6">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6, #1d4ed8);">
                <i class="fas fa-envelope text-white"></i>
            </div>
            <div class="stat-value">' . number_format($stats['total'] ?? 0) . '</div>
            <div class="stat-label">Total Pesan</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                <i class="fas fa-envelope-open text-white"></i>
            </div>
            <div class="stat-value">' . number_format($stats['unread'] ?? 0) . '</div>
            <div class="stat-label">Belum Dibaca</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                <i class="fas fa-envelope-open text-white"></i>
            </div>
            <div class="stat-value">' . number_format($stats['read'] ?? 0) . '</div>
            <div class="stat-label">Sudah Dibaca</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                <i class="fas fa-reply text-white"></i>
            </div>
            <div class="stat-value">' . number_format((($stats['read'] ?? 0) / max($stats['total'] ?? 1, 1)) * 100, 1) . '%</div>
            <div class="stat-label">Tingkat Respons</div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-6">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-filter text-blue-600"></i>
                Filter Pesan
            </h2>
        </div>
        <div class="card-body">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="form-label">Cari</label>
                    <input type="text" name="search" class="form-input" placeholder="Nama, email, atau isi pesan..." value="' . htmlspecialchars($searchTerm) . '">
                </div>
                <div>
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="all">Semua Status</option>
                        <option value="unread" ' . ($statusFilter === 'unread' ? 'selected' : '') . '>Belum Dibaca</option>
                        <option value="read" ' . ($statusFilter === 'read' ? 'selected' : '') . '>Sudah Dibaca</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="date" class="form-input" value="' . htmlspecialchars($dateFilter) . '">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                        Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Messages List -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-list text-blue-600"></i>
                Daftar Pesan
            </h2>
        </div>
        <div class="card-body">
            <div class="space-y-4">';

if (!empty($messages)) {
    foreach ($messages as $message) {
        $readClass = $message['is_read'] ? '' : 'border-l-4 border-l-blue-500 bg-blue-50';
        $readBadge = $message['is_read']
            ? '<span class="badge badge-success">Dibaca</span>'
            : '<span class="badge badge-warning">Baru</span>';

        $content .= '
                <div class="border border-gray-200 rounded-lg p-6 ' . $readClass . '">
                    <div class="flex justify-between items-start mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center text-white font-semibold text-lg">
                                ' . strtoupper(substr($message['name'], 0, 1)) . '
                            </div>
                            <div>
                                <h3 class="font-semibold text-lg text-gray-800">' . htmlspecialchars($message['name']) . '</h3>
                                <p class="text-gray-600 text-sm">' . htmlspecialchars($message['email']) . '</p>
                            </div>
                        </div>
                        <div class="text-right">
                            ' . $readBadge . '
                            <p class="text-sm text-gray-500 mt-1">' . formatDate($message['created_at'], 'd M Y H:i') . '</p>
                        </div>
                    </div>

                    <div class="bg-gray-50 rounded-lg p-4 mb-4">
                        <p class="text-gray-700 leading-relaxed">' . nl2br(htmlspecialchars($message['message'])) . '</p>
                    </div>

                    <div class="flex gap-3">
                        ' . (!$message['is_read'] ? '
                        <a href="mark_message_read.php?id=' . $message['id'] . '" class="btn btn-success btn-sm">
                            <i class="fas fa-check"></i>
                            Tandai Dibaca
                        </a>' : '') . '
                        <a href="mailto:' . htmlspecialchars($message['email']) . '?subject=Re: Pertanyaan dari Website Saptoargo Homestay"
                           class="btn btn-primary btn-sm">
                            <i class="fas fa-reply"></i>
                            Balas Email
                        </a>
                        <button onclick="showMessageDetail(' . htmlspecialchars(json_encode($message), ENT_QUOTES, 'UTF-8') . ')"
                                class="btn btn-secondary btn-sm">
                            <i class="fas fa-eye"></i>
                            Lihat Detail
                        </button>
                    </div>
                </div>';
    }
} else {
    $content .= '
                <div class="text-center py-12">
                    <i class="fas fa-envelope text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">Tidak ada pesan ditemukan</h3>
                    <p class="text-gray-500">Belum ada pesan yang sesuai dengan filter</p>
                </div>';
}

$content .= '
            </div>
        </div>
    </div>
</div>';

$content .= '
<!-- Message Detail Modal -->
<div id="messageModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50 p-4" style="margin-left: 280px;">
    <div class="bg-white rounded-lg max-w-2xl w-full max-h-[80vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h3 class="text-xl font-semibold text-gray-800">Detail Pesan</h3>
                <button onclick="closeMessageModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
        </div>
        <div class="p-6">
            <div id="messageDetailContent"></div>
        </div>
    </div>
</div>';

// Message data for export
$exportData = json_encode($messages);
?>

<?php require_once 'includes/header.php'; ?>


<script>
// Export helper functions
function checkXLSXAvailability() {
    return new Promise((resolve) => {
        // Cek jika XLSX sudah tersedia
        if (typeof XLSX !== 'undefined') {
            console.log('XLSX library berhasil dimuat');
            resolve(true);
            return;
        }

        console.log('Menunggu library XLSX dimuat...');
        // Tunggu hingga 3 detik untuk library load
        let attempts = 0;
        const checkInterval = setInterval(() => {
            attempts++;
            if (typeof XLSX !== 'undefined') {
                clearInterval(checkInterval);
                resolve(true);
            } else if (attempts >= 30) { // 3 detik = 30 * 100ms
                clearInterval(checkInterval);
                resolve(false);
            }
        }, 100);
    });
}

function showLoading(message = 'Mempersiapkan export...') {
    const loading = document.createElement('div');
    loading.id = 'exportLoading';
    loading.innerHTML = `
        <div style="
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        ">
            <div style="
                background: white;
                padding: 2rem;
                border-radius: 12px;
                text-align: center;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
                position: relative;
            ">
                <button onclick="forceHideLoading()" style="
                    position: absolute;
                    top: 0.5rem;
                    right: 0.5rem;
                    background: #ef4444;
                    color: white;
                    border: none;
                    border-radius: 50%;
                    width: 24px;
                    height: 24px;
                    font-size: 12px;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                " title="Force Close Loading">×</button>
                <div class="spinner" style="margin: 0 auto 1rem;"></div>
                <p style="margin: 0; color: #4b5563; font-weight: 500;">${message}</p>
                <p style="margin: 0.5rem 0 0 0; font-size: 0.75rem; color: #6b7280;">Klik × jika loading tidak hilang</p>
            </div>
        </div>
    `;
    document.body.appendChild(loading);

    // Auto-hide setelah 5 detik sebagai ultimate fallback
    setTimeout(() => {
        if (document.getElementById('exportLoading')) {
            forceHideLoading();
        }
    }, 5000);
}

// Enhanced download detection dengan multiple methods
document.addEventListener('DOMContentLoaded', function() {
    // Polling method untuk cek loading setiap 500ms
    setInterval(() => {
        if (window.currentExportFileName && !document.getElementById('exportLoading')) {
            // Loading sudah hilang tapi masih ada currentExportFileName
            setTimeout(() => {
                if (window.currentExportFileName) {
                    alert(`Data berhasil diekspor ke ${window.currentExportFileName}`);
                    window.currentExportFileName = null;
                }
            }, 1000);
        }
    }, 500);

    // Track kapan export dimulai untuk detection yang lebih akurat
    const originalExportMessages = exportMessages;
    window.exportMessages = function() {
        // Reset state sebelum export baru
        window.currentExportFileName = null;
        return originalExportMessages.apply(this, arguments);
    };
});

// Enhanced download detection dengan multiple methods

function formatDateForExcel(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Export messages to Excel
async function exportMessages() {
    const data = <?php echo $exportData; ?>;

    if (data.length === 0) {
        alert('Tidak ada data untuk diekspor');
        return;
    }

    // Konfirmasi untuk data besar
    if (data.length > 50) {
        if (!confirm(`Anda akan mengekspor ${data.length} pesan. Lanjutkan?`)) {
            return;
        }
    }

    try {
        // Cek ketersediaan library XLSX dengan timeout
        const xlsxAvailable = await checkXLSXAvailability();

        if (!xlsxAvailable) {
            console.warn('XLSX library tidak tersedia, menggunakan fallback CSV');
            if (confirm('Library Excel tidak dapat dimuat. Gunakan export CSV sebagai alternatif?')) {
                exportMessagesToCSV(data);
                alert('Data berhasil diekspor ke format CSV');
                return;
            } else {
                alert('Export dibatalkan.');
                return;
            }
        }

        showLoading('Mempersiapkan data...');

        setTimeout(() => {
            try {
                // Format data untuk Excel
                const exportData = data.map((message, index) => ({
                    'No': index + 1,
                    'Tanggal': formatDateForExcel(message.created_at),
                    'Nama Pengirim': message.name,
                    'Email': message.email,
                    'Subjek': message.subject || 'Tidak ada subjek',
                    'Pesan': message.message,
                    'Status': message.is_read ? 'Sudah Dibaca' : 'Belum Dibaca'
                }));

                showLoading('Membuat file Excel...');

                setTimeout(() => {
                    try {
                        // Membuat workbook
                        const ws = XLSX.utils.json_to_sheet(exportData);

                        // Mengatur lebar kolom
                        const colWidths = [
                            { wch: 5 },  // No
                            { wch: 15 }, // Tanggal
                            { wch: 20 }, // Nama
                            { wch: 25 }, // Email
                            { wch: 20 }, // Subjek
                            { wch: 50 }, // Pesan
                            { wch: 15 }  // Status
                        ];
                        ws['!cols'] = colWidths;

                        // Membuat workbook baru
                        const wb = XLSX.utils.book_new();

                        // Menambahkan worksheet
                        XLSX.utils.book_append_sheet(wb, ws, 'Pesan');

                        // Generate nama file dengan timestamp
                        const now = new Date();
                        const dateStr = now.toISOString().split('T')[0];
                        const timeStr = now.toTimeString().split(' ')[0].replace(/:/g, '-');
                        const fileName = `Pesan_SaptoArgo_${dateStr}_${timeStr}.xlsx`;

                        showLoading('Menyimpan file...');

                        setTimeout(() => {
                            try {
                                // Simpan nama file untuk tracking
                                window.currentExportFileName = fileName;

                                XLSX.writeFile(wb, fileName);

                                // Setelah writeFile dipanggil, tunggu sebentar lalu hide loading
                                // Aggressive loading hide dengan multiple triggers
                                setTimeout(() => {
                                    hideLoading();
                                    setTimeout(() => {
                                        alert(`Data berhasil diekspor ke ${fileName}`);
                                        window.currentExportFileName = null;
                                    }, 200);
                                }, 2000); // Kurangi jadi 2 detik

                                // Force hide loading setelah 4 detik maximum
                                setTimeout(() => {
                                    if (document.getElementById('exportLoading')) {
                                        hideLoading();
                                        if (window.currentExportFileName === fileName) {
                                            alert(`Data berhasil diekspor ke ${fileName}`);
                                            window.currentExportFileName = null;
                                        }
                                    }
                                }, 4000);

                            } catch (error) {
                                hideLoading();
                                console.error('Error saving file:', error);
                                alert('Gagal menyimpan file. Error: ' + error.message);
                                window.currentExportFileName = null;
                            }
                        }, 500);

                    } catch (error) {
                        hideLoading();
                        console.error('Error creating Excel:', error);
                        alert('Gagal membuat file Excel. Error: ' + error.message);
                    }
                }, 800);

            } catch (error) {
                hideLoading();
                console.error('Error preparing data:', error);
                alert('Gagal mempersiapkan data. Error: ' + error.message);
            }
        }, 300);

    } catch (error) {
        hideLoading();
        console.error('Export error:', error);
        alert('Error saat export: ' + error.message);
    }
}

function exportMessagesToCSV(data) {
    const headers = [
        'No', 'Tanggal', 'Nama Pengirim', 'Email', 'Subjek', 'Pesan', 'Status'
    ];

    const csvContent = [
        headers.join(','),
        ...data.map((message, index) => [
            index + 1,
            `"${formatDateForExcel(message.created_at)}"`,
            `"${message.name}"`,
            `"${message.email}"`,
            `"${message.subject || 'Tidak ada subjek'}"`,
            `"${message.message.replace(/"/g, '""')}"`,
            `"${message.is_read ? 'Sudah Dibaca' : 'Belum Dibaca'}"`
        ].join(','))
    ].join('\n');

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', `Pesan_SaptoArgo_${new Date().toISOString().split('T')[0]}.csv`);
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}

// Show message detail modal dengan positioning yang benar
function showMessageDetail(message) {
    adjustModalPosition();
    const content = `
        <div class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nama</label>
                    <p class="text-gray-800">${message.name}</p>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                    <p class="text-gray-800">${message.email}</p>
                </div>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal</label>
                <p class="text-gray-800">${new Date(message.created_at).toLocaleString('id-ID')}</p>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Pesan Lengkap</label>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <p class="text-gray-700 whitespace-pre-wrap">${message.message}</p>
                </div>
            </div>
            <div class="flex gap-3 pt-4">
                <a href="mailto:${message.email}?subject=Re: Pertanyaan dari Website Saptoargo Homestay"
                   class="btn btn-primary">
                    <i class="fas fa-reply"></i>
                    Balas Email
                </a>
                ${!message.is_read ? `
                <a href="?mark_read=${message.id}" class="btn btn-success">
                    <i class="fas fa-check"></i>
                    Tandai Dibaca
                </a>` : ''}
            </div>
        </div>
    `;

    document.getElementById('messageDetailContent').innerHTML = content;
    document.getElementById('messageModal').classList.remove('hidden');
    document.getElementById('messageModal').classList.add('flex');
}

// Close message modal
function closeMessageModal() {
    document.getElementById('messageModal').classList.add('hidden');
    document.getElementById('messageModal').classList.remove('flex');
}

// Adjust modal position on window resize
window.addEventListener('resize', adjustModalPosition);

// Close modal when clicking outside
document.getElementById('messageModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeMessageModal();
    }
});

</script>

<?php require_once 'includes/footer.php'; ?>
