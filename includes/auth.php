<?php
$https = !empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

function current_user(): ?array {
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT user_id, full_name, email, mobile_no, role, status FROM users WHERE user_id = ?');
            $st->execute([$_SESSION['uid']]);
            $row = $st->fetch();
            if ($row && $row['status'] === 'active') $u = $row;
        }
    }
    return $u;
}

/** Role-Based Access Control: every protected page starts with require_role('admin') or ('rider'). */
function require_role(string $role): array {
    $u = current_user();
    if (!$u) redirect(BASE . '/login.php');
    if ($u['role'] !== $role) redirect(BASE . ($u['role'] === 'admin' ? '/admin/' : '/rider/'));
    return $u;
}
