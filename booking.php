<?php
require_once __DIR__ . '/config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $redirect_url = isset($_GET['room_id']) ? '?redirect=booking.php?room_id=' . $_GET['room_id'] : '';
    header('Location: login.php' . $redirect_url);
    exit();
}

// Check if room ID is provided
if (!isset($_GET['room_id']) || !is_numeric($_GET['room_id'])) {
    header('Location: kamar.php');
    exit();
}

$room_id = (int)$_GET['room_id'];
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? '';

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

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

// Handle form submission
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $checkin_date = $_POST['checkin_date'] ?? '';
    $checkout_date = $_POST['checkout_date'] ?? '';
    $guests = (int)($_POST['guests'] ?? 1);
    $special_requests = sanitizeInput($_POST['special_requests'] ?? '');

    if (!$checkin_date || !$checkout_date) {
        $error = 'Tanggal check-in dan check-out wajib diisi!';
    } elseif (strtotime($checkin_date) >= strtotime($checkout_date)) {
        $error = 'Tanggal check-out harus setelah tanggal check-in!';
    } elseif (strtotime($checkin_date) < strtotime(date('Y-m-d'))) {
        $error = 'Tanggal check-in tidak boleh kurang dari hari ini!';
    } elseif ($guests < 1 || $guests > 10) {
        $error = 'Jumlah tamu harus antara 1-10 orang!';
    } else {
        // Calculate total price
        $checkin_time = strtotime($checkin_date);
        $checkout_time = strtotime($checkout_date);
        $nights = ($checkout_time - $checkin_time) / (60 * 60 * 24);

        if ($nights < 1) {
            $error = 'Minimal menginap 1 malam!';
        } else {
            $total_price = $room['price'] * $nights;

            // Save booking to database
            $conn = getDBConnection();
            $stmt = $conn->prepare("INSERT INTO bookings (user_id, room_id, guest_name, guest_email, guest_phone, check_in, check_out, guests, total_price, special_requests, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param('iissssiss', $user_id, $room_id, $user['full_name'], $user['email'], $user['phone'], $checkin_date, $checkout_date, $guests, $total_price, $special_requests);

            if ($stmt->execute()) {
                $booking_id = $conn->insert_id;
                $conn->close();

                // Redirect to payment page
                header('Location: payment.php?booking_id=' . $booking_id);
                exit();
            } else {
                $error = 'Gagal menyimpan pemesanan. Silakan coba lagi!';
            }
            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Pemesanan Kamar - Sapto Argo Homestay</title>
  <meta name="description" content="Lengkapi pemesanan kamar Anda" />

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

    /* BOOKING FORM */
    .booking-container{display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:start}
    .booking-form{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:2rem}
    .booking-form h2{margin:0 0 1.5rem;color:var(--primary);font-size:1.5rem}
    .form-group{margin-bottom:1.5rem}
    .form-group label{display:block;margin-bottom:.5rem;font-weight:600;color:var(--ink)}
    .form-group input,.form-group select,.form-group textarea{width:100%;padding:1rem;border:2px solid #e2e8f0;border-radius:8px;font-size:1rem;transition:.2s}
    .form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--secondary);outline:0;box-shadow:0 0 0 4px rgba(67,160,71,.1)}
    .price-summary{background:#f8fafb;border-radius:8px;padding:1.5rem;margin-top:2rem}
    .price-summary h3{margin:0 0 1rem;color:var(--primary)}
    .price-row{display:flex;justify-content:space-between;margin-bottom:.5rem}
    .price-row.total{font-weight:800;font-size:1.2rem;color:var(--secondary);margin-top:1rem;padding-top:1rem;border-top:2px solid #e2e8f0}
    .btn-submit{background:linear-gradient(135deg,var(--secondary),#66bb6a);color:var(--white);padding:1rem 2rem;border:0;border-radius:8px;font-weight:600;transition:.2s;font-size:1.1rem;width:100%;cursor:pointer}
    .btn-submit:hover{box-shadow:0 8px 20px rgba(67,160,71,.3);transform:translateY(-2px)}
    .alert{background:#fef2f2;border:1px solid #fecaca;color:#dc2626;padding:1rem;border-radius:8px;margin-bottom:1.5rem}

    /* ROOM SUMMARY */
    .room-summary{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:2rem;position:sticky;top:2rem}
    .room-summary img{width:100%;height:200px;object-fit:cover;border-radius:8px;margin-bottom:1rem}
    .room-summary h3{margin:0 0 .5rem;color:var(--primary)}
    .room-summary .price{font-weight:800;color:var(--secondary);font-size:1.2rem}

    /* RESPONSIVE */
    @media (max-width: 992px){
      .booking-container{grid-template-columns:1fr;gap:2rem}
    }
    @media (max-width: 768px){
      .menu{display:none}
      .burger{display:block}
      .booking-form,.room-summary{padding:1.5rem}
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
        <a href="member/index.php">Dashboard</a>
      </div>
      <div class="cta">
        <a class="btn btn-outline" href="member/index.php">Akun Saya</a>
        <a class="btn btn-secondary" href="member/logout.php">Logout</a>
        <button class="burger" id="burger" aria-label="Buka menu">☰</button>
      </div>
    </div>
      <div class="mobile" id="mobile">
        <a href="index.php">Beranda</a>
        <a href="kamar.php">Kamar</a>
        <a href="member/index.php">Dashboard</a>
        <a href="member/logout.php" onclick="event.stopPropagation()">Logout</a>
      </div>
  </nav>

  <!-- BOOKING FORM -->
  <section style="padding-top: 8rem;">
    <div class="container">
      <div class="booking-container">
        <!-- Booking Form -->
        <div class="booking-form">
          <h2>Lengkapi Pemesanan</h2>

          <?php if ($error): ?>
            <div class="alert"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <form method="post" id="bookingForm">
            <!-- Guest Information -->
            <div style="background:#f8fafb;padding:1rem;border-radius:8px;margin-bottom:2rem;">
              <h3 style="margin:0 0 1rem;color:var(--primary);font-size:1.1rem;">Informasi Pemesan</h3>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                <div>
                  <label>Nama Lengkap</label>
                  <input type="text" value="<?php echo htmlspecialchars($user['full_name']); ?>" readonly style="background:#f1f5f9;">
                </div>
                <div>
                  <label>Email</label>
                  <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly style="background:#f1f5f9;">
                </div>
              </div>
              <div style="margin-top:1rem;">
                <label>No. HP/WA</label>
                <input type="text" value="<?php echo htmlspecialchars($user['phone']); ?>" readonly style="background:#f1f5f9;">
              </div>
            </div>

            <!-- Booking Details -->
            <div class="form-group">
              <label for="checkin_date">Tanggal Check-in *</label>
              <input type="date" id="checkin_date" name="checkin_date" required onchange="calculatePrice()">
            </div>

            <div class="form-group">
              <label for="checkout_date">Tanggal Check-out *</label>
              <input type="date" id="checkout_date" name="checkout_date" required onchange="calculatePrice()">
            </div>

            <div class="form-group">
              <label for="guests">Jumlah Tamu *</label>
              <select id="guests" name="guests" required onchange="calculatePrice()">
                <?php for ($i = 1; $i <= 10; $i++): ?>
                  <option value="<?php echo $i; ?>"><?php echo $i; ?> orang</option>
                <?php endfor; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="special_requests">Permintaan Khusus (Opsional)</label>
              <textarea id="special_requests" name="special_requests" rows="4" placeholder="Contoh: Kamar dengan pemandangan, kamar bebas rokok, dll."></textarea>
            </div>

            <!-- Price Summary -->
            <div class="price-summary">
              <h3>Ringkasan Harga</h3>
              <div id="price-details">
                <div class="price-row">
                  <span>Harga per malam:</span>
                  <span>Rp <?php echo number_format($room['price'], 0, ',', '.'); ?></span>
                </div>
                <div class="price-row">
                  <span>Jumlah malam:</span>
                  <span id="nights">0</span>
                </div>
                <div class="price-row total">
                  <span>Total:</span>
                  <span id="total_price">Rp 0</span>
                </div>
              </div>
            </div>

            <button type="submit" class="btn-submit">Konfirmasi Pemesanan</button>
          </form>
        </div>

        <!-- Room Summary -->
        <div class="room-summary">
          <img src="<?php echo htmlspecialchars($room['image'] ?: 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=1000'); ?>"
               alt="<?php echo htmlspecialchars($room['name']); ?>" />
          <h3><?php echo htmlspecialchars($room['name']); ?></h3>
          <div class="price">Rp <?php echo number_format($room['price'], 0, ',', '.'); ?> / malam</div>
          <p><?php echo htmlspecialchars($room['description']); ?></p>

          <div style="margin-top:1.5rem;padding:1rem;background:#f8fafb;border-radius:8px;">
            <h4 style="margin:0 0 .5rem;color:var(--primary);font-size:1rem;">Fasilitas:</h4>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem;">
              <?php
              $amenities = explode(',', $room['amenities'] ?? 'WiFi,AC,TV');
              foreach ($amenities as $amenity):
              ?>
                <span style="background:#e8f5e8;padding:.2rem .5rem;border-radius:12px;font-size:.8rem;color:var(--secondary);">✓ <?php echo htmlspecialchars(trim($amenity)); ?></span>
              <?php endforeach; ?>
            </div>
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

    // Price calculation
    function calculatePrice() {
      const checkinDate = document.getElementById('checkin_date').value;
      const checkoutDate = document.getElementById('checkout_date').value;
      const guests = document.getElementById('guests').value;
      const pricePerNight = <?php echo $room['price']; ?>;

      if (checkinDate && checkoutDate) {
        const checkinTime = new Date(checkinDate).getTime();
        const checkoutTime = new Date(checkoutDate).getTime();
        const nights = (checkoutTime - checkinTime) / (1000 * 60 * 60 * 24);

        if (nights > 0) {
          const totalPrice = pricePerNight * nights;
          document.getElementById('nights').textContent = nights + ' malam';
          document.getElementById('total_price').textContent = 'Rp ' + totalPrice.toLocaleString('id-ID');
        } else {
          document.getElementById('nights').textContent = '0';
          document.getElementById('total_price').textContent = 'Rp 0';
        }
      }
    }

    // Set minimum date for check-in (today)
    document.getElementById('checkin_date').min = new Date().toISOString().split('T')[0];

    // Set minimum date for check-out when check-in changes
    document.getElementById('checkin_date').addEventListener('change', function() {
      const checkinDate = this.value;
      document.getElementById('checkout_date').min = checkinDate;
      if (document.getElementById('checkout_date').value && document.getElementById('checkout_date').value <= checkinDate) {
        // Set checkout to next day if it's the same or before checkin
        const nextDay = new Date(checkinDate);
        nextDay.setDate(nextDay.getDate() + 1);
        document.getElementById('checkout_date').value = nextDay.toISOString().split('T')[0];
      }
      calculatePrice();
    });
  </script>
</body>
</html>
