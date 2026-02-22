<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
function get_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}
function csrf_input_field() {
    $t = htmlspecialchars(get_csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $t . '">';
}
function validate_csrf($token, $max_age = 3600) {
    if (empty($token) || empty($_SESSION['csrf_token'])) return false;
    if (!empty($_SESSION['csrf_token_time']) && time() - $_SESSION['csrf_token_time'] > $max_age) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}