<?php
require_once __DIR__ . '/../procesamiento/auth_check.php';
require_once __DIR__ . '/../procesamiento/planificacion_service.php';
ensureAuthenticated();

$currentPeriod = getCurrentPeriod();
$totalDocentes = 0;
try { $pdo = getPdoConnection(); $r = $pdo->query("SELECT COUNT(*) AS cnt FROM public.docente")->fetch(); $totalDocentes = intval($r['cnt'] ?? 0);} catch(Exception $e){}
$totalAulas = 0; try{ $pdo = getPdoConnection(); $r = $pdo->query("SELECT COUNT(*) AS cnt FROM public.aulas")->fetch(); $totalAulas = intval($r['cnt'] ?? 0);}catch(Exception $e){}
$totalEstudiantes = 0; try{ $pdo = getPdoConnection(); $r = $pdo->query("SELECT COUNT(*) AS cnt FROM public.estudiante")->fetch(); $totalEstudiantes = intval($r['cnt'] ?? 0);}catch(Exception $e){}
$totalGrupos = countRegistros(['cod_pa'=>$currentPeriod]);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Inicio</title><link rel="stylesheet" href="estilos/styles_inicio.css"></head><body>
<?php include 'componentes/header.php'; ?>
<main>
  <h2>Dashboard - Periodo: <?php echo htmlspecialchars($currentPeriod); ?></h2>
  <div class="dashboard-grid">
    <div class="card"><h3>Docentes</h3><p class="num"><?php echo $totalDocentes; ?></p></div>
    <div class="card"><h3>Aulas</h3><p class="num"><?php echo $totalAulas; ?></p></div>
    <div class="card"><h3>Estudiantes</h3><p class="num"><?php echo $totalEstudiantes; ?></p></div>
    <div class="card"><h3>Grupos planificados</h3><p class="num"><?php echo $totalGrupos; ?></p></div>
  </div>
</main>
</body></html>