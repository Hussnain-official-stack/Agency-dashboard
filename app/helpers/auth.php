<?php
// app/helpers/auth.php
function requireLogin(): void  { if (empty($_SESSION['user_id'])) redirect(APP_URL.'/login.php'); }
function requireAdmin(): void  { requireLogin(); if ($_SESSION['user_role']!=='admin') redirect(APP_URL.'/client/dashboard.php'); }
function requireClient(): void { requireLogin(); if ($_SESSION['user_role']!=='client') redirect(APP_URL.'/admin/dashboard.php'); }
function isLoggedIn(): bool    { return !empty($_SESSION['logged_in']); }
function isAdmin(): bool       { return ($_SESSION['user_role'] ?? '') === 'admin'; }
function loginUser(array $u): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $u['id'];
    $_SESSION['user_name'] = $u['name'];
    $_SESSION['user_email']= $u['email'];
    $_SESSION['user_role'] = $u['role'];
    $_SESSION['logged_in'] = true;
}
function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    return db1('SELECT id,name,email,role FROM users WHERE id=? AND is_active=1', [$_SESSION['user_id']]);
}
function redirect(string $url): never { header('Location: '.$url); exit; }
