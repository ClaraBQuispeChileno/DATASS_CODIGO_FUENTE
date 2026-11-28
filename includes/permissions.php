<?php

function datass_scope_sql(array $user, string $center, array &$params): string {
    if ($user['rol'] === 'Administrador') { return '1 = 1'; }
    if (!in_array($user['rol'], ROLES_ASIGNABLES, true)) { return '1 = 0'; }
    $params[] = (int) $user['id'];
    $sql = "EXISTS (SELECT 1 FROM usuario_centros_poblados uc WHERE uc.centro_poblado_id = $center AND uc.usuario_id = ?)";
    if ($user['rol'] === 'Usuario externo' && !empty($user['municipalidad_id'])) {
        $params[] = (int) $user['municipalidad_id'];
        $sql .= " AND EXISTS (SELECT 1 FROM centros_poblados cp WHERE cp.id = $center AND cp.municipalidad_id = ?)";
    }
    return $sql;
}

function user_can_access_centro(mysqli $conn, int $centroId): bool {
    return datass_can_access_centro($conn, datass_session_user(), $centroId);
}

function datass_can_access_centro(mysqli $conn, array $user, int $centroId): bool {
    $params = [$centroId];
    $scope = datass_scope_sql($user, 'c.id', $params);
    $stmt = $conn->prepare("SELECT 1 FROM centros_poblados c WHERE c.id = ? AND $scope");
    $stmt->execute($params);
    return $stmt->get_result()->num_rows > 0;
}

function datass_ficha_scope_sql(array $user, array &$params): string {
    $scope = datass_scope_sql($user, 'f.centro_poblado_id', $params);
    if (in_array($user['rol'], ['Técnico', 'Usuario externo'], true)) {
        $params[] = (int) $user['id'];
        $scope .= ' AND f.creado_por = ?';
    }
    return $scope;
}
