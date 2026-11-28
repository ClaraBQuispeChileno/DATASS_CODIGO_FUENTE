<?php

function api_list_alertas(mysqli $conn, array $user): array {
    sync_chlorine_alerts($conn);

    $where = ["a.tipo = 'Cloro residual'"];
    $types = '';
    $params = [];

    if (isset($_GET['estado'])) {
        if (!in_array($_GET['estado'], ['Pendiente', 'Atendida'], true)) {
            throw new ApiException('Estado de alerta invalido.', 422);
        }
        $where[] = 'a.estado = ?'; $types .= 's'; $params[] = $_GET['estado'];
    }
    if (isset($_GET['centro_id'])) {
        $where[] = 'f.centro_poblado_id = ?'; $types .= 'i'; $params[] = (int) $_GET['centro_id'];
    }
    $limit = max(1, min(100, (int) ($_GET['per_page'] ?? 50)));
    $offset = (max(1, min(100000, (int) ($_GET['page'] ?? 1))) - 1) * $limit;

    $scopeParams = [];
    $where[] = datass_scope_sql($user, 'f.centro_poblado_id', $scopeParams);
    $types .= str_repeat('i', count($scopeParams));
    array_push($params, ...$scopeParams);

    $whereSql = 'WHERE ' . implode(' AND ', $where);
    $stmt = $conn->prepare("
        SELECT a.id, f.id AS ficha_id, a.fecha_alerta, a.estado, a.nivel_cloro, a.severidad,
               a.descripcion, COALESCE(c.nombre, f.localidad_anexo) AS centro_poblado,
               f.fecha_registro
        FROM alertas a
        " . DATASS_ALERT_FICHA_JOIN . "
        LEFT JOIN centros_poblados c ON c.id = f.centro_poblado_id
        $whereSql
        ORDER BY a.fecha_alerta DESC, a.id DESC
        LIMIT $limit OFFSET $offset
    ");
    api_bind($stmt, $types, $params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function api_cloro_report(mysqli $conn, array $user): array {
    $where = [];
    $types = 'dd';
    $params = [CLORO_MIN_MGL, CLORO_MAX_MGL];

    $scopeParams = [];
    $where[] = datass_scope_sql($user, 'f.centro_poblado_id', $scopeParams);
    $types .= str_repeat('i', count($scopeParams));
    array_push($params, ...$scopeParams);

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $conn->prepare("
        SELECT f.id, f.fecha_registro, f.cloro_residual_mgL, f.usuario_nombre,
               COALESCE(c.nombre, f.localidad_anexo, 'Sin centro poblado') AS centro_poblado,
               CASE
                   WHEN f.cloro_residual_mgL < ? THEN 'Bajo'
                   WHEN f.cloro_residual_mgL > ? THEN 'Alto'
                   WHEN f.cloro_residual_mgL IS NULL THEN 'Sin dato'
                   ELSE 'Normal'
               END AS estado_cloro
        FROM ficha_tecnica f
        LEFT JOIN centros_poblados c ON c.id = f.centro_poblado_id
        $whereSql
        ORDER BY f.fecha_registro DESC, f.id DESC
        LIMIT 500
    ");
    api_bind($stmt, $types, $params);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $summary = ['total' => 0, 'bajo' => 0, 'normal' => 0, 'alto' => 0, 'sin_dato' => 0];
    foreach ($items as $item) {
        $summary['total']++;
        if ($item['estado_cloro'] === 'Bajo') { $summary['bajo']++; }
        elseif ($item['estado_cloro'] === 'Alto') { $summary['alto']++; }
        elseif ($item['estado_cloro'] === 'Normal') { $summary['normal']++; }
        else { $summary['sin_dato']++; }
    }

    return ['summary' => $summary, 'items' => $items];
}

function api_puntos_criticos(mysqli $conn, array $user): array {
    sync_chlorine_alerts($conn);

    $where = [];
    $types = '';
    $params = [];

    if ($user['rol'] === 'Municipalidad') {
        $where[] = 'c.municipalidad_id = ?';
        $types .= 'i';
        $params[] = (int) $user['municipalidad_id'];
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $conn->prepare("
        SELECT
            c.id AS centro_poblado_id,
            COALESCE(c.nombre, f.localidad_anexo, 'Sin centro poblado') AS centro_poblado,
            COALESCE(c.distrito, f.distrito) AS distrito,
            COALESCE(c.provincia, f.provincia) AS provincia,
            COUNT(f.id) AS total_fichas,
            SUM(CASE WHEN f.cloro_residual_mgL < ? THEN 1 ELSE 0 END) AS cloro_bajo,
            SUM(CASE WHEN f.cloro_residual_mgL > ? THEN 1 ELSE 0 END) AS cloro_alto,
            SUM(COALESCE(a.pendientes, 0)) AS alertas_pendientes,
            MAX(f.fecha_registro) AS ultima_fecha,
            AVG(f.cloro_residual_mgL) AS promedio_cloro
        FROM ficha_tecnica f
        LEFT JOIN centros_poblados c ON c.id = f.centro_poblado_id
        LEFT JOIN (
            SELECT ficha_id, SUM(estado = 'Pendiente') AS pendientes
            FROM alertas WHERE tipo = 'Cloro residual' GROUP BY ficha_id
        ) a ON a.ficha_id = f.id
        $whereSql
        GROUP BY c.id, centro_poblado, distrito, provincia
        HAVING cloro_bajo > 0 OR cloro_alto > 0 OR alertas_pendientes > 0
        ORDER BY alertas_pendientes DESC, cloro_bajo DESC, cloro_alto DESC, ultima_fecha DESC
        LIMIT 100
    ");
    $allTypes = 'dd' . $types;
    $allParams = array_merge([CLORO_MIN_MGL, CLORO_MAX_MGL], $params);
    api_bind($stmt, $allTypes, $allParams);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function api_mapa_puntos(mysqli $conn, array $user, array $filters = [], ?int &$total = null): array {
    $where = ["m.latitud IS NOT NULL", "m.longitud IS NOT NULL"];
    $params = [];
    $where[] = datass_scope_sql($user, 'f.centro_poblado_id', $params);
    if (!empty($filters['centro'])) {
        $where[] = 'f.centro_poblado_id = ?';
        $params[] = $filters['centro'];
    }
    foreach (['desde' => '>=', 'hasta' => '<='] as $key => $operator) {
        if (!empty($filters[$key])) {
            $where[] = "m.fecha_muestreo $operator ?";
            $params[] = $filters[$key];
        }
    }
    switch ($filters['estado'] ?? '') {
        case 'Bajo': $where[] = 'm.cloro_residual_mgL < ?'; $params[] = CLORO_MIN_MGL; break;
        case 'Alto': $where[] = 'm.cloro_residual_mgL > ?'; $params[] = CLORO_MAX_MGL; break;
        case 'Normal':
            $where[] = 'm.cloro_residual_mgL BETWEEN ? AND ?';
            array_push($params, CLORO_MIN_MGL, CLORO_MAX_MGL);
            break;
        case 'Sin dato': $where[] = 'm.cloro_residual_mgL IS NULL'; break;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);
    if (func_num_args() >= 4) {
        $count = $conn->prepare("SELECT COUNT(*) FROM ficha_red_distribucion m JOIN ficha_tecnica f ON f.id = m.ficha_id $whereSql");
        $count->execute($params);
        $total = (int) $count->get_result()->fetch_row()[0];
    }
    $stmt = $conn->prepare("
        SELECT
            m.id AS medicion_id,
            m.ficha_id,
            m.ubicacion_punto,
            m.fecha_muestreo,
            m.hora_muestreo,
            m.cloro_residual_mgL,
            m.latitud,
            m.longitud,
            m.precision_gps,
            m.gps_estado,
            COALESCE(c.nombre, f.localidad_anexo, 'Sin centro poblado') AS centro_poblado,
            CASE
                WHEN m.cloro_residual_mgL < ? THEN 'Bajo'
                WHEN m.cloro_residual_mgL > ? THEN 'Alto'
                WHEN m.cloro_residual_mgL IS NULL THEN 'Sin dato'
                ELSE 'Normal'
            END AS estado_cloro
        FROM ficha_red_distribucion m
        INNER JOIN ficha_tecnica f ON f.id = m.ficha_id
        LEFT JOIN centros_poblados c ON c.id = f.centro_poblado_id
        $whereSql
        ORDER BY m.fecha_muestreo DESC, m.id DESC
        LIMIT 300
    ");
    $allParams = array_merge([CLORO_MIN_MGL, CLORO_MAX_MGL], $params);
    $stmt->execute($allParams);
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
