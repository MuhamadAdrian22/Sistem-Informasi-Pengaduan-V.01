  <style>
        body {
            position: relative;
            min-height: 100vh;
            background: #101b2b !important;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            z-index: -1;
            background:
                linear-gradient(
                    rgba(8, 17, 29, 0.72),
                    rgba(8, 17, 29, 0.86)
                ),
                url("includes/assets/img/foto1.jpg") center center / cover no-repeat;
        }

        .hero,
        .services {
            background: transparent !important;
        }

        .hero,
        .hero h1,
        .section-heading h2 {
            color: #0056f5;
        }

        .hero h1 span {
            color: #a8c5ad;
        }

        .hero .eyebrow,
        .services .eyebrow {
            color: #c2d8c6;
        }

        .hero-text > p,
        .hero-note,
        .section-heading p {
            color: #e0e7ed;
        }

        .information {
            background: rgba(10, 24, 39, 0.90) !important;
            color: #ffffff;
        }

        .information h2 {
            color: #ffffff;
        }

        .information-content > p {
            color: #d7e0e8;
        }

        .visual-card,
        .service-card {
            background: rgba(255, 255, 255, 0.97);
        }

        .footer {
            background: #0b1421;
        }

        @media (max-width: 560px) {
            body::before {
                background-attachment: scroll;
            }
        }
    </style>
</head>

<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

// Jika sudah login, langsung menuju dashboard
if (isset($_SESSION['admin_id'])) {
    header("Location: admin/dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, username, password, nama_lengkap
             FROM admin_users
             WHERE username = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $admin = mysqli_fetch_assoc($result);

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);

            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_nama'] = $admin['nama_lengkap'];

            header("Location: admin/dashboard.php");
            exit;
        } else {
            $error = 'Username atau password salah.';
        }

        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrator</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: #f1f5f9;
            font-family: Arial, sans-serif;
        }

        .login-card {
            width: 100%;
            max-width: 410px;
            padding: 35px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0,0,0,.08);
        }

        h2 {
            margin: 0 0 8px;
            color: #163453;
            text-align: center;
        }

        .subtitle {
            margin-bottom: 28px;
            color: #64748b;
            text-align: center;
        }

        label {
            display: block;
            margin: 16px 0 7px;
            color: #334155;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
        }

        button {
            width: 100%;
            margin-top: 24px;
            padding: 13px;
            border: 0;
            border-radius: 7px;
            background: #1e4774;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover { background: #163453; }

        .error {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 7px;
            background: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>
<body>
<div class="login-card">
    <h2>Login Administrator</h2>
    <p class="subtitle">Sistem Pengaduan Warga RT 006 / RW 011</p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <label>Username</label>
        <input type="text" name="username"
               required autocomplete="username">

        <label>Password</label>
        <input type="password" name="password"
               required autocomplete="current-password">

        <button type="submit">Masuk</button>
    </form>
</div>
</body>
</html>
