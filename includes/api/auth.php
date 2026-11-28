<?php

function api_bearer_token(): ?string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $authorization = $headers['Authorization'] ?? $headers['authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');

    if (preg_match('/Bearer\s+(.+)/i', $authorization, $matches)) {
        return trim($matches[1]);
    }

    return null;
}

function api_current_user(mysqli $conn): array {
    $token = api_bearer_token();
    if (!$token) {
        api_error('Token requerido.', 401);
    }

    $hash = hash('sha256', $token);
    $stmt = $conn->prepare("
        SELECT u.id, u.nombre, u.correo, u.municipalidad_id, r.nombre_rol AS rol, t.id AS token_id
        FROM api_tokens t
        INNER JOIN usuarios u ON u.id = t.usuario_id
        INNER JOIN roles r ON r.id = u.rol_id
        WHERE t.token_hash = ?
          AND t.rol_emision = u.rol_id
          AND t.revocado = 0
          AND t.fecha_expiracion > NOW()
          AND u.estado = 1
        LIMIT 1
    ");
    $stmt->bind_param("s", $hash);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || !in_array($user['rol'], ROLES_ASIGNABLES, true)) {
        api_error('Token inválido o expirado.', 401);
    }

    $stmtUpdate = $conn->prepare("UPDATE api_tokens SET ultimo_uso = NOW() WHERE id = ?");
    $stmtUpdate->bind_param("i", $user['token_id']);
    $stmtUpdate->execute();

    return $user;
}

function api_require_roles(array $user, array $roles): void {
    if (!in_array($user['rol'], $roles, true)) {
        api_error('No tienes permiso para esta operación.', 403);
    }
}

function api_user_can_access_centro(mysqli $conn, array $user, int $centroId): bool {
    return datass_can_access_centro($conn, $user, $centroId);
}
