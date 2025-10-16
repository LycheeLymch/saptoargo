<?php
require_once '../config/database.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Admin Panel - Saptoargo Homestay</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../assets/images/favicon.png">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Chart.js for dashboard -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- SheetJS for Excel export -->
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <script>
        // Fallback jika CDN utama gagal
        if (typeof XLSX === 'undefined') {
            document.write('<script src="https://unpkg.com/xlsx@0.18.5/dist/xlsx.full.min.js"><\/script>');
        }
    </script>

    <!-- Sapto Argo Admin CSS -->
    <link rel="stylesheet" href="../assets/css/admin-saptoargo.css">

    <!-- Forms CSS -->
    <link rel="stylesheet" href="../assets/css/forms.css">
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="mobile-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-logo">
                <img src="../assets/images/logo.png" alt="Logo Sapto Argo" height="38" style="margin-right:12px;border-radius:50%;background:#fff;box-shadow:0 2px 8px #8882;border:2px solid #fff;">
                <span>Saptoargo Admin</span>
            </a>
        </div>

        <nav class="sidebar-menu">
            <div class="menu-item">
                <a href="index.php" class="menu-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </div>

            <div class="menu-item">
                <a href="rooms.php" class="menu-link <?php echo basename($_SERVER['PHP_SELF']) == 'rooms.php' ? 'active' : ''; ?>">
                    <i class="fas fa-bed"></i>
                    <span>Kelola Kamar</span>
                </a>
            </div>

            <div class="menu-item">
                <a href="bookings.php" class="menu-link <?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i>
                    <span>Pemesanan</span>
                    <?php if (getPendingBookingsCount() > 0): ?>
                        <span class="menu-badge"><?php echo getPendingBookingsCount(); ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <div class="menu-item">
                <a href="messages.php" class="menu-link <?php echo basename($_SERVER['PHP_SELF']) == 'messages.php' ? 'active' : ''; ?>">
                    <i class="fas fa-envelope"></i>
                    <span>Pesan</span>
                    <?php if (getUnreadMessagesCount() > 0): ?>
                        <span class="menu-badge"><?php echo getUnreadMessagesCount(); ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <div class="menu-item">
                <a href="gallery.php" class="menu-link <?php echo basename($_SERVER['PHP_SELF']) == 'gallery.php' ? 'active' : ''; ?>">
                    <i class="fas fa-images"></i>
                    <span>Galeri</span>
                </a>
            </div>

            <div class="menu-item">
                <a href="settings.php" class="menu-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span>Pengaturan</span>
                </a>
            </div>

            <div class="menu-item" style="margin-top: auto;">
                <a href="#" onclick="confirmLogout()" class="menu-link" style="color: var(--error);">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Keluar</span>
                </a>
            </div>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Top Bar -->
        <header class="top-bar">
            <div class="page-title">
                <h1><?php echo $pageTitle ?? 'Dashboard'; ?></h1>
                <p>Selamat datang kembali, <?php echo $_SESSION['admin_full_name'] ?? 'Admin'; ?>!</p>
            </div>

            <div class="user-info">
                <div class="user-details">
                    <div class="user-name"><?php echo $_SESSION['admin_full_name'] ?? 'Administrator'; ?></div>
                    <div class="user-role"><?php echo ucfirst($_SESSION['admin_role'] ?? 'Admin'); ?></div>
                </div>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)); ?>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <div class="content">
            <?php echo $content ?? ''; ?>
        </div>
    </main>

    <!-- JavaScript -->
    <script>
        // Mobile sidebar toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');

            sidebar.classList.toggle('show');
            mainContent.classList.toggle('expanded');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.querySelector('.mobile-toggle');

            if (window.innerWidth <= 768 &&
                !sidebar.contains(event.target) &&
                !toggle.contains(event.target)) {
                sidebar.classList.remove('show');
                document.getElementById('mainContent').classList.remove('expanded');
            }
        });

        // Auto-hide sidebar on window resize
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                document.getElementById('sidebar').classList.remove('show');
                document.getElementById('mainContent').classList.remove('expanded');
            }
        });

        // Confirm delete actions
        function confirmDelete(message = 'Apakah Anda yakin ingin menghapus item ini?') {
            return confirm(message);
        }

        // Format currency
        function formatCurrency(amount) {
            return 'Rp ' + parseInt(amount).toLocaleString('id-ID');
        }

        // Confirm logout with better UX
        function confirmLogout() {
            if (confirm('Apakah Anda yakin ingin keluar dari sistem admin?\n\nSemua session akan diakhiri dan Anda akan diarahkan ke halaman utama website.')) {
                // Show loading feedback
                const logoutLinks = document.querySelectorAll('.menu-link[href="#"]');
                const logoutBtn = logoutLinks[logoutLinks.length - 1]; // Last one should be logout

                if (logoutBtn) {
                    logoutBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Mengeluarkan...</span>';
                    logoutBtn.classList.add('logout-loading');

                    // Primary redirect to logout script
                    setTimeout(() => {
                        window.location.href = 'logout.php';
                    }, 800);

                    // Fallback 1: Direct redirect to main website
                    setTimeout(() => {
                        if (window.location.href.includes('admin')) {
                            window.location.href = '../index.php';
                        }
                    }, 2500);

                    // Fallback 2: Force redirect if still in admin
                    setTimeout(() => {
                        if (window.location.href.includes('admin')) {
                            window.location.replace('../index.php');
                        }
                    }, 4000);
                } else {
                    // Immediate fallback if button not found
                    window.location.href = '../index.php';
                }
            }
        }
    </script>
</body>
</html>
 