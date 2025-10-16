<?php
require_once __DIR__ . '/config/database.php';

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
  <title>Tentang Kami - Sapto Argo Homestay</title>
  <meta name="description" content="Pelajari lebih lanjut tentang Sapto Argo Homestay, filosofi, dan komitmen kami untuk memberikan pengalaman menginap terbaik." />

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

    /* CONTENT SECTIONS */
    .content-section{padding:4rem 0}
    .sec-head{text-align:center;margin-bottom:3rem}
    .title{font-size:2rem;color:var(--primary);font-weight:800;margin:0 0 .6rem}
    .subtitle{color:var(--muted);max-width:680px;margin:0 auto}

    .grid{display:grid;gap:2rem}
    .grid-3{grid-template-columns:repeat(3,minmax(0,1fr))}
    .grid-2{grid-template-columns:repeat(2,minmax(0,1fr))}

    .card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:2rem;border:1px solid #eef0ea}
    .card h3{margin:0 0 1rem;color:var(--primary);font-size:1.2rem}
    .card p{margin:0;line-height:1.7}

    .values-grid{display:grid;gap:1.5rem;margin:3rem 0}
    .value-item{text-align:center;padding:2rem;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow)}
    .value-icon{font-size:3rem;margin-bottom:1rem}
    .value-item h3{margin:0 0 .5rem;color:var(--primary);font-size:1.3rem}
    .value-item p{margin:0;color:var(--muted)}

    .team-grid{display:grid;gap:2rem;margin:3rem 0}
    .team-member{text-align:center;padding:2rem;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow)}
    .member-avatar{width:120px;height:120px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:var(--white);font-size:3rem;margin:0 auto 1rem;font-weight:800}
    .member-name{font-size:1.3rem;font-weight:700;color:var(--primary);margin:0 0 .3rem}
    .member-role{color:var(--secondary);font-weight:600;margin:0 0 1rem}
    .member-desc{margin:0;color:var(--muted);line-height:1.6}

    /* STATS */
    .stats{background:linear-gradient(135deg, var(--primary), var(--secondary));color:var(--white);padding:4rem 0;text-align:center}
    .stats-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:2rem}
    .stat-item h2{font-size:2.5rem;font-weight:800;margin:0 0 .5rem}
    .stat-item p{margin:0;font-size:1.1rem;opacity:.9}

    /* RESPONSIVE */
    @media (max-width: 992px){
      .grid-3{grid-template-columns:repeat(2,minmax(0,1fr))}
      .stats-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    }
    @media (max-width: 768px){
      .menu{display:none}
      .burger{display:block}
      .grid-3,.grid-2{grid-template-columns:1fr}
      .stats-grid{grid-template-columns:1fr}
      .hero{min-height:50vh}
      .hero-inner{padding:3rem 0}
    }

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
        <a href="tentang.php" class="active">Tentang</a>
        <a href="kamar.php">Kamar</a>
        <a href="galeri.php">Galeri</a>
        <a href="kontak.php">Kontak</a>
      </div>
      <div class="cta">
        <?php if ($isAdminLoggedIn): ?>
          <a class="btn btn-outline" href="admin/index.php">Admin Panel</a>
          <a class="btn btn-secondary" href="admin/logout.php">Logout</a>
        <?php elseif ($isUserLoggedIn): ?>
          <div class="user-menu">
            <button class="btn btn-outline user-profile-btn" onclick="toggleUserDropdown()">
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

  <!-- HERO -->
  <header class="hero">
    <div class="hero-bg"></div>
    <div class="hero-inner">
      <h1>Tentang Kami</h1>
      <p>Mengenal lebih dekat Sapto Argo Homestay, tempat di mana kenyamanan bertemu dengan keindahan alam Yogyakarta.</p>
    </div>
  </header>

  <!-- STORY SECTION -->
  <section class="content-section">
    <div class="container">
      <div class="sec-head" data-aos="fade-up">
        <h2 class="title">Cerita Kami</h2>
        <p class="subtitle">Perjalanan Sapto Argo Homestay dari mimpi sederhana menjadi destinasi menginap pilihan di Yogyakarta.</p>
      </div>

      <div class="grid grid-2" data-aos="fade-up" data-aos-delay="100">
        <div class="card">
          <h3>🏡 Awal Mula</h3>
          <p>Berdiri sejak 2020, Sapto Argo Homestay lahir dari visi sederhana: menciptakan ruang istirahat yang nyaman dan autentik bagi para pelancong yang ingin merasakan hangatnya keramahan Yogyakarta.</p>
        </div>
        <div class="card">
          <h3>🌿 Filosofi</h3>
          <p>Kami percaya bahwa menginap bukan hanya tentang tempat tidur, tapi tentang pengalaman. Setiap sudut homestay kami rancang untuk memberikan ketenangan dan kedamaian yang Anda cari.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- VALUES SECTION -->
  <section class="content-section">
    <div class="container">
      <div class="sec-head" data-aos="fade-up">
        <h2 class="title">Nilai Kami</h2>
        <p class="subtitle">Prinsip-prinsip yang menjadi fondasi dalam setiap layanan dan pengalaman yang kami berikan.</p>
      </div>

      <div class="values-grid">
        <div class="value-item" data-aos="fade-up">
          <div class="value-icon">🤝</div>
          <h3>Keramahan</h3>
          <p>Kami menyambut setiap tamu seperti keluarga, dengan senyuman tulus dan pelayanan hangat yang membuat Anda merasa di rumah sendiri.</p>
        </div>
        <div class="value-item" data-aos="fade-up" data-aos-delay="100">
          <div class="value-icon">✨</div>
          <h3>Kualitas</h3>
          <p>Setiap detail diperhatikan dengan standar tinggi, dari kebersihan kamar hingga fasilitas pendukung untuk memastikan pengalaman menginap terbaik.</p>
        </div>
        <div class="value-item" data-aos="fade-up" data-aos-delay="200">
          <div class="value-icon">🌱</div>
          <h3>Keberlanjutan</h3>
          <p>Kami berkomitmen pada praktik ramah lingkungan, melestarikan keindahan alam Yogyakarta untuk generasi mendatang.</p>
        </div>
      </div>
    </div>
  </section>

  <!-- STATS SECTION -->
  <section class="stats">
    <div class="container">
      <div class="stats-grid">
        <div class="stat-item" data-aos="fade-up">
          <h2>4+</h2>
          <p>Tahun Melayani</p>
        </div>
        <div class="stat-item" data-aos="fade-up" data-aos-delay="100">
          <h2>500+</h2>
          <p>Tamu Puas</p>
        </div>
        <div class="stat-item" data-aos="fade-up" data-aos-delay="200">
          <h2>12</h2>
          <p>Kamar Nyaman</p>
        </div>
        <div class="stat-item" data-aos="fade-up" data-aos-delay="300">
          <h2>24/7</h2>
          <p>Layanan Resepsionis</p>
        </div>
      </div>
    </div>
  </section>

  <!-- TEAM SECTION -->
  <section class="content-section">
    <div class="container">
      <div class="sec-head" data-aos="fade-up">
        <h2 class="title">Tim Kami</h2>
        <p class="subtitle">Orang-orang di balik senyuman dan pelayanan hangat Sapto Argo Homestay.</p>
      </div>

      <div class="team-grid">
        <div class="team-member" data-aos="fade-up">
          <div class="member-avatar">SA</div>
          <div class="member-name">Sapto Argo</div>
          <div class="member-role">Founder & Owner</div>
          <p class="member-desc">Pendiri dengan visi menciptakan homestay terbaik di Yogyakarta, dengan pengalaman lebih dari 10 tahun di industri hospitality.</p>
        </div>
        <div class="team-member" data-aos="fade-up" data-aos-delay="100">
          <div class="member-avatar">SR</div>
          <div class="member-name">Sari Rahayu</div>
          <div class="member-role">Guest Relations</div>
          <p class="member-desc">Ahli dalam membuat tamu merasa seperti di rumah sendiri, dengan keramahan dan perhatian pada setiap detail kebutuhan tamu.</p>
        </div>
        <div class="team-member" data-aos="fade-up" data-aos-delay="200">
          <div class="member-avatar">BP</div>
          <div class="member-name">Budi Prasetyo</div>
          <div class="member-role">Facility Manager</div>
          <p class="member-desc">Memastikan semua fasilitas dalam kondisi prima, dari kebersihan kamar hingga perawatan taman yang indah.</p>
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

    // AOS init
    AOS.init({duration: 900, once: true, offset: 80});
  </script>
</body>
</html>
