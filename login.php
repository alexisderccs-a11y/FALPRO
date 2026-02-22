<?php
// login form
?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><title>Login - Planificación Académica</title></head>
<body>
  <h2>Acceso - Planificación Académica</h2>
  <form method="post" action="login_action.php" autocomplete="off">
    <label>Cédula (usuario)<br><input type="text" name="username" required></label><br>
    <label>Contraseña<br><input type="password" name="password" required></label><br>
    <button type="submit">Entrar</button>
  </form>
  <p>Autenticación nativa PostgreSQL. Usa usuario y contraseña DB proporcionados por Katy.</p>
</body>
</html>