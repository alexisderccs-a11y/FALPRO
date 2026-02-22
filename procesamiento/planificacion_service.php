<?php
require_once __DIR__ . '/db_pdo.php';
require_once __DIR__ . '/schema_helper.php';

/* Map duc numeric to text */
function mapDucToText($duc) {
    $v = intval($duc);
    if ($v === 1) return 'Semestral';
    if ($v === 2) return 'Anualizada';
    return 'Desconocida';
}

function getCurrentPeriod() {
    try {
        $pdo = getPdoConnection();
        $r = $pdo->query("SELECT cod_pa FROM public.periodo_academico ORDER BY cod_pa DESC LIMIT 1")->fetch();
        return $r['cod_pa'] ?? date('Y') . '-1';
    } catch (PDOException $e) {
        error_log('getCurrentPeriod: '.$e->getMessage());
        return date('Y') . '-1';
    }
}

/* CREATE planificacion_academica + planificacion_horario */
function createPlanificacion(array $data) {
    try {
        $pdo = getPdoConnection();
        $pdo->beginTransaction();

        $sql = "INSERT INTO public.planificacion_academica
                (cedula_doc, cod_uc, cod_pa, cod_en, cant_estudiantes, aprobado, fecha)
                VALUES (:ced,:uc,:pa,:en,:cant, false, NOW())
                RETURNING cod_grupo";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':ced' => $data['cedula_doc'],
            ':uc'  => $data['cod_uc'],
            ':pa'  => $data['cod_pa'],
            ':en'  => $data['cod_en'] ?: null,
            ':cant'=> $data['cant_estudiantes'] ?: 0
        ]);
        $new = $stmt->fetch();
        $cod_grupo = $new['cod_grupo'];

        # Insert horario
        $sql2 = "INSERT INTO public.planificacion_horario
                 (cod_grupo, cod_sc, dia, id_ha_inicio, id_ha_fin, cod_aula)
                 VALUES (:cg, :sc, :dia, :start, :end, :aula)";
        $stmt2 = $pdo->prepare($sql2);
        $stmt2->execute([
            ':cg' => $cod_grupo,
            ':sc' => $data['cod_sc'] ?: null,
            ':dia'=> $data['dia'],
            ':start' => $data['id_ha_inicio'],
            ':end' => $data['id_ha_fin'],
            ':aula' => $data['cod_aula']
        ]);

        $pdo->commit();
        return $cod_grupo;
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        error_log('createPlanificacion error: ' . $e->getMessage());
        return false;
    }
}

function updatePlanificacion($cod_grupo, array $data) {
    try {
        $pdo = getPdoConnection();
        $pdo->beginTransaction();

        $sql = "UPDATE public.planificacion_academica SET
                    cedula_doc = :ced, cod_uc = :uc, cod_pa = :pa, cod_en = :en,
                    cant_estudiantes = :cant, fecha = NOW()
                WHERE cod_grupo = :cg";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':ced' => $data['cedula_doc'],
            ':uc'  => $data['cod_uc'],
            ':pa'  => $data['cod_pa'],
            ':en'  => $data['cod_en'] ?: null,
            ':cant'=> $data['cant_estudiantes'] ?: 0,
            ':cg'  => $cod_grupo
        ]);

        $pdo->prepare("DELETE FROM public.planificacion_horario WHERE cod_grupo = :cg")->execute([':cg' => $cod_grupo]);

        $sql2 = "INSERT INTO public.planificacion_horario
                 (cod_grupo, cod_sc, dia, id_ha_inicio, id_ha_fin, cod_aula)
                 VALUES (:cg, :sc, :dia, :start, :end, :aula)";
        $stmt2 = $pdo->prepare($sql2);
        $stmt2->execute([
            ':cg' => $cod_grupo,
            ':sc' => $data['cod_sc'] ?: null,
            ':dia' => $data['dia'],
            ':start' => $data['id_ha_inicio'],
            ':end' => $data['id_ha_fin'],
            ':aula' => $data['cod_aula']
        ]);

        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        error_log('updatePlanificacion error: '. $e->getMessage());
        return false;
    }
}

function checkConflict($cod_pa, $id_start, $id_end, $dia, $cedula_doc = null, $cod_aula = null, $exclude_cod_grupo = null) {
    try {
        $pdo = getPdoConnection();
        $params = [':cod_pa' => $cod_pa, ':start' => $id_start, ':end' => $id_end, ':dia' => $dia];
        $where = "pa.cod_pa = :cod_pa AND ph.dia = :dia AND (ph.id_ha_inicio < :end AND ph.id_ha_fin > :start)";
        if ($cedula_doc) { $where .= " AND pa.cedula_doc = :ced"; $params[':ced'] = $cedula_doc; }
        if ($cod_aula) { $where .= " AND ph.cod_aula = :aula"; $params[':aula'] = $cod_aula; }
        if ($exclude_cod_grupo) { $where .= " AND pa.cod_grupo <> :exc"; $params[':exc'] = $exclude_cod_grupo; }

        $sql = "SELECT COUNT(*) AS cnt FROM public.planificacion_horario ph
                INNER JOIN public.planificacion_academica pa ON ph.cod_grupo = pa.cod_grupo
                WHERE $where";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $r = $stmt->fetch();
        return intval($r['cnt'] ?? 0) > 0;
    } catch (PDOException $e) {
        error_log('checkConflict error: ' . $e->getMessage());
        return true;
    }
}

function fetchPlanificaciones($filters = [], $limit = 15, $offset = 0) {
    try {
        $pdo = getPdoConnection();
        $where = ['pa.cod_pa = :cod_pa'];
        $params = [':cod_pa' => $filters['cod_pa'] ?? getCurrentPeriod()];
        if (!empty($filters['cod_nucleo'])) { $where[] = 'en.cod_nucleo = :cod_nucleo'; $params[':cod_nucleo'] = $filters['cod_nucleo']; }
        if (!empty($filters['cod_uc'])) { $where[] = 'pa.cod_uc = :cod_uc'; $params[':cod_uc'] = $filters['cod_uc']; }
        if (!empty($filters['docente'])) { $where[] = '(d.nombre ILIKE :doc OR d.apellido ILIKE :doc)'; $params[':doc'] = '%'.$filters['docente'].'%'; }

        $sql = "SELECT pa.*, d.nombre AS docente_nombre, d.apellido AS docente_apellido, uc.nom_uc, uc.duc AS duc,
                       ph.cod_sc, ph.dia, ph.id_ha_inicio, ph.id_ha_fin, ph.cod_aula,
                       a.descripcion_aula, en.descripcion_en, n.nom_nucleo
                FROM public.planificacion_academica pa
                LEFT JOIN public.docente d ON pa.cedula_doc = d.cedula
                LEFT JOIN public.unidad_curricular uc ON pa.cod_uc = uc.cod_uc
                LEFT JOIN public.planificacion_horario ph ON pa.cod_grupo = ph.cod_grupo
                LEFT JOIN public.aulas a ON ph.cod_aula = a.cod_aula
                LEFT JOIN public.extension_nucleo en ON pa.cod_en = en.cod_en
                LEFT JOIN public.nucleo n ON en.cod_nucleo = n.cod_nucleo
                WHERE " . implode(' AND ', $where) . "
                ORDER BY pa.cod_grupo DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['duc_text'] = isset($r['duc']) ? mapDucToText($r['duc']) : 'Desconocida';
        }
        return $rows;
    } catch (PDOException $e) {
        error_log('fetchPlanificaciones error: ' . $e->getMessage());
        return [];
    }
}

function countRegistros($filters = []) {
    try {
        $pdo = getPdoConnection();
        $where = ['pa.cod_pa = :cod_pa']; $params = [':cod_pa' => $filters['cod_pa'] ?? getCurrentPeriod()];
        if (!empty($filters['cod_nucleo'])) { $where[] = 'en.cod_nucleo = :cod_nucleo'; $params[':cod_nucleo'] = $filters['cod_nucleo']; }
        if (!empty($filters['cod_uc'])) { $where[] = 'pa.cod_uc = :cod_uc'; $params[':cod_uc'] = $filters['cod_uc']; }
        if (!empty($filters['docente'])) { $where[] = '(d.nombre ILIKE :doc OR d.apellido ILIKE :doc)'; $params[':doc'] = '%'.$filters['docente'].'%'; }
        $sql = "SELECT COUNT(DISTINCT pa.cod_grupo) as total FROM public.planificacion_academica pa
                LEFT JOIN public.docente d ON pa.cedula_doc = d.cedula
                LEFT JOIN public.extension_nucleo en ON pa.cod_en = en.cod_en
                WHERE " . implode(' AND ', $where);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $r = $stmt->fetch();
        return intval($r['total'] ?? 0);
    } catch (PDOException $e) {
        error_log('countRegistros error: ' . $e->getMessage());
        return 0;
    }
}