<?php
/** Konfigurasi sesi dan autentikasi administrator. */
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_name('RT006SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

const RT_SESSION_IDLE = 1800;       // 30 menit tanpa aktivitas
const RT_SESSION_ABSOLUTE = 28800;  // 8 jam sejak login
const RT_CSRF_LIFETIME = 1800;      // 30 menit

function csrfToken(): string {
    if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_exp']) || time() > (int) $_SESSION['csrf_exp']) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_exp'] = time() + RT_CSRF_LIFETIME;
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool {
    return !empty($_SESSION['csrf_token']) && !empty($_SESSION['csrf_exp'])
        && time() <= (int) $_SESSION['csrf_exp']
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

function destroyAdminSession(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $p['path'],
            'domain' => $p['domain'],
            'secure' => $p['secure'],
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
    session_destroy();
}

function requireAdmin(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: ../login.php');
        exit;
    }
    $now = time();
    $last = (int) ($_SESSION['last_activity'] ?? 0);
    $created = (int) ($_SESSION['created_at'] ?? 0);
    if (!$last || !$created || ($now - $last) > RT_SESSION_IDLE || ($now - $created) > RT_SESSION_ABSOLUTE) {
        destroyAdminSession();
        header('Location: ../login.php?expired=1');
        exit;
    }
    $_SESSION['last_activity'] = $now;
}
