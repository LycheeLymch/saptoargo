<?php
require_once __DIR__.'/../config/database.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit();
}
$userName = $_SESSION['user_name'] ?? 'User';
$userEmail = $_SESSION['user_email'] ?? '';
$userPhone = $_SESSION['user_phone'] ?? '';

// Get user data from database
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

// Handle form submission
$message = '';
$messageType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $phone = sanitizeInput($_POST['phone'] ?? '');

    if (!$name || !$email) {
        $message = 'Nama dan email wajib diisi!';
        $messageType = 'error';
    } elseif (!preg_match('/^[0-9+\-\s()]*$/', $phone) || ($phone && strlen($phone) < 10)) {
        $message = 'Format nomor HP tidak valid!';
        $messageType = 'error';
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $email, $phone, $_SESSION['user_id']);

        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_phone'] = $phone;
            $message = 'Profile berhasil diperbarui!';
            $messageType = 'success';
        } else {
            $message = 'Gagal memperbarui profile!';
            $messageType = 'error';
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Edit Profile - Saptoargo Homestay</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    :root {
      --primary: #1b5e20;
      --secondary: #43a047;
      --gold: #d4b04c;
      --ink: #1f2937;
      --muted: #6b7280;
      --bg: #faf7ef;
      --white: #ffffff;
      --shadow: 0 10px 30px rgba(0,0,0,.08);
      --radius: 14px;
    }
    body { font-family: Inter, sans-serif; background: var(--bg); min-height: 100vh; margin: 0; padding: 1rem; }
    .navbar { background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; padding: 1rem; border-radius: 12px; margin-bottom: 2rem; box-shadow: var(--shadow); }
    .navbar h1 { margin: 0; font-size: 1.5rem; }
    .profile-container { background: var(--white); border-radius: var(--radius); box-shadow: var(--shadow); padding: 2.5rem; max-width: 600px; width: 100%; margin: 0 auto; }
    .profile-header { text-align: center; margin-bottom: 2rem; }
    .avatar { width: 100px; height: 100px; border-radius: 50%; background: var(--primary); display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem; margin: 0 auto 1rem; box-shadow: var(--shadow); }
    .form-group { margin-bottom: 1.5rem; }
    label { display: block; margin-bottom: .5rem; font-weight: 600; color: var(--ink); }
    input { width: 100%; padding: 1rem; border: 2px solid #e2e8f0; border-radius: 10px; font-size: 1rem; transition: .2s; }
    input:focus { border-color: var(--secondary); outline: 0; box-shadow: 0 0 0 4px rgba(67,160,71,.1); }
    .btn { width: 100%; padding: 1rem 0; background: linear-gradient(135deg, var(--primary), var(--secondary)); color: var(--white); border: 0; border-radius: 10px; font-weight: 700; font-size: 1.05rem; cursor: pointer; transition: .2s; margin-top: 1rem; }
    .btn:hover { box-shadow: 0 12px 30px rgba(27,94,32,.3); transform: translateY(-2px); }
    .alert { padding: 1rem; border-radius: 10px; margin-bottom: 1.5rem; text-align: center; }
    .alert.success { background: #d1fae5; border: 1px solid #a7f3d0; color: #065f46; }
    .alert.error { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; }
    .back-link { display: inline-block; margin-top: 1rem; color: var(--primary); text-decoration: none; font-weight: 600; }
    .back-link:hover { text-decoration: underline; }
    @media (max-width: 530px) { .profile-container { padding: 1.5rem; width: 95%; } }
  </style>
</head>
<body>
<div class="navbar">
  <h1><i class="fas fa-user-edit"></i> Edit Profile</h1>
</div>

<div class="profile-container">
  <div class="profile-header">
    <div class="avatar">
      <i class="fas fa-user"></i>
    </div>
    <h2>Edit Profile Anda</h2>
    <p>Perbarui informasi personal Anda</p>
  </div>

  <?php if ($message): ?>
    <div class="alert <?php echo $messageType; ?>">
      <?php echo htmlspecialchars($message); ?>
    </div>
  <?php endif; ?>

  <form method="post">
    <div class="form-group">
      <label for="name">Nama Lengkap *</label>
      <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
    </div>

    <div class="form-group">
      <label for="email">Email *</label>
      <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
    </div>

    <div class="form-group">
      <label for="phone">No. HP/WA</label>
      <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Contoh: +62 812-3456-7890">
    </div>

    <button type="submit" class="btn">Simpan Perubahan</button>
  </form>

  <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
</div>
</body>
</html>