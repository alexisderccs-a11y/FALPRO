<?php
require_once __DIR__ . '/db_pdo.php';
require_once __DIR__ . '/csrf.php';

function approvePlanificacion($cod_grupo) {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        echo '<div style="color:#900">Token CSRF inválido.</div>'; return false;
    }
    $cod_grupo = intval($cod_grupo);
    if ($cod_grupo <= 0) { echo '<div style="color:#900">Código inválido.</div>'; return false; }
    try {
        $pdo = getPdoConnection();
        $pdo->beginTransaction();
        $sel = $pdo->prepare("SELECT aprobado FROM public.planificacion_academica WHERE cod_grupo = :cg FOR UPDATE");
        $sel->execute([':cg' => $cod_grupo]);
        $row = $sel->fetch();
        if (!$row) { $pdo->rollBack(); echo '<div style="color:#900">Planificación no encontrada.</div>'; return false; }
        if ($row['aprobado']) { $pdo->rollBack(); echo '<div>Ya aprobada.</div>'; return false; }
        $upd = $pdo->prepare("UPDATE public.planificacion_academica SET aprobado = true, fecha = NOW() WHERE cod_grupo = :cg");
        $upd->execute([':cg' => $cod_grupo]);
        $pdo->commit();
        echo '<div style="color:green">Planificación aprobada correctamente.</div>'; return true;
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        $sqlState = $e->getCode();
        error_log('approvePlanificacion PDOException: ' . $e->getMessage());
        if ($sqlState === '42501' || (is_array($e->errorInfo) && isset($e->errorInfo[0]) && $e->errorInfo[0] === '42501')) {
            echo '<div style="color:#900">No tiene permisos suficientes para aprobar. Pida a Katy que otorgue los GRANT necesarios.</div>';
            return false;
        }
        echo '<div style="color:#900">Error al aprobar. Contacte al administrador.</div>'; return false;
    }
}