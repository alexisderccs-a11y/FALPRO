<?php
require_once __DIR__ . '/../procesamiento/auth_check.php';
require_once __DIR__ . '/../procesamiento/csrf.php';
require_once __DIR__ . '/../procesamiento/planificacion_service.php';
ensureAuthenticated();

$currentPeriod = getCurrentPeriod();
$extensiones = []; try{ $extensiones = getAll('public.extension_nucleo','cod_en,descripcion_en','descripcion_en'); }catch(Exception $e){}
$unidades = []; try{ $unidades = getAll('public.unidad_curricular','cod_uc,nom_uc,duc','nom_uc'); }catch(Exception $e){}
$docentes = []; try{ $docentes = getAll('public.docente','cedula,nombre,apellido','apellido,nombre'); }catch(Exception $e){}
$aulas = []; try{ $aulas = getAll('public.aulas','cod_aula,descripcion_aula','cod_aula'); }catch(Exception $e){}
$horarios = []; try{ $horarios = getAll('public.horario_academico','id_ha,hora_academica','id_ha'); }catch(Exception $e){}
$semanas = []; try{ $semanas = getAll('public.semana_clase','cod_sc,descripcion_sc','cod_sc'); }catch(Exception $e){}

$errors=[]; $message=null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) $errors[]='Token CSRF inválido.';
    $data = [
        'cod_pa' => $currentPeriod,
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
    if (empty($data['cod_uc'])) $errors[]='Seleccione unidad curricular.';
    if (empty($data['cedula_doc'])) $errors[]='Seleccione docente.';
    if (empty($data['cod_aula'])) $errors[]='Seleccione aula.';
    if (empty($data['dia'])) $errors[]='Seleccione día.';
    if ($data['id_ha_inicio'] <= 0 || $data['id_ha_fin'] <= 0 || $data['id_ha_inicio'] >= $data['id_ha_fin']) $errors[]='Rango horario inválido.';
    if (empty($errors)) {
        if (checkConflict($data['cod_pa'],$data['id_ha_inicio'],$data['id_ha_fin'],$data['dia'],$data['cedula_doc'],$data['cod_aula'])) {
            $errors[]='Conflicto: docente o aula ocupados en ese rango horario.';
        } else {
            $new = createPlanificacion($data);
            if ($new === false) $errors[]='No se pudo crear la planificación.';
            else $message = "Planificación creada. Código grupo: ".htmlspecialchars($new);
        }
    }
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Crear Planificación</title></head><body>
<?php include 'componentes/header.php'; ?>
<main>
  <h2>Crear Planificación</h2>
  <?php if ($message) echo '<p style="color:green">'.$message.'</p>'; if ($errors) { echo '<ul style="color:#900">'; foreach ($errors as $e) echo '<li>'.htmlspecialchars($e).'</li>'; echo '</ul>'; } ?>
  <form method="post" action="">
    <?php echo csrf_input_field(); ?>
    <label>Periodo <input type="text" disabled value="<?php echo htmlspecialchars($currentPeriod); ?>"></label>
    <label>Unidad Curricular
      <select name="cod_uc"><option value="">--</option><?php foreach($unidades as $u) echo '<option value="'.htmlspecialchars($u['cod_uc']).'">'.htmlspecialchars($u['nom_uc']).'</option>'; ?></select>
    </label>
    <label>Docente
      <select name="cedula_doc"><option value="">--</option><?php foreach($docentes as $d) echo '<option value="'.htmlspecialchars($d['cedula']).'">'.htmlspecialchars($d['apellido'].' '.$d['nombre']).'</option>'; ?></select>
    </label>
    <label>Aula
      <select name="cod_aula"><option value="">--</option><?php foreach($aulas as $a) echo '<option value="'.htmlspecialchars($a['cod_aula']).'">'.htmlspecialchars($a['descripcion_aula']).'</option>'; ?></select>
    </label>
    <label>Extensión
      <select name="cod_en"><option value="">--</option><?php foreach($extensiones as $en) echo '<option value="'.htmlspecialchars($en['cod_en']).'">'.htmlspecialchars($en['descripcion_en']).'</option>'; ?></select>
    </label>
    <label>Día
      <select name="dia"><option value="">--</option><option>LUNES</option><option>MARTES</option><option>MIERCOLES</option><option>JUEVES</option><option>VIERNES</option></select>
    </label>
    <label>Hora inicio
      <select name="id_ha_inicio"><option value="">--</option><?php foreach($horarios as $h) echo '<option value="'.htmlspecialchars($h['id_ha']).'">'.htmlspecialchars($h['hora_academica']).'</option>'; ?></select>
    </label>
    <label>Hora fin
      <select name="id_ha_fin"><option value="">--</option><?php foreach($horarios as $h) echo '<option value="'.htmlspecialchars($h['id_ha']).'">'.htmlspecialchars($h['hora_academica']).'</option>'; ?></select>
    </label>
    <label>Semana
      <select name="cod_sc"><option value="">--</option><?php foreach($semanas as $s) echo '<option value="'.htmlspecialchars($s['cod_sc']).'">'.htmlspecialchars($s['descripcion_sc']).'</option>'; ?></select>
    </label>
    <label>Cantidad estimada <input type="number" name="cant_estudiantes" min="0"></label>
    <button type="submit">Crear</button>
  </form>
</main>
</body></html>