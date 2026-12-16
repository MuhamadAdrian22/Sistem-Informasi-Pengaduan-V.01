<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/koneksi.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: admin/dashboard.php');
    exit;
}

$error = '';
$rateDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'rt006_login_limits';
if (!is_dir($rateDir)) { @mkdir($rateDir, 0700, true); }
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$usernameInput = trim((string) ($_POST['username'] ?? ''));
$rateKey = hash('sha256', $ip);
$rateFile = $rateDir . DIRECTORY_SEPARATOR . $rateKey . '.json';
$now = time();
$attempts = ['count' => 0, 'start' => $now, 'locked_until' => 0];
if (is_file($rateFile)) {
    $saved = json_decode((string) @file_get_contents($rateFile), true);
    if (is_array($saved) && ($now - (int)($saved['start'] ?? 0)) < 900) $attempts = array_merge($attempts, $saved);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir tidak valid atau kedaluwarsa. Muat ulang halaman.';
    } elseif ((int)$attempts['locked_until'] > $now) {
        $remaining = (int)$attempts['locked_until'] - $now;
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . ceil($remaining / 60) . ' menit.';
    } elseif ($usernameInput === '' || (string)($_POST['password'] ?? '') === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $passwordInput = (string) $_POST['password'];
        $stmt = mysqli_prepare($conn, "SELECT id, username, password, nama_lengkap FROM admin_users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $usernameInput);
        mysqli_stmt_execute($stmt);
        $admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($admin && password_verify($passwordInput, $admin['password'])) {
            $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
            if (password_needs_rehash($admin['password'], $algo)) {
                $newHash = password_hash($passwordInput, $algo);
                $up = mysqli_prepare($conn, 'UPDATE admin_users SET password = ? WHERE id = ?');
                mysqli_stmt_bind_param($up, 'si', $newHash, $admin['id']);
                mysqli_stmt_execute($up);
                mysqli_stmt_close($up);
            }
            @unlink($rateFile);
            session_regenerate_id(true);
            $_SESSION = [];
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_nama'] = $admin['nama_lengkap'];
            $_SESSION['created_at'] = time();
            $_SESSION['last_activity'] = time();
            csrfToken();
            header('Location: admin/dashboard.php');
            exit;
        }

        $attempts['count'] = (int)$attempts['count'] + 1;
        $attempts['start'] = $attempts['start'] ?: $now;
        if ($attempts['count'] >= 5) $attempts['locked_until'] = $now + 900;
        @file_put_contents($rateFile, json_encode($attempts), LOCK_EX);
        $error = ((int)$attempts['locked_until'] > $now)
            ? 'Terlalu banyak percobaan. Akun/IP dikunci sementara selama 15 menit.'
            : 'Username atau password salah. Sisa percobaan: ' . max(0, 5 - (int)$attempts['count']) . '.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrator</title>
    <link rel="stylesheet" href="includes/assets/css/style.css">
    <style>
      body.login-page { min-height:100vh; display:grid; place-items:center; padding:24px; background:linear-gradient(rgba(8,17,29,.78),rgba(8,17,29,.88)),url("includes/assets/img/foto1.jpg") center/cover fixed; }
      .login-card { width:min(100%,430px); padding:38px; border:1px solid rgba(255,255,255,.22); border-radius:22px; background:rgba(13,29,45,.92); color:#f5f7f5; box-shadow:0 25px 70px rgba(0,0,0,.3); backdrop-filter:blur(14px); }
      .login-card h2 { margin:0 0 8px; color:#fff; text-align:center; }
      .login-card .subtitle { margin:0 0 28px; color:#c5d1ca; text-align:center; }
      .login-card label { display:block; margin:16px 0 7px; color:#e5ece7; font-weight:600; }
      .login-card input { width:100%; padding:13px 14px; border:1px solid rgba(255,255,255,.2); border-radius:9px; color:#fff; background:rgba(255,255,255,.08); }
      .login-card button { width:100%; margin-top:24px; padding:14px; border:0; border-radius:9px; background:#879b8b; color:#102033; font-weight:800; cursor:pointer; }
      .login-card .error { padding:12px; margin-bottom:15px; border-radius:8px; background:#512d32; color:#ffe1e3; }
      .login-back { display:block; margin-top:18px; text-align:center; color:#c8d8cd; }
    </style>
    <link rel="stylesheet" href="includes/assets/css/theme.css">
</head>
<body class="login-page">
<div class="login-card">
    <h2>Login Administrator</h2>
    <p class="subtitle">Sistem Pengaduan Warga RT 006 / RW 011</p>

    <?php if (isset($_GET['expired'])): ?><div class="error">Sesi Anda telah berakhir. Silakan login kembali.</div><?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" autocomplete="on">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <label>Username</label>
        <input type="text" name="username"
               required autocomplete="username">

        <label>Password</label>
        <input type="password" name="password"
               required autocomplete="current-password">

        <button type="submit">Masuk</button>
    </form>
    <a class="login-back" href="index.php">Kembali ke halaman utama</a>
</div>
<script src="includes/assets/js/script.js" defer></script>
</body>
</html>
