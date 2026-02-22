<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
?>
<header style="background:#0b5790;color:#fff;padding:.75rem;">
  <nav style="max-width:1100px;margin:0 auto;display:flex;align-items:center;justify-content:space-between;">
    <div>
      <a href="inicio_pa.php" style="color:#fff;margin-right:1rem;text-decoration:none;font-weight:600;">Inicio</a>
      <a href="crear_planificacion.php" style="color:#fff;margin-right:1rem;text-decoration:none;">Crear</a>
      <a href="gestion_planificacion.php" style="color:#fff;margin-right:1rem;text-decoration:none;">Gestión</a>
      <a href="../approval_module.php" style="color:#fff;margin-right:1rem;text-decoration:none;">Aprobación</a>
    </div>
    <div>
      <?php if (!empty($_SESSION['user'])): ?>
        <span style="margin-right:1rem;">Usuario: <?php echo htmlspecialchars($_SESSION['user']); ?></span>
      <?php endif; ?>
      <a href="../procesamiento/logout.php" style="color:#fff;text-decoration:none;">Salir</a>
    </div>
  </nav>
</header>