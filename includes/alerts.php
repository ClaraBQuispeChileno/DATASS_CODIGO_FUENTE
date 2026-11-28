<?php

const DATASS_ALERT_FICHA_JOIN = 'LEFT JOIN ficha_red_distribucion am ON am.id = a.medicion_id
    INNER JOIN ficha_tecnica f ON f.id = COALESCE(a.ficha_id, am.ficha_id)
        AND (a.medicion_id IS NULL OR am.ficha_id = f.id)';

function datass_close_alert(mysqli $conn, array $user, int $id): int {
    if ($user['rol'] !== 'Supervisor') { return 403; }
    $params = [$id];
    $scope = datass_scope_sql($user, 'f.centro_poblado_id', $params);
    $join = DATASS_ALERT_FICHA_JOIN;
    $stmt = $conn->prepare("UPDATE alertas a $join
        SET a.estado = 'Atendida' WHERE a.id = ? AND $scope AND a.estado = 'Pendiente' AND a.tipo = 'Cloro residual'");
    $stmt->execute($params);
    if ($stmt->affected_rows === 1) { return 200; }
    $stmt = $conn->prepare("SELECT 1 FROM alertas a $join
        WHERE a.id = ? AND $scope AND a.tipo = 'Cloro residual'");
    $stmt->execute($params);
    return $stmt->get_result()->num_rows ? 409 : 404;
}
