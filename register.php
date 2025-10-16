<?php
require_once __DIR__ . '/config/database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Regenerate session ID for security
session_regenerate_id(true);

// Redirect jika sudah login
if (isLoggedIn()) {
    header('Location: admin/index.php'); exit();
} elseif (isset($_SESSION['user_id'])) {
    header('Location: member/index.php'); exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Token keamanan tidak valid. Silakan coba lagi!';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        // Enhanced validation
        if (!$username || !$email || !$password || !$confirm_password || !$full_name) {
            $error = 'Semua field wajib diisi!';
        } elseif (!$email) {
            $error = 'Format email tidak valid!';
        } elseif (strlen($username) < 3) {
            $error = 'Username minimal 3 karakter!';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter!';
        } elseif ($password !== $confirm_password) {
            $error = 'Password konfirmasi tidak cocok!';
        } elseif (strlen($full_name) < 2) {
            $error = 'Nama lengkap minimal 2 karakter!';
        } elseif ($phone && !preg_match('/^[0-9+\-\s()]+$/', $phone)) {
            $error = 'Format nomor telepon tidak valid!';
        } else {
            // Check if username or email already exists
            $conn = getDBConnection();
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->bind_param('ss', $username, $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $error = 'Username atau email sudah terdaftar!';
            } else {
                // Hash password and insert user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $role = 'guest'; // Default role for new users
                $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, role) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('ssssss', $username, $email, $hashed_password, $full_name, $phone, $role);

                if ($stmt->execute()) {
                    $success = 'Pendaftaran berhasil! Silakan login dengan akun baru Anda.';
                    // Clear form data
                    $_POST = [];
                } else {
                    $error = 'Terjadi kesalahan saat mendaftar. Silakan coba lagi.';
                }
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
  <title>Daftar - Sapto Argo Homestay</title>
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
        <p class="text-xl md:text-2xl mb-2">Bergabunglah dengan Kami</p>
        <p class="text-lg">Daftar sekarang dan nikmati pengalaman menginap yang luar biasa di Yogyakarta.</p>
      </div>
    </div>

    <!-- Right Side: Form -->
    <div class="w-full md:w-1/2 flex items-center justify-center p-8">
      <div class="bg-white rounded-lg shadow-lg p-8 w-full max-w-md">
        <div class="text-center mb-6">
          <img src="assets/images/logo.png" alt="Logo" class="w-16 h-16 mx-auto mb-4 rounded-full">
          <h2 class="text-2xl font-bold text-primary">Daftar Akun</h2>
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
            <input type="text" id="username" name="username" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
          </div>

          <div>
            <label for="email" class="block text-sm font-medium text-ink mb-1">Email</label>
            <input type="email" id="email" name="email" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Masukkan email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>

          <div>
            <label for="full_name" class="block text-sm font-medium text-ink mb-1">Nama Lengkap</label>
            <input type="text" id="full_name" name="full_name" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Masukkan nama lengkap" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
          </div>

          <div>
            <label for="phone" class="block text-sm font-medium text-ink mb-1">Nomor Telepon (Opsional)</label>
            <input type="tel" id="phone" name="phone" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Masukkan nomor telepon" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
          </div>

          <div>
            <label for="password" class="block text-sm font-medium text-ink mb-1">Password</label>
            <input type="password" id="password" name="password" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Masukkan password">
          </div>

          <div>
            <label for="confirm_password" class="block text-sm font-medium text-ink mb-1">Konfirmasi Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-secondary focus:border-transparent" placeholder="Konfirmasi password">
          </div>

          <button type="submit" class="w-full bg-gradient-to-r from-primary to-secondary text-white py-2 px-4 rounded-md hover:shadow-lg transition duration-200 font-medium">Daftar</button>
        </form>

        <div class="text-center mt-6">
          <p class="text-sm text-muted">Sudah punya akun? <a href="login.php" class="text-primary hover:text-secondary font-medium">Login di sini</a></p>
        </div>
      </div>
    </div>
  </div>

  <script>
    function validateForm() {
      const password = document.getElementById('password').value;
      const confirmPassword = document.getElementById('confirm_password').value;
      const username = document.getElementById('username').value;
      const fullName = document.getElementById('full_name').value;

      if (username.length < 3) {
        alert('Username minimal 3 karakter');
        return false;
      }
      if (password.length < 6) {
        alert('Password minimal 6 karakter');
        return false;
      }
      if (password !== confirmPassword) {
        alert('Password konfirmasi tidak cocok');
        return false;
      }
      if (fullName.length < 2) {
        alert('Nama lengkap minimal 2 karakter');
        return false;
      }
      return true;
    }
    document.querySelector('form').addEventListener('submit', function(e) {
      if (!validateForm()) {
        e.preventDefault();
      }
    });
  </script>
</body>
</html>
