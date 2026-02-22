<?php
session_start();

function fail($msg) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    echo '<h2>Acceso denegado</h2><p>' . htmlspecialchars($msg) . '</p><p><a href="login.php">Volver</a></p>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php'); exit;
}
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
if ($username === '' || $password === '') fail('Usuario y contraseña son obligatorios.');

// DSN from env
$host = getenv('PGHOST') ?: 'localhost';
$port = getenv('PGPORT') ?: '5432';
$dbname = getenv('PGDATABASE') ?: 'postgres';
$dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5
    ]);
} catch (PDOException $e) {
    fail('Credenciales inválidas o error de conexión.');
}

try {
    $sql = "
        SELECT r.rolname
        FROM pg_roles r
        INNER JOIN pg_auth_members m ON r.oid = m.roleid
        INNER JOIN pg_roles u ON m.member = u.oid
        WHERE u.rolname = :username
          AND r.rolname = 'planificacion_academica'
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':username', $username, PDO::PARAM_STR);
    $stmt->execute();
    $row = $stmt->fetch();
    if (!$row) {
        $pdo = null;
        fail('Acceso denegado: No pertenece al grupo de Planificación Académica.');
    }
    session_regenerate_id(true);
    $_SESSION['user'] = $username;
    $_SESSION['role'] = 'planificacion_academica';
    $_SESSION['db_user'] = $username;
    $_SESSION['db_pass'] = $password;
    $_SESSION['authenticated_via_pg'] = true;
    header('Location: vista/inicio_pa.php');
    exit;
} catch (PDOException $e) {
    error_log('login_action error: ' . $e->getMessage());
    fail('Error validando permisos. Contacte al administrador.');
}