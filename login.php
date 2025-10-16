<?php
require_once __DIR__.'/config/database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Regenerate session ID for security
session_regenerate_id(true);

// Success message for new registration
$success = '';
if (isset($_GET['reg']) && $_GET['reg'] == 1) {
    $success = 'Pendaftaran berhasil! Silakan login dengan akun baru Anda.';
}

// Redirect jika sudah login
if (isLoggedIn()) {
    header('Location: admin/index.php'); exit();
} elseif (isset($_SESSION['user_id'])) {
    header('Location: member/index.php'); exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Token keamanan tidak valid. Silakan coba lagi!';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Enhanced validation
        if (!$username || !$password) {
            $error = 'Username dan password wajib diisi!';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter!';
        } elseif (loginAdmin($username, $password)) {
            // Admin login successful
            unset($_SESSION['user_id']);
            header('Location: admin/index.php'); exit();
        } else {
            // Try user/member login
            $conn = getDBConnection();
            $stmt = $conn->prepare("SELECT id, password, full_name, email, phone FROM users WHERE username = ?");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($r = $res->fetch_assoc()) {
                if (password_verify($password, $r['password'])) {
                    $_SESSION['user_id'] = $r['id'];
                    $_SESSION['user_name'] = $r['full_name'];
                    $_SESSION['user_email'] = $r['email'];
                    $_SESSION['user_phone'] = $r['phone'];
                    unset($_SESSION['is_admin']);
                    header('Location: index.php'); exit();
                } else {
                    $error = 'Password salah!';
                }
            } else {
                $error = 'Username tidak ditemukan!';
            }
            $stmt->close();
            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Sapto Argo Homestay</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: '#1b5e20',
            secondary: '#43a047',
            gold: '#d4b04c',
            ink: '#1f2937',
            muted: '#6b7280',
            bg: '#faf7ef',
            white: '#ffffff',
          },
          fontFamily: {
            sans: ['Inter', 'sans-serif'],
          },
        }
      }
    }
  </script>
  <link rel="icon" type="image/png" href="assets/images/logo.png">
</head>
<body class="bg-bg font-sans min-h-screen flex">
  <div class="flex w-full min-h-screen">
    <!-- Left Side: Image and Description -->
    <div class="hidden md:flex md:w-1/2 bg-cover bg-center relative" style="background-image: url('https://images.unsplash.com/photo-1571896349842-33c89424de2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80');">
      <div class="absolute inset-0 bg-black bg-opacity-40"></div>
      <div class="relative z-10 flex flex-col justify-center items-center text-white p-8 text-center">
        <h1 class="text-4xl md:text-5xl font-bold mb-4">Sapto Argo Homestay</h1>
        <p class="text-xl md:text-2xl mb-2">Kenyamanan & Keindahan Alam</p>
        <p class="text-lg">Rasakan ketenangan dan keramahan khas Yogyakarta.</p>
      </div>
    </div>

    <!-- Right Side: Form -->
    <div class="w-full md:w-1/2 flex items-center justify-center p-8">
      <div class="bg-white rounded-lg shadow-lg p-8 w-full max-w-md">
        <div class="text-center mb-6">
          <img src="assets/images/logo.png" alt="Logo" class="w-16 h-16 mx-auto mb-4 rounded-full">
          <h2 class="text-2xl font-bold text-primary">Login</h2>
        </div>

        <?php if ($success): ?>
          <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded mb-4">
            <?= htmlspecialchars($success) ?>
          </div>
        <?php endif; ?>

        <?php if ($error): ?>
          <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-4">
            <?= htmlspecialchars($error) ?>
          </div>
        <?php endif; ?>

        <form method="post" class="space-y-4">
          <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

          <div>
            <label for="username" class="block text-sm font-medium text-ink mb-1">Username</label>
            <input type="text" id="username" name="username" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Masukkan username">
          </div>

          <div>
            <label for="password" class="block text-sm font-medium text-ink mb-1">Password</label>
            <input type="password" id="password" name="password" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Masukkan password">
          </div>

          <button type="submit" class="w-full bg-gradient-to-r from-primary to-secondary text-white py-2 px-4 rounded-md hover:shadow-lg transition duration-200 font-medium">Masuk</button>
        </form>

        <div class="text-center mt-6">
          <p class="text-sm text-muted">Belum punya akun? <a href="register.php" class="text-primary hover:text-secondary font-medium">Daftar di sini</a></p>
        </div>

        <div class="text-center mt-4">
          <p class="text-xs text-muted">Login admin: <strong>admin</strong> / <strong>admin123</strong></p>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
