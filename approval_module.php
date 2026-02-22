<?php
require_once __DIR__ . '/procesamiento/auth_check.php';
require_once __DIR__ . '/procesamiento/planificacion_service.php';
require_once __DIR__ . '/procesamiento/csrf.php';
require_once __DIR__ . '/procesamiento/approval_actions.php';
ensureAuthenticated();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_cod_grupo'])) {
    approvePlanificacion($_POST['approve_cod_grupo']);
}

$rows = fetchPlanificaciones(['cod_pa'=>$_GET['periodo'] ?? getCurrentPeriod()], 1000, 0);

echo '<h2>Planificaciones pendientes</h2>';
if (empty($rows)) {
    echo '<p>No hay planificaciones pendientes o ocurrió un error.</p>';
} else {
    echo '<table border="1" cellpadding="6" cellspacing="0">';
    echo '<tr><th>Cod Grupo</th><th>UC</th><th>Duración</th><th>Docente</th><th>Día</th><th>Hora inicio</th><th>Hora fin</th><th>Aula</th><th>Est</th><th>Acción</th></tr>';
    foreach ($rows as $r) {
        $cg = (int)$r['cod_grupo'];
        echo '<tr>';
        echo '<td>'.htmlspecialchars($cg).'</td>';
        echo '<td>'.htmlspecialchars($r['nom_uc'] ?? $r['cod_uc']).'</td>';
        echo '<td>'.htmlspecialchars($r['duc_text'] ?? 'Desconocida').'</td>';
        echo '<td>'.htmlspecialchars(($r['docente_apellido'] ?? '').' '.($r['docente_nombre'] ?? '')).'</td>';
        echo '<td>'.htmlspecialchars($r['dia'] ?? '').'</td>';
        echo '<td>'.htmlspecialchars($r['id_ha_inicio'] ?? '').'</td>';
        echo '<td>'.htmlspecialchars($r['id_ha_fin'] ?? '').'</td>';
        echo '<td>'.htmlspecialchars($r['cod_aula'] ?? '').'</td>';
        echo '<td>'.htmlspecialchars($r['cant_estudiantes'] ?? 0).'</td>';
        echo '<td>';
        echo '<form method="post" style="display:inline">';
        echo csrf_input_field();
        echo '<input type="hidden" name="approve_cod_grupo" value="'.htmlspecialchars($cg).'">';
        echo '<button type="submit">Aprobar</button>';
        echo '</form>';
        echo '</td>';
        echo '</tr>';
    }
    echo '</table>';
}