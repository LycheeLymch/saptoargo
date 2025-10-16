<?php
require_once __DIR__.'/../config/database.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php'); exit();
}
$userName = $_SESSION['user_name'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard User - Saptoargo Homestay</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
  <style>
    body { min-height:100vh; margin:0; background:linear-gradient(135deg,#51b682 10%,#1392ad 90%); font-family:Inter,sans-serif;display:flex;align-items:center;justify-content:center;}
    .dash-box { background:#fff; border-radius:14px; box-shadow:0 6px 32px #1392ad24; padding:2.3rem 2rem; max-width:410px; width:100%; text-align:center; }
    h2 { margin:0 0 0.7rem 0; font-size:2rem; font-weight:700; color:#159895; }
    .welcome {color:#253747;font-size:1.1rem;margin-bottom:1.4rem;}
    .menu-grid {display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:1rem;margin-bottom:2rem;}
    .menu-card {background:#fff;padding:1.5rem;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,.08);text-align:center;transition:.2s;cursor:pointer;}
    .menu-card:hover {transform:translateY(-2px);box-shadow:0 8px 24px rgba(0,0,0,.12);}
    .menu-card .icon {font-size:2.5rem;margin-bottom:.5rem;}
    .menu-card h3 {margin:0;color:var(--primary);font-size:1.1rem;}
    .menu-card p {margin:0;color:var(--muted);font-size:.9rem;}
    @media(max-width:530px){.dash-box{padding:1rem;width:97%}}
  </style>
</head>
<body>
<div class="dash-box">
  <img src="../assets/images/logo.png" alt="Logo Sapto Argo" style="display:block;margin:0 auto 1.1rem auto;max-height:56px;background:#fff;border-radius:50%;box-shadow:0 4px 18px #8882;border:2px solid #fff;">
  <h2>Dashboard User</h2>
  <div class="menu-grid">
    <a href="bookings.php" class="menu-card">
      <div class="icon">📋</div>
      <h3>Riwayat Pemesanan</h3>
      <p>Lihat status pemesanan Anda</p>
    </a>
    <a href="../kamar.php" class="menu-card">
      <div class="icon">🏠</div>
      <h3>Pesan Kamar</h3>
      <p>Reservasi kamar baru</p>
    </a>
    <a href="../index.php" class="menu-card">
      <div class="icon">🏡</div>
      <h3>Beranda</h3>
      <p>Kembali ke halaman utama</p>
    </a>
  </div>
</div>
</body></html>
