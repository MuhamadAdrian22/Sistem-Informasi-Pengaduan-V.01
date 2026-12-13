
<?php
require_once __DIR__ . '/config/koneksi.php';

$pesan = '';
$berhasil = false;

$query = mysqli_query($conn, "SELECT COUNT(*) AS total FROM admin_users");
$data = mysqli_fetch_assoc($query);
$adminSudahAda = (int) $data['total'] > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$adminSudahAda) {
    $username = 'admin';
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($nama === '') {
        $pesan = 'Nama lengkap wajib diisi.';
    } elseif (strlen($password) < 8) {
        $pesan = 'Password minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $pesan = 'Konfirmasi password tidak cocok.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO admin_users (username, password, nama_lengkap)
             VALUES (?, ?, ?)"
        );

        mysqli_stmt_bind_param($stmt, "sss", $username, $hash, $nama);

        if (mysqli_stmt_execute($stmt)) {
            $berhasil = true;
            $adminSudahAda = true;
            $pesan = 'Akun administrator berhasil dibuat.';
        } else {
            $pesan = 'Gagal membuat akun administrator.';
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
    <title>Setup Administrator</title>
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
        .card {
            width: 100%;
            max-width: 430px;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0,0,0,.08);
        }
        h2 { color: #163453; margin-top: 0; }
        p { color: #64748b; line-height: 1.5; }
        label {
            display: block;
            margin: 15px 0 7px;
            font-weight: bold;
            color: #334155;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
        }
        button {
            width: 100%;
            margin-top: 22px;
            padding: 13px;
            border: 0;
            border-radius: 7px;
            background: #1e4774;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }
        .pesan {
            padding: 12px;
            margin: 15px 0;
            border-radius: 7px;
            background: #eff6ff;
            color: #1e40af;
        }
    </style>
</head>
<body>
<div class="card">
    <h2>Setup Administrator</h2>
    <p>Sistem Pengaduan Warga RT 006 / RW 011</p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if ($adminSudahAda): ?>
        <p>Akun administrator sudah tersedia. Halaman setup tidak dapat digunakan kembali.</p>
        <a href="login.php">Menuju halaman login</a>

    <?php else: ?>
        <form method="POST">
            <label>Username</label>
            <input type="text" value="admin" disabled>

            <label>Nama Lengkap</label>
            <input type="text" name="nama_lengkap"
                   required maxlength="100">

            <label>Password</label>
            <input type="password" name="password"
                   required minlength="8">

            <label>Konfirmasi Password</label>
            <input type="password" name="konfirmasi_password"
                   required minlength="8">

            <button type="submit">Buat Akun Administrator</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>