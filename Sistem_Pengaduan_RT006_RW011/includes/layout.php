<?php
if (!function_exists('page_start')) {
    function page_start($title = 'Dashboard', $admin = false) {
        $currentPage = basename($_SERVER['PHP_SELF']);
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $menu = [
            ['dashboard.php', 'Dashboard'], ['pengaduan.php', 'Data Pengaduan'],
            ['kategori.php', 'Data Kategori'], ['data_latih.php', 'Data Latih'],
            ['evaluasi.php', 'Evaluasi Naive Bayes'], ['laporan.php', 'Laporan']
        ];
        ?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $safeTitle ?> | Sistem Pengaduan Warga</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}body{margin:0;font-family:Inter,Arial,sans-serif;background:#f3f6f5;color:#263445}.rt-admin-top{height:76px;padding:0 30px;display:flex;align-items:center;gap:18px;background:#101b2b;color:#fff;box-shadow:0 4px 18px #101b2b18;position:sticky;top:0;z-index:90}.rt-admin-brand{font-weight:800;letter-spacing:.3px}.rt-admin-brand small{display:block;color:#b8c8bd;font-size:10px;font-weight:500;margin-top:4px}.rt-menu-toggle{width:42px;height:42px;border:1px solid #ffffff38;border-radius:9px;background:#ffffff0c;color:#fff;font-size:23px;cursor:pointer}.rt-admin-top .spacer{flex:1}.rt-admin-user{font-size:12px;color:#d5e0d8}.rt-admin-logout{color:#102033;background:#a8c5ad;padding:10px 15px;border-radius:8px;font-size:12px;font-weight:800;text-decoration:none}.rt-drawer-backdrop{position:fixed;inset:0;background:#07111dcc;z-index:100;opacity:0;visibility:hidden;transition:.25s}.rt-drawer{position:fixed;z-index:101;top:0;left:0;height:100vh;width:min(310px,86vw);padding:25px 20px;background:#101b2b;color:white;transform:translateX(-105%);transition:transform .28s ease;box-shadow:15px 0 40px #0003}.rt-drawer.open{transform:translateX(0)}.rt-drawer-backdrop.open{opacity:1;visibility:visible}.rt-drawer h3{margin:0 0 5px}.rt-drawer p{color:#aebfb4;font-size:11px;margin:0 0 25px}.rt-drawer nav a{display:block;padding:13px 14px;margin:5px 0;border-radius:8px;text-decoration:none;color:#d5e0d8;font-size:13px}.rt-drawer nav a:hover,.rt-drawer nav a.active{background:#263d50;color:#c4ddc9;border-left:3px solid #a8c5ad}.main{padding:30px;min-width:0}.topbar{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:28px}.topbar h1{font-size:24px;color:#142b48;margin:0 0 7px}.topbar p{font-size:13px;color:#7b899a;margin:0}.topbar-actions{display:flex;align-items:center;gap:10px}.admin-info{background:#fff;padding:11px 16px;border-radius:10px;font-size:12px;font-weight:600;border:1px solid #e6ebf1}.btn-logout{display:inline-block;padding:11px 17px;background:#dc3545;color:#fff;text-decoration:none;border-radius:8px;font-size:12px;font-weight:600}.page-content{min-width:0}.footer{margin-top:30px;text-align:center;color:#9aa5b3;font-size:11px}
@media(max-width:650px){.rt-admin-top{height:66px;padding:0 14px}.rt-admin-user{display:none}.main{padding:20px 14px}.topbar{align-items:flex-start;flex-direction:column}.topbar h1{font-size:21px}.topbar-actions{width:100%;flex-wrap:wrap}}
</style><link rel="stylesheet" href="../includes/assets/css/theme.css"></head><body>
<header class="rt-admin-top"><button class="rt-menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false" data-menu-toggle>☰</button><div class="rt-admin-brand">RT 006 / RW 011<small>SISTEM PENGADUAN WARGA · ADMINISTRATOR</small></div><span class="spacer"></span><span class="rt-admin-user">Administrator</span><a class="rt-admin-logout" href="../logout.php" onclick="return confirm('Keluar dari akun administrator?')">Logout</a></header>
<div class="rt-drawer-backdrop" data-menu-backdrop></div><aside class="rt-drawer" data-menu-drawer><h3>Menu Administrator</h3><p>RT 006 / RW 011 · Kebon Jeruk</p><nav>
<?php foreach ($menu as $item): ?><a href="<?= htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8') ?>" class="<?= $currentPage === $item[0] ? 'active' : '' ?>" <?= $currentPage === $item[0] ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($item[1], ENT_QUOTES, 'UTF-8') ?></a><?php endforeach; ?>
<a href="../index.php">Halaman Utama</a></nav></aside>
<script>
(()=>{const b=document.querySelector('[data-menu-toggle]'),d=document.querySelector('[data-menu-drawer]'),o=document.querySelector('[data-menu-backdrop]');if(!b||!d||!o)return;const close=()=>{d.classList.remove('open');o.classList.remove('open');b.setAttribute('aria-expanded','false');b.textContent='☰'};b.addEventListener('click',()=>{const open=!d.classList.contains('open');d.classList.toggle('open',open);o.classList.toggle('open',open);b.setAttribute('aria-expanded',String(open));b.textContent=open?'×':'☰'});o.addEventListener('click',close);document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});})();
</script>
<main class="main"><header class="topbar"><div><h1><?= $safeTitle ?></h1><p><?= $title === 'Evaluasi Model' ? 'Pengukuran performa algoritma Naive Bayes.' : 'Ringkasan dan monitoring pengaduan warga.' ?></p></div></header><section class="page-content">
<?php
    }
}
if (!function_exists('page_end')) {
    function page_end() { ?>
<footer class="footer">© <?= date('Y') ?> Sistem Pengaduan Warga RT 006 / RW 011.</footer></section></main><script src="../includes/assets/js/script.js" defer></script></body></html>
<?php }
}
