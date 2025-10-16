<?php
require_once __DIR__ . '/config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if booking ID is provided
if (!isset($_GET['booking_id']) || !is_numeric($_GET['booking_id'])) {
    header('Location: member/index.php');
    exit();
}

$booking_id = (int)$_GET['booking_id'];
$user_id = $_SESSION['user_id'];

// Fetch booking details
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT b.*, r.name as room_name, r.image as room_image FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.id = ? AND b.user_id = ?");
$stmt->bind_param('ii', $booking_id, $user_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$booking) {
    header('Location: member/index.php');
    exit();
}

// If booking is already paid, redirect to confirmation
if ($booking['payment_status'] === 'paid') {
    header('Location: booking-confirmation.php?id=' . $booking_id);
    exit();
}

// Handle payment method selection
$selected_method = $_GET['method'] ?? '';

// Handle payment processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'] ?? '';

    if (!$payment_method) {
        $error = 'Silakan pilih metode pembayaran!';
    } else {
        // Simulate payment processing
        $conn = getDBConnection();

        // Generate dummy payment ID
        $payment_id = 'PAY-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 8));

        // Update booking with payment info
        $stmt = $conn->prepare("UPDATE bookings SET payment_method = ?, payment_status = 'processing', payment_id = ? WHERE id = ?");
        $stmt->bind_param('ssi', $payment_method, $payment_id, $booking_id);
        $stmt->execute();
        $stmt->close();

        // Simulate payment processing delay and result
        $payment_success = rand(0, 10) > 2; // 80% success rate for demo

        if ($payment_success) {
            // Payment successful
            $stmt = $conn->prepare("UPDATE bookings SET payment_status = 'paid', payment_date = NOW(), status = 'confirmed' WHERE id = ?");
            $stmt->bind_param('i', $booking_id);
            $stmt->execute();
            $stmt->close();

            $conn->close();
            header('Location: booking-confirmation.php?id=' . $booking_id . '&payment=success');
            exit();
        } else {
            // Payment failed
            $stmt = $conn->prepare("UPDATE bookings SET payment_status = 'failed' WHERE id = ?");
            $stmt->bind_param('i', $booking_id);
            $stmt->execute();
            $stmt->close();

            $conn->close();
            $error = 'Pembayaran gagal. Silakan coba lagi atau pilih metode pembayaran lain.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Pembayaran - Sapto Argo Homestay</title>
  <meta name="description" content="Lengkapi pembayaran pemesanan kamar" />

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

    /* PAYMENT FORM */
    .payment-container{display:grid;grid-template-columns:1fr 1fr;gap:3rem;align-items:start}
    .payment-form{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:2rem}
    .payment-form h2{margin:0 0 1.5rem;color:var(--primary);font-size:1.5rem}
    .form-group{margin-bottom:1.5rem}
    .form-group label{display:block;margin-bottom:.5rem;font-weight:600;color:var(--ink)}
    .payment-methods{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:2rem}
    .payment-method{border:2px solid #e2e8f0;border-radius:8px;padding:1rem;text-align:center;cursor:pointer;transition:.2s;background:var(--white)}
    .payment-method:hover{border-color:var(--secondary);transform:translateY(-2px);box-shadow:0 4px 12px rgba(67,160,71,.1)}
    .payment-method.selected{border-color:var(--secondary);background:#f0f9f0}
    .payment-method img{max-width:60px;margin-bottom:.5rem}
    .payment-method .name{font-weight:600;color:var(--ink)}
    .payment-method .desc{font-size:.9rem;color:#64748b;margin-top:.25rem}
    .btn-submit{background:linear-gradient(135deg,var(--secondary),#66bb6a);color:var(--white);padding:1rem 2rem;border:0;border-radius:8px;font-weight:600;transition:.2s;font-size:1.1rem;width:100%;cursor:pointer}
    .btn-submit:hover{box-shadow:0 8px 20px rgba(67,160,71,.3);transform:translateY(-2px)}
    .alert{background:#fef2f2;border:1px solid #fecaca;color:#dc2626;padding:1rem;border-radius:8px;margin-bottom:1.5rem}

    /* BOOKING SUMMARY */
    .booking-summary{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:2rem;position:sticky;top:2rem}
    .booking-summary img{width:100%;height:150px;object-fit:cover;border-radius:8px;margin-bottom:1rem}
    .booking-summary h3{margin:0 0 .5rem;color:var(--primary)}
    .booking-summary .price{font-weight:800;color:var(--secondary);font-size:1.2rem;margin-bottom:1rem}
    .summary-item{display:flex;justify-content:space-between;margin-bottom:.5rem;font-size:.9rem}
    .summary-item.total{font-weight:800;font-size:1.1rem;color:var(--secondary);margin-top:1rem;padding-top:1rem;border-top:2px solid #e2e8f0}

    /* RESPONSIVE */
    @media (max-width: 992px){
      .payment-container{grid-template-columns:1fr;gap:2rem}
    }
    @media (max-width: 768px){
      .menu{display:none}
      .burger{display:block}
      .payment-form,.booking-summary{padding:1.5rem}
      .payment-methods{grid-template-columns:1fr}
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

  <!-- PAYMENT FORM -->
  <section style="padding-top: 8rem;">
    <div class="container">
      <div class="payment-container">
        <!-- Payment Form -->
        <div class="payment-form">
          <h2>Pilih Metode Pembayaran</h2>

          <?php if (isset($error)): ?>
            <div class="alert"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <form method="post" id="paymentForm">
            <div class="form-group">
              <label>Pilih Metode Pembayaran</label>
              <div class="payment-methods">
                <div class="payment-method" data-method="bank_transfer">
                  <img src="https://img.icons8.com/color/96/000000/bank-building.png" alt="Bank Transfer" style="width:48px;height:48px;">
                  <div class="name">Transfer Bank</div>
                  <div class="desc">BCA, Mandiri, BNI, BRI</div>
                </div>
                <div class="payment-method" data-method="gopay">
                  <img src="https://img.icons8.com/color/96/000000/gopay.png" alt="GoPay" style="width:48px;height:48px;">
                  <div class="name">GoPay</div>
                  <div class="desc">E-wallet dari Gojek</div>
                </div>
                <div class="payment-method" data-method="ovo">
                  <img src="https://img.icons8.com/color/96/000000/ovo.png" alt="OVO" style="width:48px;height:48px;">
                  <div class="name">OVO</div>
                  <div class="desc">E-wallet populer</div>
                </div>
                <div class="payment-method" data-method="dana">
                  <img src="https://img.icons8.com/color/96/000000/dana.png" alt="DANA" style="width:48px;height:48px;">
                  <div class="name">DANA</div>
                  <div class="desc">Digital wallet Indonesia</div>
                </div>
                <div class="payment-method" data-method="credit_card">
                  <img src="https://img.icons8.com/color/96/000000/credit-card.png" alt="Credit Card" style="width:48px;height:48px;">
                  <div class="name">Kartu Kredit</div>
                  <div class="desc">Visa, Mastercard, JCB</div>
                </div>
                <div class="payment-method" data-method="cash">
                  <img src="https://img.icons8.com/color/96/000000/cash.png" alt="Cash" style="width:48px;height:48px;">
                  <div class="name">Bayar di Tempat</div>
                  <div class="desc">Bayar saat check-in</div>
                </div>
              </div>
              <input type="hidden" name="payment_method" id="selected_payment_method" required>
            </div>

            <button type="submit" class="btn-submit" id="payButton" disabled>Bayar Sekarang</button>
          </form>
        </div>

        <!-- Booking Summary -->
        <div class="booking-summary">
          <img src="<?php echo htmlspecialchars($booking['room_image'] ?: 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=1000'); ?>"
               alt="<?php echo htmlspecialchars($booking['room_name']); ?>" />
          <h3><?php echo htmlspecialchars($booking['room_name']); ?></h3>
          <div class="price">Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></div>

          <div style="margin-top:1.5rem;">
            <div class="summary-item">
              <span>Check-in:</span>
              <span><?php echo date('d M Y', strtotime($booking['check_in'])); ?></span>
            </div>
            <div class="summary-item">
              <span>Check-out:</span>
              <span><?php echo date('d M Y', strtotime($booking['check_out'])); ?></span>
            </div>
            <div class="summary-item">
              <span>Jumlah Tamu:</span>
              <span><?php echo $booking['guests']; ?> orang</span>
            </div>
            <div class="summary-item">
              <span>Durasi:</span>
              <span><?php echo floor((strtotime($booking['check_out']) - strtotime($booking['check_in'])) / (60*60*24)); ?> malam</span>
            </div>
            <div class="summary-item total">
              <span>Total Pembayaran:</span>
              <span>Rp <?php echo number_format($booking['total_price'], 0, ',', '.'); ?></span>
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
          </div>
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

    // Payment method selection
    const paymentMethods = document.querySelectorAll('.payment-method');
    const selectedPaymentInput = document.getElementById('selected_payment_method');
    const payButton = document.getElementById('payButton');

    paymentMethods.forEach(method => {
      method.addEventListener('click', function() {
        // Remove selected class from all methods
        paymentMethods.forEach(m => m.classList.remove('selected'));
        // Add selected class to clicked method
        this.classList.add('selected');
        // Set the hidden input value
        selectedPaymentInput.value = this.dataset.method;
        // Enable pay button
        payButton.disabled = false;
        payButton.textContent = 'Bayar Sekarang';
      });
    });

    // Pre-select payment method if specified in URL
    const urlParams = new URLSearchParams(window.location.search);
    const methodParam = urlParams.get('method');
    if (methodParam) {
      const methodElement = document.querySelector(`[data-method="${methodParam}"]`);
      if (methodElement) {
        methodElement.click();
      }
    }
  </script>
</body>
</html>
