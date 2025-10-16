<?php
require_once __DIR__ . '/config/database.php';
initDatabase(); // Ensure DB exists

// Fetch rooms from database
$conn = getDBConnection();
$roomsResult = $conn->query("SELECT * FROM rooms WHERE available = 1 ORDER BY price ASC LIMIT 3");
$rooms = [];
while ($row = $roomsResult->fetch_assoc()) {
    $rooms[] = $row;
}

// Fetch gallery from database
$galleryResult = $conn->query("SELECT * FROM gallery ORDER BY uploaded_at DESC LIMIT 4");
$gallery = [];
while ($row = $galleryResult->fetch_assoc()) {
    $gallery[] = $row;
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
  <title>Sapto Argo Homestay — Nyaman & Modern</title>
  <meta name="description" content="Sapto Argo Homestay: pengalaman menginap nyaman, modern, dan strategis. Kamar bersih, fasilitas lengkap, staf ramah." />

  <!-- Fonts & Icons -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- AOS & GSAP -->
  <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

  <style>
    :root{
      --primary:#1b5e20;      /* deep green */
      --secondary:#43a047;    /* leaf green */
      --gold:#d4b04c;         /* soft gold */
      --ink:#1f2937;          /* text */
      --muted:#6b7280;        /* secondary text */
      --bg:#faf7ef;           /* cream */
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
    .brand-badge{width:36px;height:36px;border-radius:50%;background:radial-gradient(circle at 30% 30%, var(--gold), var(--primary));box-shadow:0 6px 16px rgba(212,176,76,.35)}
    .menu{display:flex;gap:1.25rem;justify-content:center;align-items:center}
    .menu a{color:var(--white);text-decoration:none;font-weight:600;position:relative}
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

    /* HERO */
    .hero{min-height:100vh;display:grid;place-items:center;position:relative;color:var(--white);text-align:center;overflow:hidden}
    .hero-bg{position:absolute;inset:0;background:url('https://images.unsplash.com/photo-1566073771259-6a8506099945?w=1920&q=80&auto=format&fit=crop') center/cover no-repeat;z-index:0;transform:scale(1.1)}
    .hero-overlay{position:absolute;inset:0;background:linear-gradient(135deg, rgba(0,0,0,.65), rgba(0,0,0,.45));z-index:1}
    .hero-inner{position:relative;z-index:2;width:var(--container);padding:7rem 0 4rem}
    .badge{display:inline-flex;align-items:center;gap:.5rem;padding:.5rem 1rem;border-radius:999px;border:1px solid rgba(255,255,255,.35);backdrop-filter:blur(6px);opacity:0}
    .h1{font-size:clamp(2rem,5vw,3.5rem);margin:.8rem 0 1rem;font-weight:800}
    .hero-line{display:block;opacity:0}
    .hero-highlight{background:linear-gradient(135deg,#ffd700,#d4b04c);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
    .p-lg{max-width:900px;margin:0 auto 2rem;color:#e5efe6;line-height:1.8;opacity:0}
    .hero-cta{display:flex;gap:.8rem;justify-content:center;flex-wrap:wrap}
    .hero-btn{opacity:0;transform:translateY(20px)}
    .hero-float{position:absolute;border-radius:50%;background:radial-gradient(circle,rgba(212,176,76,.12),transparent);pointer-events:none;z-index:1}
    .hero-float-1{width:300px;height:300px;top:10%;right:5%;animation:float1 8s ease-in-out infinite}
    .hero-float-2{width:200px;height:200px;bottom:15%;left:8%;animation:float2 10s ease-in-out infinite}
    .hero-float-3{width:150px;height:150px;top:40%;left:15%;animation:float3 12s ease-in-out infinite}
    @keyframes float1{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(-30px,-30px) scale(1.1)}}
    @keyframes float2{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(20px,20px) scale(1.15)}}
    @keyframes float3{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(-15px,25px) scale(1.08)}}

    /* SECTION */
    section{padding:5rem 0}
    .container{width:var(--container);margin-inline:auto}
    .sec-head{text-align:center;margin-bottom:2.25rem}
    .title{font-size:2rem;color:var(--primary);font-weight:800;margin:0 0 .6rem}
    .subtitle{color:var(--muted);max-width:680px;margin:0 auto}

    /* FEATURES */
    .grid{display:grid;gap:1.25rem}
    .grid-3{grid-template-columns:repeat(3,minmax(0,1fr))}
    .card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:1.5rem;border:1px solid #eef0ea}
    .card h3{margin:.5rem 0;color:var(--primary)}
    .icon{font-size:2rem}

    /* ROOMS */
    .room{overflow:hidden;padding:0}
    .room img{width:100%;height:220px;object-fit:cover;display:block}
    .room .body{padding:1rem 1.25rem}
    .price{font-weight:800;color:var(--secondary)}

    /* GALLERY */
    .gallery{display:grid;grid-template-columns:repeat(4, minmax(0,1fr));gap:.75rem}
    .gallery img{width:100%;height:180px;object-fit:cover;border-radius:10px}

    /* TESTIMONIALS */
    .quote{font-style:italic;color:#374151}

    /* FOOTER */
    footer{background:#0f2418;color:#c7d8cd;padding:3rem 0 1.5rem}
    .fgrid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1.25rem}
    .fgrid a{color:#c7d8cd;text-decoration:none}
    .copy{text-align:center;margin-top:1.5rem;color:#9fb2a7}

    /* RESPONSIVE */
    @media (max-width: 992px){
      .grid-3{grid-template-columns:repeat(2,minmax(0,1fr))}
      .gallery{grid-template-columns:repeat(3,minmax(0,1fr))}
    }
    @media (max-width: 768px){
      .menu{display:none}
      .burger{display:block}
      .gallery{grid-template-columns:repeat(2,minmax(0,1fr))}
      .fgrid{grid-template-columns:repeat(2,minmax(0,1fr))}
    }
    @media (max-width: 480px){
      .grid-3{grid-template-columns:1fr}
      .gallery{grid-template-columns:1fr}
      .fgrid{grid-template-columns:1fr}
    }
  </style>
</head>
<body>
  <!-- NAVBAR -->
  <nav class="nav" id="nav">
    <div class="nav-inner">
      <a href="#" class="brand">
        <img src="assets/images/logo.png" alt="Sapto Argo Homestay Logo"
          width="48" height="48"
          style="width:48px;height:48px;object-fit:contain;display:inline-block;background:#fff;border-radius:50%;box-shadow:0 6px 20px rgba(212,176,76,0.4);border:3px solid #fff;margin-right:12px;vertical-align:middle;"
          onerror="this.style.display='none';"
        />
        Sapto Argo Homestay
      </a>
      <div class="menu">
        <a href="/">Beranda</a>
        <a href="tentang.php">Tentang</a>
        <a href="kamar.php">Kamar</a>
        <a href="galeri.php">Galeri</a>
        <a href="kontak.php">Kontak</a>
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
        <a href="/">Beranda</a>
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
  <header class="hero" id="hero">
    <div class="hero-bg" id="heroBg"></div>
    <div class="hero-overlay"></div>
    <div class="hero-inner">
      <span class="badge" id="heroBadge">✨ Pengalaman Menginap Premium</span>
      <h1 class="h1" id="heroTitle">
        <span class="hero-line">Sapto Argo</span>
        <span class="hero-line hero-highlight">Kenyamanan & Keindahan Alam</span>
      </h1>
      <p class="p-lg" id="heroSubtitle">Rasakan ketenangan dan keramahan khas Yogyakarta dengan kamar bersih, fasilitas lengkap, serta pelayanan hangat yang tulus.</p>
      <div class="hero-cta" id="heroCta">
        <a class="btn btn-primary hero-btn" href="kamar.php">Lihat Kamar</a>
        <a class="btn btn-outline hero-btn" href="kontak.php">Hubungi Kami</a>
      </div>
    </div>
    <!-- Floating decorative elements -->
    <div class="hero-float hero-float-1"></div>
    <div class="hero-float hero-float-2"></div>
    <div class="hero-float hero-float-3"></div>
  </header>

  <!-- ABOUT / FEATURES -->
  <section id="about">
    <div class="container">
      <div class="sec-head" data-aos="fade-up">
        <h2 class="title">Mengapa Memilih Kami</h2>
        <p class="subtitle">Kami menghadirkan perpaduan harmoni antara kenyamanan modern dan nuansa alam yang menenangkan.</p>
      </div>
      <div class="grid grid-3">
        <div class="card" data-aos="fade-up"><div class="icon">🏡</div><h3>Kamar Nyaman</h3><p>Kamar bersih dan rapi dengan pencahayaan natural, cocok untuk liburan maupun perjalanan bisnis.</p></div>
        <div class="card" data-aos="fade-up" data-aos-delay="100"><div class="icon">📶</div><h3>WiFi Cepat</h3><p>Koneksi stabil di seluruh area, menunjang produktivitas dan hiburan Anda.</p></div>
        <div class="card" data-aos="fade-up" data-aos-delay="200"><div class="icon">📍</div><h3>Lokasi Strategis</h3><p>Mudah diakses, dekat destinasi favorit, dan lingkungan yang tenang.</p></div>
      </div>
    </div>
  </section>

  <!-- ROOMS -->
  <section id="rooms">
    <div class="container">
      <div class="sec-head" data-aos="fade-up">
        <h2 class="title">Kamar Pilihan</h2>
        <p class="subtitle">Beberapa tipe kamar rekomendasi dengan nilai terbaik.</p>
      </div>
      <div class="grid grid-3">
        <?php foreach ($rooms as $idx => $room): ?>
        <article class="card room" data-aos="fade-up" data-aos-delay="<?php echo $idx * 100; ?>">
          <img src="<?php echo htmlspecialchars($room['image'] ?: 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=1000'); ?>" alt="<?php echo htmlspecialchars($room['name']); ?>" />
          <div class="body">
            <h3><?php echo htmlspecialchars($room['name']); ?></h3>
            <p><?php echo htmlspecialchars($room['description']); ?></p>
            <div class="price">Mulai Rp <?php echo number_format($room['price'], 0, ',', '.'); ?> / malam</div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- GALLERY -->
  <section id="gallery">
    <div class="container">
      <div class="sec-head" data-aos="fade-up">
        <h2 class="title">Galeri</h2>
        <p class="subtitle">Potret suasana terbaik dari Sapto Argo.</p>
      </div>
      <div class="gallery">
        <?php foreach ($gallery as $item): ?>
        <img data-aos="zoom-in" src="<?php echo htmlspecialchars($item['image_path'] ?? 'assets/images/gallery/placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($item['title'] ?? 'Gallery'); ?>"/>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- TESTIMONIALS -->
  <section id="testimonials">
    <div class="container">
      <div class="sec-head" data-aos="fade-up">
        <h2 class="title">Apa Kata Tamu</h2>
        <p class="subtitle">Testimoni asli dari tamu yang puas.</p>
      </div>
      <div class="grid grid-3">
        <div class="card" data-aos="fade-up"><h3>⭐️⭐️⭐️⭐️⭐️</h3><p class="quote">“Tempat yang nyaman, bersih, dan staf sangat ramah. Pasti kembali lagi!”</p><small>— Budi S.</small></div>
        <div class="card" data-aos="fade-up" data-aos-delay="100"><h3>⭐️⭐️⭐️⭐️</h3><p class="quote">“Kamar rapi, lokasi strategis, cocok untuk keluarga.”</p><small>— Siti N.</small></div>
        <div class="card" data-aos="fade-up" data-aos-delay="200"><h3>⭐️⭐️⭐️⭐️⭐️</h3><p class="quote">“Harga bersahabat, fasilitas lengkap. Recommended!”</p><small>— Andi R.</small></div>
      </div>
    </div>
  </section>

  <!-- CONTACT -->
  <section id="contact">
    <div class="container">
      <div class="sec-head" data-aos="fade-up">
        <h2 class="title">Hubungi Kami</h2>
        <p class="subtitle">Ada pertanyaan atau ingin memesan? Kirimkan pesan Anda.</p>
      </div>
      <div class="grid grid-3" style="grid-template-columns:2fr 1fr;gap:1.25rem">
        <form class="card" data-aos="fade-right" id="contactForm" onsubmit="handleContactSubmit(event)">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
            <div>
              <label>Nama</label>
              <input name="name" required style="width:100%;padding:.8rem 1rem;border:1px solid #e5e7eb;border-radius:10px"/>
            </div>
            <div>
              <label>Email</label>
              <input name="email" type="email" required style="width:100%;padding:.8rem 1rem;border:1px solid #e5e7eb;border-radius:10px"/>
            </div>
          </div>
          <div style="margin-top:.75rem">
            <label>Subjek</label>
            <input name="subject" required style="width:100%;padding:.8rem 1rem;border:1px solid #e5e7eb;border-radius:10px"/>
          </div>
          <div style="margin-top:.75rem">
            <label>Pesan</label>
            <textarea name="message" rows="5" required style="width:100%;padding:1rem;border:1px solid #e5e7eb;border-radius:10px;resize:vertical"></textarea>
          </div>
          <div style="margin-top:1rem;display:flex;gap:.5rem;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">Kirim Pesan</button>
            <a class="btn btn-outline" href="tel:+6281234567890">📞 +62 812-3456-7890</a>
          </div>
        </form>
        <aside class="card" data-aos="fade-left">
          <h3 style="margin:.2rem 0 1rem;color:var(--primary)">Informasi</h3>
          <p>📍 Jl. Sapto Argo No. 123, Yogyakarta</p>
          <p>✉️ info@saptoargo.com</p>
          <p>🕒 24/7 Resepsionis</p>
          <div style="margin-top:1rem;border-radius:10px;overflow:hidden">
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126571.77259049793!2d110.06114139726562!3d-7.5347936999999945!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7a8f00718be50b%3A0xefd5c5883175b3ab!2sMitra%20Karsa%20Utama!5e0!3m2!1sid!2sid!4v1760073245369!5m2!1sid!2sid" width="100%" height="220" style="border:0;border-radius:10px;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
          </div>
        </aside>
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
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <script>
    gsap.registerPlugin(ScrollTrigger);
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

    // GSAP Hero animations - Advanced
    const heroTl = gsap.timeline({defaults: {ease: 'power3.out'}});
    
    // Parallax background
    gsap.to('#heroBg', {
      yPercent: 30,
      ease: 'none',
      scrollTrigger: {
        trigger: '#hero',
        start: 'top top',
        end: 'bottom top',
        scrub: true
      }
    });

    // Hero entrance sequence
    heroTl
      .to('#heroBadge', {opacity: 1, y: 0, duration: 0.8, delay: 0.3})
      .to('.hero-line', {
        opacity: 1,
        y: 0,
        duration: 1,
        stagger: 0.2,
        ease: 'power4.out'
      }, '-=0.4')
      .to('#heroSubtitle', {
        opacity: 1,
        y: 0,
        duration: 0.8
      }, '-=0.5')
      .to('.hero-btn', {
        opacity: 1,
        y: 0,
        duration: 0.6,
        stagger: 0.15
      }, '-=0.4');

    // Floating elements animation
    gsap.to('.hero-float', {
      y: '+=20',
      duration: 2,
      ease: 'sine.inOut',
      stagger: 0.3,
      repeat: -1,
      yoyo: true
    });

    // Mouse parallax effect
    document.addEventListener('mousemove', (e) => {
      const moveX = (e.clientX - window.innerWidth / 2) * 0.01;
      const moveY = (e.clientY - window.innerHeight / 2) * 0.01;
      
      gsap.to('.hero-float-1', {x: moveX * 2, y: moveY * 2, duration: 1});
      gsap.to('.hero-float-2', {x: moveX * -1.5, y: moveY * -1.5, duration: 1});
      gsap.to('.hero-float-3', {x: moveX * 1, y: moveY * 1, duration: 1});
    });

    // Contact form handler
    async function handleContactSubmit(e) {
      e.preventDefault();
      const form = e.target;
      const formData = new FormData(form);
      const data = {
        name: formData.get('name'),
        email: formData.get('email'),
        subject: formData.get('subject'),
        message: formData.get('message')
      };

      try {
        const response = await fetch('api/contact.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify(data)
        });
        const result = await response.json();
        
        if (result.success) {
          alert('✅ ' + result.message);
          form.reset();
        } else {
          alert('❌ ' + result.message);
        }
      } catch (error) {
        alert('❌ Gagal mengirim pesan. Silakan coba lagi.');
      }
    }
  </script>
</body>
</html>