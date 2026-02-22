<?php
require_once __DIR__ . '/../procesamiento/auth_check.php';
require_once __DIR__ . '/../procesamiento/planificacion_service.php';
ensureAuthenticated();

$selectedPeriod = $_GET['periodo'] ?? getCurrentPeriod();
$filterNucleo = $_GET['nucleo'] ?? '';
$filterUC = $_GET['uc'] ?? '';
$filterDocente = $_GET['docente'] ?? '';

$page = max(1,intval($_GET['page'] ?? 1));
$perPage = 15; $offset = ($page-1)*$perPage;
$filters = ['cod_pa'=>$selectedPeriod,'cod_nucleo'=>$filterNucleo,'cod_uc'=>$filterUC,'docente'=>$filterDocente];

$total = countRegistros($filters);
$rows = fetchPlanificaciones($filters,$perPage,$offset);

$periods = getAll('public.periodo_academico','cod_pa','cod_pa');
$nucleos = getAll('public.nucleo','cod_nucleo,nom_nucleo','nom_nucleo');
$unidades = getAll('public.unidad_curricular','cod_uc,nom_uc','nom_uc');
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Gestión</title></head><body>
<?php include 'componentes/header.php'; ?>
<main>
  <h2>Gestión de Planificaciones</h2>
  <form method="get" action="">
    <label>Periodo <select name="periodo"><?php foreach($periods as $p) echo '<option '.($p['cod_pa']==$selectedPeriod?'selected':'').' value="'.htmlspecialchars($p['cod_pa']).'">'.htmlspecialchars($p['cod_pa']).'</option>'; ?></select></label>
    <label>Núcleo <select name="nucleo"><option value="">--</option><?php foreach($nucleos as $n) echo '<option '.($n['cod_nucleo']==$filterNucleo?'selected':'').' value="'.htmlspecialchars($n['cod_nucleo']).'">'.htmlspecialchars($n['nom_nucleo']).'</option>'; ?></select></label>
    <label>UC <select name="uc"><option value="">--</option><?php foreach($unidades as $u) echo '<option '.($u['cod_uc']==$filterUC?'selected':'').' value="'.htmlspecialchars($u['cod_uc']).'">'.htmlspecialchars($u['nom_uc']).'</option>'; ?></select></label>
    <label>Docente <input type="text" name="docente" value="<?php echo htmlspecialchars($filterDocente); ?>"></label>
    <button type="submit">Filtrar</button>
  </form>

  <p>Mostrando <?php echo count($rows); ?> de <?php echo $total; ?> registros.</p>

  <table border="1">
    <thead><tr><th>Cod Grupo</th><th>UC</th><th>Duración</th><th>Docente</th><th>Aula</th><th>Día</th><th>Hora inicio</th><th>Hora fin</th><th>Est</th><th>Acciones</th></tr></thead>
    <tbody>
    <?php foreach($rows as $r): ?>
      <tr>
        <td><?php echo htmlspecialchars($r['cod_grupo']); ?></td>
        <td><?php echo htmlspecialchars($r['nom_uc'] ?? $r['cod_uc']); ?></td>
        <td><?php echo htmlspecialchars($r['duc_text'] ?? 'Desconocida'); ?></td>
        <td><?php echo htmlspecialchars(($r['docente_apellido'] ?? '').' '.($r['docente_nombre'] ?? '')); ?></td>
        <td><?php echo htmlspecialchars($r['descripcion_aula'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($r['dia'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($r['id_ha_inicio'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($r['id_ha_fin'] ?? ''); ?></td>
        <td><?php echo htmlspecialchars($r['cant_estudiantes'] ?? 0); ?></td>
        <td><a href="editar_planificacion.php?id=<?php echo urlencode($r['cod_grupo']); ?>">Editar</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="pagination"><?php for($p=1;$p<=max(1,ceil($total/$perPage));$p++) echo '<a href="?'.http_build_query(array_merge($_GET,['page'=>$p])).'">'.$p.'</a> '; ?></div>
</main>
</body></html>