<?php
require_once __DIR__ . '/config/database.php';

// Fetch gallery from database
$conn = getDBConnection();
$gallery = [];

try {
    // Check if gallery table exists
    $tableCheck = $conn->query("SHOW TABLES LIKE 'gallery'");
    if ($tableCheck->num_rows == 0) {
        // Create gallery table if it doesn't exist
        $createTable = "CREATE TABLE gallery (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            image_path VARCHAR(500) NOT NULL,
            category VARCHAR(50) DEFAULT 'kamar',
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $conn->query($createTable);

        // Insert some sample data
        $sampleData = [
            ['Taman Hijau', 'Area taman yang hijau dan asri', 'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800', 'alam'],
            ['Ruang Santai', 'Ruang santai untuk tamu', 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=800', 'fasilitas'],
            ['Kamar Deluxe', 'Interior kamar deluxe yang nyaman', 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800', 'kamar'],
            ['Pemandangan Alam', 'Pemandangan alam sekitar homestay', 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=800', 'alam']
        ];

        foreach ($sampleData as $data) {
            $stmt = $conn->prepare("INSERT INTO gallery (title, description, image_path, category) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $data[0], $data[1], $data[2], $data[3]);
            $stmt->execute();
            $stmt->close();
        }
    }

    $galleryResult = $conn->query("SELECT * FROM gallery ORDER BY uploaded_at DESC");
    if ($galleryResult) {
        while ($row = $galleryResult->fetch_assoc()) {
            $gallery[] = $row;
        }
    }
} catch (Exception $e) {
    // If database error, use fallback sample data
    $gallery = [
        [
            'id' => 1,
            'title' => 'Taman Hijau',
            'description' => 'Area taman yang hijau dan asri',
            'image_path' => 'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800',
            'category' => 'alam'
        ],
        [
            'id' => 2,
            'title' => 'Ruang Santai',
            'description' => 'Ruang santai untuk tamu',
            'image_path' => 'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=800',
            'category' => 'fasilitas'
        ],
        [
            'id' => 3,
            'title' => 'Kamar Deluxe',
            'description' => 'Interior kamar deluxe yang nyaman',
            'image_path' => 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=800',
            'category' => 'kamar'
        ],
        [
            'id' => 4,
            'title' => 'Pemandangan Alam',
            'description' => 'Pemandangan alam sekitar homestay',
            'image_path' => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=800',
            'category' => 'alam'
        ]
    ];
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

// Determine nav actions based on session
$isUserLoggedIn = isset($_SESSION['user_id']);
$isAdminLoggedIn = isLoggedIn();
$navActions = '';
if ($isAdminLoggedIn) {
    $navActions = '
    <a href="admin/index.php" class="btn btn-outline">Admin Panel</a>
    <a href="admin/logout.php" class="btn btn-secondary">Logout</a>';
} elseif ($isUserLoggedIn) {
    $navActions = '
    <a href="member/index.php" class="btn btn-outline">Akun Saya</a>
    <a href="member/logout.php" class="btn btn-secondary">Logout</a>';
} else {
    $navActions = '
    <a href="login.php" class="btn btn-outline">Login</a>
    <a href="register.php" class="btn btn-primary">Daftar</a>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Galeri - Sapto Argo Homestay</title>
  <meta name="description" content="Jelajahi koleksi foto Sapto Argo Homestay, dari kamar nyaman hingga pemandangan alam yang indah." />

  <!-- Fonts & Icons -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- AOS -->
  <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet" />

  <style>
    :root{
      --primary:#1b5e20;
      --secondary:#43a047;
      --gold:#d4b04c;
      --ink:#1f2937;
      --muted:#6b7280;
      --bg:#faf7ef;
      --white:#ffffff;
      --shadow:0 10px 30px rgba(0,0,0,.08);
      --radius:14px;
      --container: min(1200px, 100% - 3rem);
    }
    *{box-sizing:border-box}
    html{scroll-behavior:smooth}
    body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,'Helvetica Neue',Arial,sans-serif;background:var(--bg);color:var(--ink);}

    /* NAVBAR */
    .nav{position:fixed;inset-inline:0;top:0;z-index:50;transition:.35s;}
    .nav-inner{width:var(--container);margin-inline:auto;display:grid;grid-template-columns:auto 1fr auto;gap:1rem;align-items:center;padding:1rem 0}
    .brand{display:flex;align-items:center;gap:.6rem;font-weight:800;text-decoration:none;color:var(--white)}
    .brand-badge{width:48px;height:48px;border-radius:50%;background:radial-gradient(circle at 30% 30%, var(--gold), var(--primary));box-shadow:0 8px 20px rgba(212,176,76,.4)}
    .menu{display:flex;gap:1.25rem;justify-content:center;align-items:center}
    .menu a{color:var(--white);text-decoration:none;font-weight:700;font-size:1.05rem;position:relative}
    .menu a::after{content:'';position:absolute;left:0;bottom:-6px;height:2px;width:0;background:linear-gradient(90deg,var(--gold),var(--secondary));transition:width .3s}
    .menu a:hover::after{width:100%}
    .menu a.active::after{width:100%}
    .cta{display:flex;gap:.6rem;align-items:center}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.75rem 1.25rem;border-radius:999px;border:0;cursor:pointer;font-weight:700;text-decoration:none;transition:.25s}
    .btn-primary{background:linear-gradient(135deg,var(--secondary),#66bb6a);color:var(--white);box-shadow:var(--shadow)}
    .btn-outline{background:transparent;color:var(--gold);border:2px solid var(--gold)}
    .btn-secondary{background:var(--muted);color:var(--white)}
    .btn-secondary:hover{background:var(--ink)}
    .nav.scrolled{backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);background:rgba(255,255,255,.9);box-shadow:var(--shadow)}
    .nav.scrolled .menu a{color:var(--ink)}
    .nav.scrolled .brand{color:var(--primary)}
    .nav.scrolled .btn-outline{color:var(--primary);border-color:var(--primary)}
    .nav.scrolled .btn-primary{box-shadow:0 10px 24px rgba(67,160,71,.25)}
    .burger{display:none;background:transparent;border:0;font-size:1.6rem;color:var(--white);cursor:pointer}
    .nav.scrolled .burger{color:var(--primary)}

    .mobile{display:none;position:absolute;top:100%;left:0;right:0;background:rgba(27,94,32,.98);padding:1rem 1.5rem}
    .mobile a{display:block;color:#eaf2ea;text-decoration:none;font-weight:600;padding:.6rem 0;border-bottom:1px solid rgba(255,255,255,.08)}
    .mobile a:last-child{border-bottom:0}
    .mobile.open{display:block}

    /* SECTION */
    section{padding:5rem 0}
    .container{width:var(--container);margin-inline:auto}

    /* HERO */
    .hero{min-height:60vh;display:flex;align-items:center;justify-content:center;text-align:center;color:var(--white);position:relative;overflow:hidden}
    .hero-bg{position:absolute;inset:0;background:url('https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1920&q=80&auto=format&fit=crop') center/cover no-repeat;z-index:0;transform:scale(1.1)}
    .hero-inner{position:relative;z-index:2;width:var(--container);padding:4rem 0}
    .hero h1{font-size:clamp(2rem,5vw,3rem);margin:0 0 1rem;font-weight:800}
    .hero p{max-width:600px;margin:0 auto;line-height:1.7;opacity:.9}

    /* GALLERY */
    .gallery-container{padding:4rem 0}
    .gallery-grid{display:grid;grid-template-columns:repeat(auto-fit, minmax(300px,1fr));gap:1.5rem}
    .gallery-item{position:relative;overflow:hidden;border-radius:var(--radius);box-shadow:var(--shadow);cursor:pointer;transition:.3s}
    .gallery-item:hover{transform:translateY(-4px);box-shadow:0 20px 40px rgba(0,0,0,.15)}
    .gallery-image{width:100%;height:250px;object-fit:cover;display:block}
    .gallery-overlay{position:absolute;inset:0;background:linear-gradient(to top, rgba(0,0,0,.8), transparent 60%);opacity:0;transition:.3s;display:flex;flex-direction:column;justify-content:end;padding:1.5rem}
    .gallery-item:hover .gallery-overlay{opacity:1}
    .gallery-title{font-size:1.1rem;font-weight:700;color:var(--white);margin:0}
    .gallery-description{color:rgba(255,255,255,.9);font-size:.9rem;margin:0;line-height:1.4}

    .modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.9);z-index:1000;align-items:center;justify-content:center;padding:2rem}
    .modal.open{display:flex}
    .modal-image{max-width:90%;max-height:90%;object-fit:contain;border-radius:var(--radius)}
    .modal-close{position:absolute;top:1rem;right:1rem;background:rgba(255,255,255,.2);color:var(--white);border:0;border-radius:50%;width:40px;height:40px;cursor:pointer;font-size:1.5rem;transition:.2s}
    .modal-close:hover{background:rgba(255,255,255,.3)}

    /* User Menu Styles */
    .user-menu{position:relative}
    .user-profile-btn{display:flex;align-items:center;gap:.5rem;background:linear-gradient(135deg,var(--secondary),#66bb6a);color:var(--white);padding:.75rem 1rem;border-radius:999px;border:0;font-weight:700;text-decoration:none;transition:.25s;cursor:pointer}
    .user-profile-btn:hover{transform:translateY(-1px);box-shadow:0 8px 25px rgba(67,160,71,.3)}
    .user-profile-btn i:last-child{font-size:.8rem;margin-left:.25rem}
    .user-dropdown{position:absolute;top:calc(100% + .5rem);right:0;min-width:280px;background:var(--white);border-radius:12px;box-shadow:0 8px 32px rgba(0,0,0,.12);opacity:0;visibility:hidden;transform:translateY(-10px);transition:.25s;z-index:1000;border:1px solid #eef0ea}
    .user-dropdown.show{opacity:1;visibility:visible;transform:translateY(0)}
    .dropdown-header{display:flex;align-items:center;gap:1rem;padding:1.25rem 1rem;border-bottom:1px solid #f3f4f6}
    .user-avatar{font-size:2.5rem;color:var(--primary)}
    .user-info{flex:1}
    .user-name{font-size:1.1rem;font-weight:600;color:#1f2937;margin-bottom:.25rem}
    .user-email{font-size:.9rem;color:#6b7280}
    .dropdown-item{display:flex;align-items:center;gap:.75rem;padding:1rem;text-decoration:none;color:#374151;font-weight:500;border-radius:8px;margin:.25rem;transition:.2s}
    .dropdown-item:hover{background:#f8fafc;color:var(--primary)}
    .dropdown-item.logout:hover{background:#fef2f2;color:#dc2626}
    .dropdown-divider{border-top:1px solid #eef0ea;margin:.5rem 0}
    .dropdown-item i{width:16px;text-align:center}

    .categories{margin-bottom:3rem;text-align:center}
    .category-btn{display:inline-block;padding:.5rem 1rem;margin:0 .3rem;border:2px solid var(--primary);background:transparent;color:var(--primary);border-radius:25px;cursor:pointer;transition:.2s;font-weight:600}
    .category-btn.active,.category-btn:hover{background:var(--primary);color:var(--white)}
    .category-btn.active{background:var(--secondary)}

    /* RESPONSIVE */
    @media (max-width: 768px){
      .menu{display:none}
      .burger{display:block}
      .gallery-grid{grid-template-columns:repeat(auto-fit, minmax(250px,1fr))}
      .hero{min-height:50vh}
      .hero-inner{padding:3rem 0}
      .modal{padding:1rem}
    }
  </style>
</head>
<body>
  <!-- NAVBAR -->
  <nav class="nav" id="nav">
    <div class="nav-inner">
      <a href="index.php" class="brand">
        <img src="assets/images/logo.png" alt="Sapto Argo Homestay Logo"
          width="48" height="48"
          style="width:48px;height:48px;object-fit:contain;display:inline-block;background:#fff;border-radius:50%;box-shadow:0 6px 20px rgba(212,176,76,0.4);border:3px solid #fff;margin-right:12px;vertical-align:middle;"
          onerror="this.style.display='none';"
        />
        Sapto Argo Homestay
      </a>
      <div class="menu">
        <a href="index.php">Beranda</a>
        <a href="tentang.php">Tentang</a>
        <a href="kamar.php">Kamar</a>
        <a href="galeri.php" class="active">Galeri</a>
        <a href="kontak.php">Kontak</a>
      </div>
      <div class="cta">
        <?php if ($isAdminLoggedIn): ?>
          <a class="btn btn-outline" href="admin/index.php">Admin Panel</a>
          <a class="btn btn-secondary" href="admin/logout.php">Logout</a>
        <?php elseif ($isUserLoggedIn): ?>
          <div class="user-menu">
            <button class="btn btn-outline user-profile-btn" id="userProfileBtn">
              <i class="fas fa-user"></i>
              <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
              <i class="fas fa-chevron-down ml-1"></i>
            </button>
            <div class="user-dropdown" id="userDropdown">
              <div class="dropdown-header">
                <div class="user-avatar">
                  <i class="fas fa-user-circle"></i>
                </div>
                <div class="user-info">
                  <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></div>
                  <div class="user-email"><?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?></div>
                </div>
              </div>
              <div class="dropdown-divider"></div>
              <a href="member/index.php" class="dropdown-item">
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
              </a>
              <a href="member/bookings.php" class="dropdown-item">
                <i class="fas fa-calendar-check"></i>
                Riwayat Pemesanan
              </a>
              <a href="member/profile.php" class="dropdown-item">
                <i class="fas fa-user-edit"></i>
                Edit Profile
              </a>
              <div class="dropdown-divider"></div>
              <a href="member/logout.php" class="dropdown-item logout">
                <i class="fas fa-sign-out-alt"></i>
                Logout
              </a>
            </div>
          </div>
        <?php else: ?>
          <a class="btn btn-outline" href="login.php">Login</a>
          <a class="btn btn-primary" href="register.php">Daftar</a>
        <?php endif; ?>
        <button class="burger" id="burger" aria-label="Buka menu">☰</button>
      </div>
    </div>
      <div class="mobile" id="mobile">
        <a href="index.php">Beranda</a>
        <a href="tentang.php">Tentang</a>
        <a href="kamar.php">Kamar</a>
        <a href="galeri.php">Galeri</a>
        <a href="kontak.php">Kontak</a>
        <?php if ($isAdminLoggedIn): ?>
          <a href="admin/index.php">Admin Panel</a>
          <a href="admin/logout.php">Logout</a>
        <?php elseif ($isUserLoggedIn): ?>
          <a href="member/index.php">Akun Saya</a>
          <a href="member/logout.php">Logout</a>
        <?php else: ?>
          <a href="login.php">Login</a>
          <a href="register.php">Daftar</a>
        <?php endif; ?>
      </div>
  </nav>

  <!-- HERO -->
  <header class="hero">
    <div class="hero-bg"></div>
    <div class="hero-inner">
      <h1>Galeri Kami</h1>
      <p>Nikmati keindahan dan kenyamanan Sapto Argo Homestay melalui koleksi foto eksklusif kami.</p>
    </div>
  </header>

  <!-- GALLERY -->
  <section class="gallery-container">
    <div class="container">
      <!-- Categories -->
      <div class="categories" data-aos="fade-up">
        <button class="category-btn active" data-category="all">Semua</button>
        <button class="category-btn" data-category="kamar">Kamar</button>
        <button class="category-btn" data-category="fasilitas">Fasilitas</button>
        <button class="category-btn" data-category="alam">Alam</button>
      </div>

      <?php if (empty($gallery)): ?>
        <div style="text-align: center; padding: 3rem; color: var(--muted);">
          <div style="font-size: 4rem; margin-bottom: 1rem;">📷</div>
          <h2>Galeri sedang disiapkan</h2>
          <p>Segera akan kami update dengan foto-foto terbaru dari Sapto Argo Homestay.</p>
        </div>
      <?php else: ?>
        <!-- Gallery Grid -->
        <div class="gallery-grid" id="galleryGrid">
          <?php foreach ($gallery as $item): ?>
            <div class="gallery-item" data-category="<?php echo htmlspecialchars($item['category'] ?? 'kamar'); ?>" data-aos="fade-up">
              <img src="<?php echo htmlspecialchars($item['image_path'] ?? 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=1000'); ?>"
                   alt="<?php echo htmlspecialchars($item['title']); ?>"
                   class="gallery-image" />
              <div class="gallery-overlay">
                <h3 class="gallery-title"><?php echo htmlspecialchars($item['title'] ?? 'Untitled'); ?></h3>
                <p class="gallery-description"><?php echo htmlspecialchars($item['description'] ?? 'No description available'); ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- MODAL -->
  <div class="modal" id="imageModal">
    <button class="modal-close" id="modalClose">×</button>
    <img id="modalImage" class="modal-image" src="" alt="Gallery Image" />
  </div>

  <!-- FOOTER -->
  <footer style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #94a3b8; padding: 4rem 0 2rem;">
    <div class="container">
      <div style="display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 3rem; margin-bottom: 3rem;">
        <div>
          <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.5rem;">
            <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #059669 0%, #10b981 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
              <span style="color: white; font-weight: 800; font-size: 1.25rem;">S</span>
            </div>
            <h3 style="color: #f1f5f9; font-size: 1.5rem; font-weight: 700; margin: 0;">Sapto Argo</h3>
          </div>
          <p style="color: #94a3b8; line-height: 1.7; font-size: 1rem; margin-bottom: 2rem;">Homestay modern bernuansa alam yang menghadirkan pengalaman menginap autentik dengan pelayanan terbaik untuk istirahat Anda di Yogyakarta.</p>
          <div style="display: flex; gap: 1rem;">
            <a href="#" style="width: 40px; height: 40px; background: rgba(59, 130, 246, 0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #3b82f6; text-decoration: none; transition: all 0.3s ease;">
              <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M24 4.557c-.883.392-1.832.656-2.828.775 1.017-.609 1.798-1.574 2.165-2.724-.951.564-2.005.974-3.127 1.195-.897-.957-2.178-1.555-3.594-1.555-3.179 0-5.515 2.966-4.797 6.045-4.091-.205-7.719-2.165-10.148-5.144-1.29 2.213-.669 5.108 1.523 6.574-.806-.026-1.566-.247-2.229-.616-.054 2.281 1.581 4.415 3.949 4.89-.693.188-1.452.232-2.224.084.626 1.956 2.444 3.379 4.6 3.419-2.07 1.623-4.678 2.348-7.29 2.04 2.179 1.397 4.768 2.212 7.548 2.212 9.142 0 14.307-7.721 13.995-14.646.962-.695 1.797-1.562 2.457-2.549z"/></svg>
            </a>
            <a href="#" style="width: 40px; height: 40px; background: rgba(59, 130, 246, 0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #3b82f6; text-decoration: none; transition: all 0.3s ease;">
              <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M22.46 6c-.77.35-1.6.58-2.46.69.88-.53 1.56-1.37 1.88-2.38-.83.5-1.75.85-2.72 1.05C18.37 4.5 17.26 4 16 4c-2.35 0-4.27 1.92-4.27 4.29 0 .34.04.67.11.98C8.28 9.09 5.11 7.38 3 4.79c-.37.63-.58 1.37-.58 2.15 0 1.49.75 2.81 1.91 3.56-.71 0-1.37-.2-1.95-.5v.03c0 2.08 1.48 3.82 3.44 4.21a4.22 4.22 0 0 1-1.93.07 4.28 4.28 0 0 0 4 2.98 8.521 8.521 0 0 1-5.33 1.84c-.34 0-.68-.02-1.02-.06C3.44 20.29 5.7 21 8.12 21 16 21 20.33 14.46 20.33 8.79c0-.19 0-.37-.01-.56.84-.6 1.56-1.36 2.14-2.23z"/></svg>
            </a>
            <a href="#" style="width: 40px; height: 40px; background: rgba(59, 130, 246, 0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #3b82f6; text-decoration: none; transition: all 0.3s ease;">
              <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.174-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.097.118.112.221.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.402.165-1.495-.69-2.433-2.878-2.433-4.646 0-3.776 2.748-7.252 7.92-7.252 4.158 0 7.392 2.967 7.392 6.923 0 4.135-2.607 7.462-6.233 7.462-1.214 0-2.357-.629-2.758-1.379l-.749 2.848c-.269 1.045-1.004 2.352-1.498 3.146 1.123.345 2.306.535 3.55.535 6.624 0 11.99-5.367 11.99-11.987C24.007 5.367 18.641.001 12.017.001z"/></svg>
            </a>
          </div>
        </div>
        <div>
          <h4 style="color: #f1f5f9; font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem;">Navigasi</h4>
          <div style="display: flex; flex-direction: column; gap: 0.75rem;">
            <a href="index.php" style="color: #94a3b8; text-decoration: none; font-weight: 500; transition: color 0.3s ease; padding: 0.25rem 0;">Beranda</a>
            <a href="tentang.php" style="color: #94a3b8; text-decoration: none; font-weight: 500; transition: color 0.3s ease; padding: 0.25rem 0;">Tentang Kami</a>
            <a href="kamar.php" style="color: #94a3b8; text-decoration: none; font-weight: 500; transition: color 0.3s ease; padding: 0.25rem 0;">Kamar & Fasilitas</a>
            <a href="galeri.php" style="color: #94a3b8; text-decoration: none; font-weight: 500; transition: color 0.3s ease; padding: 0.25rem 0;">Galeri</a>
            <a href="kontak.php" style="color: #94a3b8; text-decoration: none; font-weight: 500; transition: color 0.3s ease; padding: 0.25rem 0;">Kontak</a>
          </div>
        </div>
        <div>
          <h4 style="color: #f1f5f9; font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem;">Kontak</h4>
          <div style="display: flex; flex-direction: column; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
              <div style="width: 24px; height: 24px; background: #059669; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <svg width="12" height="12" fill="white" viewBox="0 0 24 24"><path d="M20.01 15.38c-1.23 0-2.42-.2-3.53-.56-.35-.12-.74-.03-1.01.24l-1.57 1.97c-2.83-1.35-5.48-3.9-6.89-6.83l1.95-1.66c.27-.28.35-.67.24-1.02-.37-1.11-.56-2.3-.56-3.53 0-.54-.45-.99-.99-.99H4.19C3.65 3 3 3.24 3 3.99 3 13.28 10.73 21 20.01 21c.71 0 .99-.63.99-1.18v-3.45c0-.54-.45-.99-.99-.99z"/></svg>
              </div>
              <span style="color: #94a3b8; font-weight: 500;">+62 812-3456-7890</span>
            </div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
              <div style="width: 24px; height: 24px; background: #2563eb; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <svg width="12" height="12" fill="white" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
              </div>
              <span style="color: #94a3b8; font-weight: 500;">info@saptoargo.com</span>
            </div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
              <div style="width: 24px; height: 24px; background: #dc2626; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <svg width="12" height="12" fill="white" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
              </div>
              <span style="color: #94a3b8; font-weight: 500;">Jl. Sapto Argo No. 123<br>Yogyakarta</span>
            </div>
          </div>
        </div>
        <div>
          <h4 style="color: #f1f5f9; font-size: 1.125rem; font-weight: 600; margin-bottom: 1.5rem;">Layanan</h4>
          <div style="display: flex; flex-direction: column; gap: 0.75rem;">
            <div style="padding: 0.75rem; background: rgba(5, 150, 105, 0.1); border-radius: 0.5rem; border-left: 3px solid #059669;">
              <div style="font-weight: 600; color: #10b981; font-size: 0.875rem;">Check-in 24 Jam</div>
              <div style="color: #94a3b8; font-size: 0.8rem;">Fleksibel sesuai kebutuhan</div>
            </div>
            <div style="padding: 0.75rem; background: rgba(37, 99, 235, 0.1); border-radius: 0.5rem; border-left: 3px solid #2563eb;">
              <div style="font-weight: 600; color: #3b82f6; font-size: 0.875rem;">WiFi Super Cepat</div>
              <div style="color: #94a3b8; font-size: 0.8rem;">Koneksi stabil di seluruh area</div>
            </div>
            <div style="padding: 0.75rem; background: rgba(220, 38, 38, 0.1); border-radius: 0.5rem; border-left: 3px solid #dc2626;">
              <div style="font-weight: 600; color: #ef4444; font-size: 0.875rem;">Parkir Gratis</div>
              <div style="color: #94a3b8; font-size: 0.8rem;">Area parkir yang aman</div>
            </div>
          </div>
        </div>
      </div>

      <div style="border-top: 1px solid #334155; padding-top: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div style="color: #64748b; font-size: 0.9rem;">
          &copy; <script>document.write(new Date().getFullYear())</script> Sapto Argo Homestay. Dibuat dengan ❤️ untuk kenyamanan Anda.
        </div>
        <div style="display: flex; gap: 2rem;">
          <a href="#" style="color: #64748b; text-decoration: none; font-size: 0.9rem; transition: color 0.3s ease;">Kebijakan Privasi</a>
          <a href="#" style="color: #64748b; text-decoration: none; font-size: 0.9rem; transition: color 0.3s ease;">Syarat & Ketentuan</a>
        </div>
      </div>
    </div>
  </footer>

  <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
  <script>
    // Navbar scroll & mobile menu
    (function(){
      const nav = document.getElementById('nav');
      const burger = document.getElementById('burger');
      const mobile = document.getElementById('mobile');
      window.addEventListener('scroll',()=>{
        if (window.scrollY > 10) nav.classList.add('scrolled');
        else nav.classList.remove('scrolled');
      });
      burger.addEventListener('click',()=> mobile.classList.toggle('open'));
      document.querySelectorAll('#mobile a').forEach(a=>a.addEventListener('click',()=> mobile.classList.remove('open')));
    })();

    // Initialize user dropdown functionality
    document.addEventListener('DOMContentLoaded', function() {
      const userProfileBtn = document.getElementById('userProfileBtn');
      if (userProfileBtn) {
        userProfileBtn.addEventListener('click', function(e) {
          e.preventDefault();
          toggleUserDropdown();
        });
      }
    });

    // AOS init
    AOS.init({duration: 900, once: true, offset: 80});

    // Modal functions
    function openModal(imageSrc) {
      document.getElementById('modalImage').src = imageSrc;
      document.getElementById('imageModal').classList.add('open');
    }

    function closeModal() {
      document.getElementById('imageModal').classList.remove('open');
    }

    // Close modal when clicking outside image
    document.getElementById('imageModal').addEventListener('click', function(e) {
      if (e.target === this) {
        closeModal();
      }
    });

    // User dropdown toggle
    function toggleUserDropdown() {
      const dropdown = document.getElementById('userDropdown');
      dropdown.classList.toggle('show');
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
      const userMenu = document.querySelector('.user-menu');
      const dropdown = document.getElementById('userDropdown');
      if (userMenu && dropdown && !userMenu.contains(e.target)) {
        dropdown.classList.remove('show');
      }
    });

    // Filter gallery
    function filterGallery(category) {
      const buttons = document.querySelectorAll('.category-btn');
      buttons.forEach(btn => btn.classList.remove('active'));

      // Find the clicked button and add active class
      const activeButton = document.querySelector(`[data-category="${category}"]`);
      if (activeButton) {
        activeButton.classList.add('active');
      }

      const items = document.querySelectorAll('.gallery-item');
      if (category === 'all') {
        items.forEach(item => item.style.display = 'block');
      } else {
        items.forEach(item => {
          if (item.dataset.category === category) {
            item.style.display = 'block';
          } else {
            item.style.display = 'none';
          }
        });
      }
    }

    // Initialize gallery functionality with proper event listeners
    document.addEventListener('DOMContentLoaded', function() {
      // Category filter buttons
      const categoryButtons = document.querySelectorAll('.category-btn');
      categoryButtons.forEach(button => {
        button.addEventListener('click', function() {
          const category = this.getAttribute('data-category');
          filterGallery(category);
        });
      });

      // Gallery modal functionality
      const galleryItems = document.querySelectorAll('.gallery-item');
      galleryItems.forEach(item => {
        item.addEventListener('click', function() {
          const imageSrc = this.querySelector('.gallery-image').src;
          openModal(imageSrc);
        });
      });

      // Modal close functionality
      const modalClose = document.getElementById('modalClose');
      if (modalClose) {
        modalClose.addEventListener('click', closeModal);
      }

      // Close modal when clicking outside image
      const modal = document.getElementById('imageModal');
      if (modal) {
        modal.addEventListener('click', function(e) {
          if (e.target === this) {
            closeModal();
          }
        });
      }
    });
  </script>
</body>
</html>
