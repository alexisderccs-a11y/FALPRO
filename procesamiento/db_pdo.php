<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

function getPdoConnection($user = null, $password = null)
{
    if ($user === null) $user = $_SESSION['db_user'] ?? null;
    if ($password === null) $password = $_SESSION['db_pass'] ?? null;
    if (empty($user) || $password === null) throw new PDOException('Credenciales DB no disponibles en sesión.');

    $host = getenv('PGHOST') ?: 'localhost';
    $port = getenv('PGPORT') ?: '5432';
    $dbname = getenv('PGDATABASE') ?: 'postgres';
    $dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5
    ];

    $pdo = new PDO($dsn, $user, $password, $options);
    $pdo->exec("SET NAMES 'UTF8'");
    $pdo->exec("SET search_path TO public");
    return $pdo;
}