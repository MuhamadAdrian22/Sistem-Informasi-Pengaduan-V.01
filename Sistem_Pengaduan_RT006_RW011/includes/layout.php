
<?php

if (!function_exists('page_start')) {
    function page_start($title = 'Dashboard', $admin = false)
    {
        $currentPage = basename($_SERVER['PHP_SELF']);
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $safeTitle ?> | Sistem Pengaduan Warga</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f3f6fa;
            color: #263445;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 255px;
            background: #10243e;
            color: white;
            padding: 25px 18px;
            flex-shrink: 0;
        }

        .brand {
            padding: 5px 10px 28px;
            border-bottom: 1px solid rgba(255,255,255,.12);
        }

        .brand h2 {
            font-size: 19px;
            margin-bottom: 7px;
        }

        .brand p {
            color: #a9bad0;
            font-size: 11px;
            line-height: 1.6;
        }

        .menu-title {
            color: #8499b4;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.2px;
            margin: 27px 10px 12px;
        }

        .menu a {
            display: block;
            text-decoration: none;
            color: #c6d2e0;
            padding: 13px 14px;
            margin-bottom: 6px;
            border-radius: 8px;
            font-size: 13px;
            transition: .2s;
        }

        .menu a:hover,
        .menu a.active {
            background: #1e4774;
            color: white;
        }

        .menu a.active {
            border-left: 3px solid #65a9f3;
        }

        .sidebar-footer {
            margin-top: 35px;
            padding: 15px 10px;
            border-top: 1px solid rgba(255,255,255,.12);
            color: #9fb0c5;
            font-size: 11px;
            line-height: 1.7;
        }

        .main {
            flex: 1;
            min-width: 0;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .topbar h1 {
            font-size: 24px;
            color: #142b48;
            margin-bottom: 7px;
        }

        .topbar p {
            font-size: 13px;
            color: #7b899a;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .admin-info {
            background: white;
            padding: 11px 16px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid #e6ebf1;
        }

        .btn-logout {
            display: inline-block;
            padding: 11px 17px;
            background: #dc3545;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-logout:hover {
            background: #b02a37;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            color: #9aa5b3;
            font-size: 11px;
        }

        @media (max-width: 760px) {
            .layout {
                display: block;
            }

            .sidebar {
                width: 100%;
                padding: 18px;
            }

            .brand {
                padding-bottom: 15px;
            }

            .menu-title {
                margin-top: 17px;
            }

            .menu {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 5px;
            }

            .menu a {
                margin: 0;
                padding: 12px 10px;
            }

            .sidebar-footer {
                margin-top: 18px;
            }

            .main {
                padding: 20px 15px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .topbar h1 {
                font-size: 21px;
            }

            .topbar-actions {
                width: 100%;
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">
            <h2>RT 006 / RW 011</h2>
            <p>SISTEM PENGADUAN WARGA<br>ADMINISTRATOR PANEL</p>
        </div>

        <div class="menu-title">MENU UTAMA</div>

        <nav class="menu">
            <a href="dashboard.php"
               class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                Dashboard
            </a>

            <a href="pengaduan.php"
               class="<?= $currentPage === 'pengaduan.php' ? 'active' : '' ?>">
                Data Pengaduan
            </a>

            <a href="kategori.php"
               class="<?= $currentPage === 'kategori.php' ? 'active' : '' ?>">
                Data Kategori
            </a>

            <a href="data_latih.php"
               class="<?= $currentPage === 'data_latih.php' ? 'active' : '' ?>">
                Data Latih
            </a>

            <a href="evaluasi.php"
               class="<?= $currentPage === 'evaluasi.php' ? 'active' : '' ?>">
                Evaluasi Naive Bayes
            </a>

            <a href="laporan.php"
               class="<?= $currentPage === 'laporan.php' ? 'active' : '' ?>">
                Laporan
            </a>
        </nav>

        <div class="sidebar-footer">
            Sistem Klasifikasi Pengaduan Warga<br>
            RT 006 / RW 011<br>
            Kelurahan Kebon Jeruk
        </div>

    </aside>

    <main class="main">

        <header class="topbar">

            <div>
                <h1><?= $safeTitle ?></h1>
                <p>
                    <?= $title === 'Evaluasi Model'
                        ? 'Pengukuran performa algoritma Naive Bayes.'
                        : 'Ringkasan dan monitoring pengaduan warga.' ?>
                </p>
            </div>

            <div class="topbar-actions">
                <div class="admin-info">
                    Administrator
                </div>

                <a href="../logout.php"
                   class="btn-logout"
                   onclick="return confirm('Apakah Anda yakin ingin logout?')">
                    Logout
                </a>
            </div>

        </header>

        <section class="page-content">

        <?php
    }
}

if (!function_exists('page_end')) {
    function page_end()
    {
        ?>

            <footer class="footer">
                © <?= date('Y') ?> Sistem Pengaduan Warga RT 006 / RW 011.
                All Rights Reserved.
            </footer>

        </section>
    </main>
</div>

</body>
</html>

        <?php
    }
}
