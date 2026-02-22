<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/db_pdo.php';

function tableExists($table) {
    try {
        $pdo = getPdoConnection();
        $stmt = $pdo->prepare("SELECT 1 FROM information_schema.tables WHERE table_schema='public' AND table_name = :t LIMIT 1");
        $stmt->execute([':t' => $table]);
        return (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("tableExists error: " . $e->getMessage());
        return false;
    }
}

function detectColumn($table, array $candidates) {
    try {
        $pdo = getPdoConnection();
        foreach ($candidates as $col) {
            $stmt = $pdo->prepare("SELECT 1 FROM information_schema.columns WHERE table_schema='public' AND table_name = :t AND column_name = :c LIMIT 1");
            $stmt->execute([':t' => $table, ':c' => $col]);
            if ($stmt->fetchColumn()) return $col;
        }
        return null;
    } catch (PDOException $e) {
        error_log("detectColumn error: " . $e->getMessage());
        return null;
    }
}

function getUnidadCurricularDurationColumn() {
    return detectColumn('unidad_curricular', ['duc', 'd_uc', 'duracion']);
}