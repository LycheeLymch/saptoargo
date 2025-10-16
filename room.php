<?php
require_once __DIR__ . '/config/database.php';

// Check if room ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: kamar.php');
    exit();
}

$room_id = (int)$_GET['id'];

// Fetch room details from database
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ? AND available = 1");
$stmt->bind_param('i', $room_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    $conn->close();
    header('Location: kamar.php');
    exit();
}

$conn->close();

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
  <title><?php echo htmlspecialchars($room['name']); ?> - Sapto Argo Homestay</title>
  <meta name="description" content="<?php echo htmlspecialchars($room['description']); ?>" />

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

    /* ROOM DETAIL */
    .room-detail{display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:start}
    .room-gallery{position:relative}
    .room-main-img{width:100%;height:400px;object-fit:cover;border-radius:var(--radius);box-shadow:var(--shadow)}
    .room-thumbnails{display:grid;grid-template-columns:repeat(4,1fr);gap:.75rem;margin-top:1rem}
    .room-thumbnail{width:100%;height:80px;object-fit:cover;border-radius:8px;cursor:pointer;transition:.2s;opacity:.7}
    .room-thumbnail.active{opacity:1;border:3px solid var(--secondary)}
    .room-info h1{margin:0 0 1rem;color:var(--primary);font-size:2rem}
    .room-price{font-size:1.5rem;font-weight:800;color:var(--secondary);margin-bottom:1.5rem}
    .room-description{margin-bottom:2rem;line-height:1.7}
    .room-amenities{margin-bottom:2rem}
    .room-amenities h3{margin:0 0 1rem;color:var(--primary)}
    .amenity-list{display:grid;grid-template-columns:repeat(2,1fr);gap:.5rem}
    .amenity{display:flex;align-items:center;gap:.5rem;padding:.5rem 0}
    .amenity::before{content:'✓';color:var(--secondary);font-weight:800}
    .room-actions{display:flex;gap:1rem;flex-wrap:wrap}
    .btn-book{background:linear-gradient(135deg,var(--secondary),#66bb6a);color:var(--white);padding:1rem 2rem;border-radius:8px;font-weight:600;transition:.2s;font-size:1.1rem}
    .btn-book:hover{box-shadow:0 8px 20px rgba(67,160,71,.3);transform:translateY(-2px)}
    .btn-back{background:var(--primary);color:var(--white);padding:1rem 2rem;border-radius:8px;font-weight:600;transition:.2s;font-size:1.1rem}
    .btn-back:hover{box-shadow:0 8px 20px rgba(27,94,32,.3);transform:translateY(-2px)}

    /* RESPONSIVE */
    @media (max-width: 992px){
      .room-detail{grid-template-columns:1fr;gap:2rem}
    }
    @media (max-width: 768px){
      .menu{display:none}
      .burger{display:block}
      .room-actions{flex-direction:column}
      .room-thumbnails{grid-template-columns:repeat(3,1fr)}
    }
    @media (max-width: 480px){
      section{padding:3rem 0}
      .room-thumbnails{grid-template-columns:repeat(2,1fr)}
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
        <a href="kamar.php">Kamar</a>
        <a href="#gallery">Galeri</a>
        <a href="#contact">Kontak</a>
      </div>
      <div class="cta">
        <?php if ($isAdminLoggedIn): ?>
          <a class="btn btn-outline" href="admin/index.php">Admin Panel</a>
          <a class="btn btn-secondary" href="admin/logout.php">Logout</a>
        <?php elseif ($isUserLoggedIn): ?>
          <a class="btn btn-outline" href="member/index.php">Akun Saya</a>
          <a class="btn btn-secondary" href="member/logout.php">Logout</a>
        <?php else: ?>
          <a class="btn btn-outline" href="login.php">Login</a>
          <a class="btn btn-primary" href="register.php">Daftar</a>
        <?php endif; ?>
        <button class="burger" id="burger" aria-label="Buka menu">☰</button>
      </div>
    </div>
      <div class="mobile" id="mobile">
        <a href="index.php">Beranda</a>
        <a href="kamar.php">Kamar</a>
        <a href="#gallery">Galeri</a>
        <a href="#contact">Kontak</a>
        <?php if ($isAdminLoggedIn): ?>
          <a href="admin/index.php" onclick="event.stopPropagation()">Admin Panel</a>
          <a href="admin/logout.php" onclick="event.stopPropagation()">Logout</a>
        <?php elseif ($isUserLoggedIn): ?>
          <a href="member/index.php" onclick="event.stopPropagation()">Akun Saya</a>
          <a href="member/logout.php" onclick="event.stopPropagation()">Logout</a>
        <?php else: ?>
          <a href="login.php" onclick="event.stopPropagation()">Login</a>
          <a href="register.php" onclick="event.stopPropagation()">Daftar</a>
        <?php endif; ?>
      </div>
  </nav>

  <!-- ROOM DETAIL -->
  <section style="padding-top: 8rem;">
    <div class="container">
      <div class="room-detail">
        <!-- Room Gallery -->
        <div class="room-gallery">
          <img src="<?php echo htmlspecialchars($room['image'] ?: 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=1000'); ?>"
               alt="<?php echo htmlspecialchars($room['name']); ?>"
               class="room-main-img"
               id="mainImage" />

          <?php if (!empty($room['gallery_images'])): ?>
          <div class="room-thumbnails">
            <img src="<?php echo htmlspecialchars($room['image'] ?: 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=1000'); ?>"
                 alt="<?php echo htmlspecialchars($room['name']); ?>"
                 class="room-thumbnail active"
                 onclick="changeImage(this.src)" />
            <?php
            $gallery_images = explode(',', $room['gallery_images']);
            foreach ($gallery_images as $img):
              if (!empty(trim($img))):
            ?>
              <img src="<?php echo htmlspecialchars(trim($img)); ?>"
                   alt="<?php echo htmlspecialchars($room['name']); ?>"
                   class="room-thumbnail"
                   onclick="changeImage(this.src)" />
            <?php
              endif;
            endforeach;
            ?>
          </div>
          <?php endif; ?>
        </div>

        <!-- Room Info -->
        <div class="room-info">
          <h1><?php echo htmlspecialchars($room['name']); ?></h1>
          <div class="room-price">Rp <?php echo number_format($room['price'], 0, ',', '.'); ?> <small>/ malam</small></div>
          <div class="room-description">
            <?php echo htmlspecialchars($room['description']); ?>
          </div>

          <!-- Amenities -->
          <div class="room-amenities">
            <h3>Fasilitas Kamar</h3>
            <div class="amenity-list">
              <?php
              $amenities = explode(',', $room['amenities'] ?? 'WiFi,AC,TV,Kamar Mandi Dalam,Perlengkapan Mandi');
              foreach ($amenities as $amenity):
              ?>
                <div class="amenity"><?php echo htmlspecialchars(trim($amenity)); ?></div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- Actions -->
          <div class="room-actions">
            <a href="kamar.php" class="btn btn-back">← Kembali ke Kamar</a>
            <?php if ($isUserLoggedIn): ?>
              <a href="booking.php?room_id=<?php echo $room['id']; ?>" class="btn btn-book">Pesan Kamar Ini</a>
            <?php else: ?>
              <a href="login.php?redirect=booking.php?room_id=<?php echo $room['id']; ?>" class="btn btn-book">Login untuk Pesan</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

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

    // AOS init
    AOS.init({duration: 900, once: true, offset: 80});

    // Image gallery
    function changeImage(src) {
      document.getElementById('mainImage').src = src;
      document.querySelectorAll('.room-thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
      });
      event.target.classList.add('active');
    }
  </script>
</body>
</html>
