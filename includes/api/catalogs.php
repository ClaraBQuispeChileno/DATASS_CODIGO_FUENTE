<?php

function api_list_centros(mysqli $conn, array $user): array {
    if ($user['rol'] === 'Municipalidad') {
        $stmt = $conn->prepare("
            SELECT id, nombre, distrito, provincia, departamento, municipalidad_id
            FROM centros_poblados
            WHERE municipalidad_id = ?
            ORDER BY nombre
        ");
        $municipalidadId = (int) $user['municipalidad_id'];
        $stmt->bind_param("i", $municipalidadId);
    } else {
        $stmt = $conn->prepare("
            SELECT id, nombre, distrito, provincia, departamento, municipalidad_id
            FROM centros_poblados
            ORDER BY nombre
        ");
    }

    $stmt->execute();
    return array_values(array_filter($stmt->get_result()->fetch_all(MYSQLI_ASSOC),
        fn(array $centro): bool => api_user_can_access_centro($conn, $user, (int) $centro['id'])));
}

function api_list_sistemas(mysqli $conn, array $user, int $centroId = 0): array {
    $where = [];
    $types = '';
    $params = [];

    $scopeParams = [];
    $where[] = datass_scope_sql($user, 's.centro_poblado_id', $scopeParams);
    $types .= str_repeat('i', count($scopeParams));
    array_push($params, ...$scopeParams);

    if ($centroId > 0) {
        $where[] = 's.centro_poblado_id = ?';
        $types .= 'i';
        $params[] = $centroId;
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $conn->prepare("
        SELECT s.id, s.nombre, s.tipo_sistema, s.centro_poblado_id, c.nombre AS centro_poblado
        FROM sistemas_agua s
        INNER JOIN centros_poblados c ON c.id = s.centro_poblado_id
        $whereSql
        ORDER BY c.nombre, s.nombre
    ");
    api_bind($stmt, $types, $params);
    $stmt->execute();
    return array_values(array_filter($stmt->get_result()->fetch_all(MYSQLI_ASSOC),
        fn(array $item): bool => api_user_can_access_centro($conn, $user, (int) $item['centro_poblado_id'])));
}

function api_list_jass(mysqli $conn, array $user, int $centroId = 0): array {
    $where = [];
    $types = '';
    $params = [];

    $scopeParams = [];
    $where[] = datass_scope_sql($user, 'j.centro_poblado_id', $scopeParams);
    $types .= str_repeat('i', count($scopeParams));
    array_push($params, ...$scopeParams);

    if ($centroId > 0) {
        $where[] = 'j.centro_poblado_id = ?';
        $types .= 'i';
        $params[] = $centroId;
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $conn->prepare("
        SELECT j.id, j.nombre, j.centro_poblado_id, c.nombre AS centro_poblado
        FROM jass j
        INNER JOIN centros_poblados c ON c.id = j.centro_poblado_id
        $whereSql
        ORDER BY c.nombre, j.nombre
    ");
    api_bind($stmt, $types, $params);
    $stmt->execute();
    return array_values(array_filter($stmt->get_result()->fetch_all(MYSQLI_ASSOC),
        fn(array $item): bool => api_user_can_access_centro($conn, $user, (int) $item['centro_poblado_id'])));
}
