<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','domain'=>$_SERVER['HTTP_HOST'] ?? '','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
function ensureAuthenticated() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['authenticated_via_pg']) || empty($_SESSION['user'])) {
        header('Location: /login.php');
        exit();
    }
}