<?php
require_once __DIR__ . '/../procesamiento/auth_check.php';
require_once __DIR__ . '/../procesamiento/planificacion_service.php';
require_once __DIR__ . '/../procesamiento/csrf.php';
ensureAuthenticated();

$cod_grupo = intval($_GET['id'] ?? 0);
if ($cod_grupo <= 0) header('Location: gestion_planificacion.php');

try {
    $pdo = getPdoConnection();
    $stmt = $pdo->prepare("SELECT pa.*, ph.cod_sc, ph.dia, ph.id_ha_inicio, ph.id_ha_fin, ph.cod_aula FROM public.planificacion_academica pa LEFT JOIN public.planificacion_horario ph ON pa.cod_grupo = ph.cod_grupo WHERE pa.cod_grupo = :cg");
    $stmt->execute([':cg'=>$cod_grupo]);
    $plan = $stmt->fetch();
    if (!$plan) { header('Location: gestion_planificacion.php'); exit; }
} catch (PDOException $e) { error_log('editar load: '.$e->getMessage()); header('Location: gestion_planificacion.php'); exit; }

$unidades = getAll('public.unidad_curricular','cod_uc,nom_uc','nom_uc');
$docentes = getAll('public.docente','cedula,nombre,apellido','apellido,nombre');
$aulas = getAll('public.aulas','cod_aula,descripcion_aula','cod_aula');
$horarios = getAll('public.horario_academico','id_ha,hora_academica','id_ha');
$semanas = getAll('public.semana_clase','cod_sc,descripcion_sc','cod_sc');

$errors=[]; $message=null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) $errors[]='Token CSRF inválido.';
    $data = [
        'cod_pa' => $_POST['cod_pa'] ?? $plan['cod_pa'],
        'cod_uc' => $_POST['cod_uc'] ?? '',
        'cedula_doc' => $_POST['cedula_doc'] ?? '',
        'cod_en' => $_POST['cod_en'] ?? null,
        'cant_estudiantes' => intval($_POST['cant_estudiantes'] ?? 0),
        'cod_sc' => $_POST['cod_sc'] ?? null,
        'dia' => $_POST['dia'] ?? '',
        'id_ha_inicio' => intval($_POST['id_ha_inicio'] ?? 0),
        'id_ha_fin' => intval($_POST['id_ha_fin'] ?? 0),
        'cod_aula' => $_POST['cod_aula'] ?? ''
    ];
    if (empty($data['cod_uc'])) $errors[]='Unidad curricular obligatoria.';
    if (empty($errors)) {
        if (checkConflict($data['cod_pa'],$data['id_ha_inicio'],$data['id_ha_fin'],$data['dia'],$data['cedula_doc'],$data['cod_aula'],$cod_grupo)) {
            $errors[]='Conflicto horario detectado.';
        } else {
            if (updatePlanificacion($cod_grupo,$data)) $message='Actualizado correctamente.'; else $errors[]='No se pudo actualizar.';
        }
    }
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Editar</title></head><body>
<?php include 'componentes/header.php'; ?>
<main>
  <h2>Editar Planificación - <?php echo htmlspecialchars($cod_grupo); ?></h2>
  <?php if ($message) echo '<p style="color:green">'.$message.'</p>'; if ($errors) { echo '<ul style="color:#900">'; foreach ($errors as $e) echo '<li>'.htmlspecialchars($e).'</li>'; echo '</ul>'; } ?>
  <form method="post" action="">
    <?php echo csrf_input_field(); ?>
    <input type="hidden" name="cod_pa" value="<?php echo htmlspecialchars($plan['cod_pa']); ?>">
    <label>Unidad Curricular
      <select name="cod_uc"><?php foreach($unidades as $u) echo '<option '.($u['cod_uc']==$plan['cod_uc']?'selected':'').' value="'.htmlspecialchars($u['cod_uc']).'">'.htmlspecialchars($u['nom_uc']).'</option>'; ?></select>
    </label>
    <label>Docente
      <select name="cedula_doc"><?php foreach($docentes as $d) echo '<option '.($d['cedula']==$plan['cedula_doc']?'selected':'').' value="'.htmlspecialchars($d['cedula']).'">'.htmlspecialchars($d['apellido'].' '.$d['nombre']).'</option>'; ?></select>
    </label>
    <label>Aula
      <select name="cod_aula"><?php foreach($aulas as $a) echo '<option '.($a['cod_aula']==$plan['cod_aula']?'selected':'').' value="'.htmlspecialchars($a['cod_aula']).'">'.htmlspecialchars($a['descripcion_aula']).'</option>'; ?></select>
    </label>
    <label>Día
      <select name="dia"><option value="">--</option><option <?php if($plan['dia']=='LUNES') echo 'selected'; ?>>LUNES</option><option <?php if($plan['dia']=='MARTES') echo 'selected'; ?>>MARTES</option><option <?php if($plan['dia']=='MIERCOLES') echo 'selected'; ?>>MIERCOLES</option><option <?php if($plan['dia']=='JUEVES') echo 'selected'; ?>>JUEVES</option><option <?php if($plan['dia']=='VIERNES') echo 'selected'; ?>>VIERNES</option></select>
    </label>
    <label>Hora inicio
      <select name="id_ha_inicio"><?php foreach($horarios as $h) echo '<option '.($h['id_ha']==$plan['id_ha_inicio']?'selected':'').' value="'.htmlspecialchars($h['id_ha']).'">'.htmlspecialchars($h['hora_academica']).'</option>'; ?></select>
    </label>
    <label>Hora fin
      <select name="id_ha_fin"><?php foreach($horarios as $h) echo '<option '.($h['id_ha']==$plan['id_ha_fin']?'selected':'').' value="'.htmlspecialchars($h['id_ha']).'">'.htmlspecialchars($h['hora_academica']).'</option>'; ?></select>
    </label>
    <label>Semana
      <select name="cod_sc"><?php foreach($semanas as $s) echo '<option '.($s['cod_sc']==$plan['cod_sc']?'selected':'').' value="'.htmlspecialchars($s['cod_sc']).'">'.htmlspecialchars($s['descripcion_sc']).'</option>'; ?></select>
    </label>
    <label>Cantidad estimada<input type="number" name="cant_estudiantes" value="<?php echo htmlspecialchars($plan['cant_estudiantes'] ?? 0); ?>"></label>
    <button type="submit">Actualizar</button>
  </form>
</main>
</body></html>