<?php
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/../includes/asistencia.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PATCH, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$route = api_route();
$route = preg_replace('#^/v1(?=/|$)#', '', $route) ?: '/';

try {
    if ($route === '/' && $method === 'GET') {
        api_json([
            'ok' => true,
            'name' => 'SGMCR API',
            'version' => 'fase-3',
            'routes' => [
                'POST /auth/login',
                'GET /me',
                'GET /centros',
                'GET /sistemas',
                'GET /jass',
                'GET /fichas',
                'POST /fichas',
                'POST /sync/fichas',
                'GET /asistencias',
                'GET /visitas',
                'POST /asistencias',
                'GET /alertas',
                'GET /puntos-criticos',
                'GET /mapa/puntos',
                'GET /reportes/cloro',
            ],
        ]);
    }

    if ($route === '/auth/login' && $method === 'POST') {
        $input = api_input();
        $correo = trim((string) ($input['correo'] ?? $input['email'] ?? ''));
        $contrasena = (string) ($input['contrasena'] ?? $input['password'] ?? '');

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $contrasena === '') {
            api_error('Correo y contraseña son obligatorios.', 422);
        }

        $stmt = $conn->prepare("
            SELECT u.id, u.nombre, u.correo, u.contrasena, u.municipalidad_id, u.rol_id, r.nombre_rol AS rol
            FROM usuarios u
            INNER JOIN roles r ON r.id = u.rol_id
            WHERE u.correo = ? AND u.estado = 1
            LIMIT 1
        ");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();

        if (!$usuario || !in_array($usuario['rol'], ROLES_ASIGNABLES, true) || !password_verify($contrasena, $usuario['contrasena'])) {
            api_error('Credenciales inválidas.', 401);
        }

        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $expiresAt = (new DateTimeImmutable('now'))->modify('+' . API_TOKEN_HOURS . ' hours')->format('Y-m-d H:i:s');
        $device = trim((string) ($input['dispositivo'] ?? $input['device'] ?? '')) ?: null;

        $stmtToken = $conn->prepare("
            INSERT INTO api_tokens (usuario_id, token_hash, nombre_dispositivo, fecha_expiracion, rol_emision)
            VALUES (?, ?, ?, ?, ?)
        ");
        $userId = (int) $usuario['id'];
        $stmtToken->bind_param("isssi", $userId, $hash, $device, $expiresAt, $usuario['rol_id']);
        $stmtToken->execute();

        unset($usuario['contrasena'], $usuario['rol_id']);
        api_json([
            'ok' => true,
            'token_type' => 'Bearer',
            'access_token' => $token,
            'expires_at' => $expiresAt,
            'user' => $usuario,
        ]);
    }

    $user = api_current_user($conn);

    if ($route === '/visitas' && $method === 'GET') {
        api_require_roles($user, ['Técnico']);
        api_json(['ok' => true, 'data' => asistencia_mis_visitas($conn, $user)]);
    }

    if ($route === '/asistencias' && in_array($method, ['GET', 'POST'], true)) {
        api_require_roles($user, ['Usuario externo']);
        if ($method === 'GET') {
            api_json(['ok' => true, 'data' => asistencia_mis_solicitudes($conn, $user)->fetch_all(MYSQLI_ASSOC)]);
        }
        $input = api_input();
        $sistema = filter_var($input['sistema_agua_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $motivo = $input['motivo'] ?? '';
        $descripcion = $input['descripcion'] ?? '';
        if (!$sistema || !is_string($motivo) || trim($motivo) === '' || !is_string($descripcion)) {
            throw new ApiException('Selecciona un sistema e ingresa el motivo.', 422);
        }
        $id = asistencia_crear($conn, $user, $sistema, $motivo, $descripcion);
        if ($id === null) { throw new ApiException('Sistema de agua no disponible.', 404); }
        api_json(['ok' => true, 'data' => ['id' => $id, 'estado' => 'Pendiente']], 201);
    }

    if ($route === '/evidencias' && $method === 'GET') {
        $path = datass_find_evidence($conn, $user, (int) ($_GET['ficha'] ?? 0), (string) ($_GET['archivo'] ?? ''));
        if (!$path) { throw new ApiException('Evidencia no disponible.', 404); }
        datass_send_evidence($path);
    }

    if ($route === '/catalogos/bootstrap' && $method === 'GET') {
        api_json(['ok' => true, 'data' => [
            'centros' => api_list_centros($conn, $user),
            'sistemas' => api_list_sistemas($conn, $user),
            'jass' => api_list_jass($conn, $user),
            'reglas' => ['min_mgL' => CLORO_MIN_MGL, 'max_mgL' => CLORO_MAX_MGL],
        ]]);
    }

    if (preg_match('#^/alertas/(\d+)$#', $route, $matches) && $method === 'PATCH') {
        api_require_roles($user, ['Supervisor']);
        if ((api_input()['estado'] ?? null) !== 'Atendida') {
            throw new ApiException('Solo se puede atender una alerta pendiente.', 422);
        }
        $id = (int) $matches[1];
        $status = datass_close_alert($conn, $user, $id);
        if ($status !== 200) { throw new ApiException('No se pudo atender la alerta.', $status); }
        api_json(['ok' => true, 'data' => ['id' => $id, 'estado' => 'Atendida']]);
    }

    if ($route === '/me' && $method === 'GET') {
        unset($user['token_id']);
        api_json(['ok' => true, 'user' => $user]);
    }

    if ($route === '/auth/logout' && $method === 'POST') {
        $tokenId = (int) $user['token_id'];
        $stmt = $conn->prepare("UPDATE api_tokens SET revocado = 1 WHERE id = ?");
        $stmt->bind_param("i", $tokenId);
        $stmt->execute();
        api_json(['ok' => true]);
    }

    if ($route === '/centros' && $method === 'GET') {
        api_json(['ok' => true, 'data' => api_list_centros($conn, $user)]);
    }

    if ($route === '/sistemas' && $method === 'GET') {
        $centroId = (int) ($_GET['centro_poblado_id'] ?? 0);
        api_json(['ok' => true, 'data' => api_list_sistemas($conn, $user, $centroId)]);
    }

    if ($route === '/jass' && $method === 'GET') {
        $centroId = (int) ($_GET['centro_poblado_id'] ?? 0);
        api_json(['ok' => true, 'data' => api_list_jass($conn, $user, $centroId)]);
    }

    if ($route === '/alertas' && $method === 'GET') {
        api_require_roles($user, ['Supervisor']);
        api_json(['ok' => true, 'data' => api_list_alertas($conn, $user)]);
    }

    if ($route === '/puntos-criticos' && $method === 'GET') {
        api_require_roles($user, ['Supervisor']);
        api_json(['ok' => true, 'data' => api_puntos_criticos($conn, $user)]);
    }

    if ($route === '/mapa/puntos' && $method === 'GET') {
        api_require_roles($user, ['Administrador', 'Supervisor']);
        api_json(['ok' => true, 'data' => api_mapa_puntos($conn, $user)]);
    }

    if ($route === '/reportes/cloro' && $method === 'GET') {
        api_require_roles($user, ['Administrador', 'Supervisor']);
        api_json(['ok' => true, 'data' => api_cloro_report($conn, $user)]);
    }

    if ($route === '/fichas' && $method === 'GET') {
        $params = [];
        $whereSql = 'WHERE ' . datass_ficha_scope_sql($user, $params);
        $types = str_repeat('i', count($params));
        $stmt = $conn->prepare("
            SELECT f.id, f.client_uuid, f.sync_estado, f.sincronizado_en, f.fecha_registro, f.cloro_residual_mgL, f.usuario_nombre,
                   COALESCE(c.nombre, f.localidad_anexo) AS centro_poblado,
                   f.distrito, f.provincia, f.departamento
            FROM ficha_tecnica f
            LEFT JOIN centros_poblados c ON c.id = f.centro_poblado_id
            $whereSql
            ORDER BY f.fecha_registro DESC, f.id DESC
            LIMIT 200
        ");
        api_bind($stmt, $types, $params);
        $stmt->execute();
        api_json(['ok' => true, 'data' => $stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
    }

    if ($route === '/fichas' && $method === 'POST') {
        $result = api_create_ficha($conn, $user, api_input());
        api_json(['ok' => true, 'data' => $result], $result['duplicated'] ? 200 : 201);
    }

    if (in_array($route, ['/sync/fichas', '/sync/push'], true) && $method === 'POST') {
        $results = api_sync_fichas($conn, $user, api_input());
        api_json(['ok' => true, 'data' => ['results' => $results]]);
    }

    api_error('Ruta no encontrada.', 404, [
        'route' => $route,
        'method' => $method,
    ]);
} catch (ApiException $e) {
    api_error($e->getMessage(), $e->status);
} catch (mysqli_sql_exception $e) {
    api_error('Error de base de datos.', 500);
} catch (Throwable $e) {
    api_error('Error interno del servidor.', 500);
}
?>
