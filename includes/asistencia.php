<?php
function asistencia_crear(mysqli $conn, array $user, int $sistema, string $motivo, string $descripcion): ?int {
    if ($user['rol'] !== 'Usuario externo' || $sistema <= 0 || trim($motivo) === '') { return null; }
    $params = [(int) $user['id'], trim($motivo), trim($descripcion), date('Y-m-d'), $sistema];
    $scope = datass_scope_sql($user, 's.centro_poblado_id', $params);
    $stmt = $conn->prepare("INSERT INTO solicitudes_asistencia
        (centro_poblado_id, usuario_id, sistema_agua_id, motivo, descripcion, fecha_solicitud, estado)
        SELECT s.centro_poblado_id, ?, s.id, ?, ?, ?, 'Pendiente'
        FROM sistemas_agua s WHERE s.id = ? AND $scope");
    $stmt->execute($params);
    return $stmt->affected_rows === 1 ? (int) $conn->insert_id : null;
}

function asistencia_sistemas_disponibles(mysqli $conn, array $user): mysqli_result {
    $params = [];
    $scope = datass_scope_sql($user, 'c.id', $params);
    $stmt = $conn->prepare("SELECT a.id, a.nombre, c.nombre AS centro
        FROM sistemas_agua a JOIN centros_poblados c ON c.id = a.centro_poblado_id
        WHERE $scope ORDER BY c.nombre, a.nombre, a.id");
    $stmt->execute($params);
    return $stmt->get_result();
}

function asistencia_mis_solicitudes(mysqli $conn, array $user): mysqli_result {
    $params = [$user['id']];
    $scope = datass_scope_sql($user, 's.centro_poblado_id', $params);
    $stmt = $conn->prepare("SELECT s.id, s.fecha_solicitud, s.motivo, s.estado, s.fecha_atencion,
        s.motivo_rechazo, c.nombre AS centro_poblado, a.nombre AS sistema,
        p.fecha_programada, p.hora_programada, p.estado AS estado_cita
        FROM solicitudes_asistencia s
        JOIN centros_poblados c ON c.id = s.centro_poblado_id
        LEFT JOIN sistemas_agua a ON a.id = s.sistema_agua_id AND a.centro_poblado_id = c.id
        LEFT JOIN programacion_asistencia p ON s.estado = 'En Proceso' AND p.id = (
            SELECT cita.id FROM programacion_asistencia cita
            WHERE cita.solicitud_id = s.id AND cita.estado IN ('Programada','Confirmada','Reprogramada')
            ORDER BY cita.id DESC LIMIT 1
        )
        WHERE s.usuario_id = ? AND $scope ORDER BY s.id DESC");
    $stmt->execute($params);
    return $stmt->get_result();
}

function asistencia_mis_visitas(mysqli $conn, array $user): array {
    if ($user['rol'] !== 'Técnico') { return []; }
    $params = [(int) $user['id']];
    $scope = datass_scope_sql($user, 's.centro_poblado_id', $params);
    $stmt = $conn->prepare("SELECT p.id, p.estado, p.fecha_programada, p.hora_programada,
        s.centro_poblado_id, s.sistema_agua_id, c.nombre AS centro, a.nombre AS sistema
        FROM programacion_asistencia p
        JOIN solicitudes_asistencia s ON s.id = p.solicitud_id
        JOIN centros_poblados c ON c.id = s.centro_poblado_id
        LEFT JOIN sistemas_agua a ON a.id = s.sistema_agua_id AND a.centro_poblado_id = c.id
        WHERE p.tecnico_asignado = ? AND $scope
        AND s.estado = 'En Proceso' AND p.estado IN ('Programada','Confirmada','Reprogramada')
        ORDER BY p.fecha_programada, p.hora_programada, p.id");
    $stmt->execute($params);
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function atender_visita(mysqli $conn, array $user, int $cita, int $ficha): bool {
    if ($user['rol'] !== 'Técnico' || $cita <= 0 || $ficha <= 0) { return false; }
    $params = [$ficha, $cita, $user['id'], $user['id']];
    $scope = datass_scope_sql($user, 's.centro_poblado_id', $params);
    $stmt = $conn->prepare("
        UPDATE programacion_asistencia p
        JOIN solicitudes_asistencia s ON s.id = p.solicitud_id
        JOIN sistemas_agua a ON a.id = s.sistema_agua_id AND a.centro_poblado_id = s.centro_poblado_id
        JOIN ficha_tecnica f ON f.id = ? AND f.sistema_agua_id = a.id AND f.centro_poblado_id = s.centro_poblado_id
        SET p.ficha_id = f.id, p.estado = 'Finalizada', s.estado = 'Atendida', s.fecha_atencion = CURDATE()
        WHERE p.id = ? AND p.tecnico_asignado = ? AND f.creado_por = ? AND f.sync_estado = 'Procesada'
          AND s.estado = 'En Proceso' AND p.estado IN ('Programada','Confirmada','Reprogramada') AND $scope
    ");
    try {
        $stmt->execute($params);
        return $stmt->affected_rows > 0;
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() === 1062) { return false; }
        throw $error;
    }
}

function gestionar_cita(mysqli $conn, array $datos, bool $admin): string {
    $accion = $datos['accion'] ?? '';
    $solicitud = (int) ($datos['solicitud_id'] ?? 0);
    $cita = (int) ($datos['programacion_id'] ?? 0);
    if (!$admin || !in_array($accion, ['programar', 'confirmar', 'reprogramar', 'rechazar'], true)) {
        throw new InvalidArgumentException('Accion no autorizada.');
    }
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('SELECT estado, centro_poblado_id FROM solicitudes_asistencia WHERE id = ? FOR UPDATE');
        $stmt->bind_param('i', $solicitud);
        $stmt->execute();
        $actual = $stmt->get_result()->fetch_assoc();
        if (!$actual || in_array($actual['estado'], ['Atendida', 'Rechazada'], true)) {
            throw new InvalidArgumentException('La solicitud no existe o ya fue cerrada.');
        }
        if ($accion === 'rechazar') {
            $motivo = trim($datos['motivo_rechazo'] ?? '');
            if (!$admin || $actual['estado'] !== 'Pendiente' || $motivo === '') {
                throw new InvalidArgumentException('Solo el administrador puede rechazar solicitudes pendientes indicando el motivo.');
            }
            $stmt = $conn->prepare("UPDATE solicitudes_asistencia SET estado = 'Rechazada', motivo_rechazo = ? WHERE id = ?");
            $stmt->bind_param('si', $motivo, $solicitud);
        } elseif ($accion === 'programar' || $accion === 'reprogramar') {
            $tecnico = (int) ($datos['tecnico_id'] ?? 0);
            $stmt = $conn->prepare("SELECT u.id FROM usuarios u JOIN roles r ON r.id = u.rol_id JOIN usuario_centros_poblados uc ON uc.usuario_id = u.id WHERE u.id = ? AND u.estado = 1 AND r.nombre_rol = 'Técnico' AND uc.centro_poblado_id = ? FOR UPDATE");
            $stmt->execute([$tecnico, $actual['centro_poblado_id']]);
            if (!$stmt->get_result()->fetch_assoc()) {
                throw new InvalidArgumentException('Selecciona un tecnico activo asignado al centro de la solicitud.');
            }
            $fecha = $datos['fecha_programada'] ?? '';
            $hora = $datos['hora_programada'] ?? '';
            $momento = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "$fecha $hora", new DateTimeZone('America/Lima'));
            if (!$momento || $momento->format('Y-m-d H:i') !== "$fecha $hora" || $momento < new DateTimeImmutable('now', new DateTimeZone('America/Lima'))) {
                throw new InvalidArgumentException('Ingresa una fecha y hora futuras validas.');
            }
            $zona = trim($datos['zona_localizacion'] ?? '');
            $observaciones = trim($datos['observaciones'] ?? '');
            if ($accion === 'programar') {
                if ($actual['estado'] !== 'Pendiente') {
                    throw new InvalidArgumentException('La solicitud ya fue programada.');
                }
                $stmt = $conn->prepare("SELECT id FROM programacion_asistencia WHERE solicitud_id = ? AND estado <> 'Finalizada'");
                $stmt->bind_param('i', $solicitud);
                $stmt->execute();
                if ($stmt->get_result()->num_rows > 0) { throw new InvalidArgumentException('Ya existe una cita activa.'); }
                $stmt = $conn->prepare("INSERT INTO programacion_asistencia (solicitud_id, fecha_programada, hora_programada, tecnico_asignado, zona_localizacion, observaciones, estado) VALUES (?, ?, ?, ?, ?, ?, 'Programada')");
                $stmt->bind_param('ississ', $solicitud, $fecha, $hora, $tecnico, $zona, $observaciones);
            } else {
                validar_cita_activa($conn, $cita, $solicitud);
                $stmt = $conn->prepare("UPDATE programacion_asistencia SET fecha_programada = ?, hora_programada = ?, zona_localizacion = ?, observaciones = ?, tecnico_asignado = ?, estado = 'Reprogramada', fecha_confirmacion = NULL WHERE id = ?");
                $stmt->bind_param('ssssii', $fecha, $hora, $zona, $observaciones, $tecnico, $cita);
            }
            $stmt->execute();
            $stmt = $conn->prepare("UPDATE solicitudes_asistencia SET estado = 'En Proceso', tecnico_asignado = ?, observaciones = ?, fecha_atencion = NULL WHERE id = ?");
            $stmt->bind_param('isi', $tecnico, $observaciones, $solicitud);
        } else {
            validar_cita_activa($conn, $cita, $solicitud);
            $stmt = $conn->prepare("UPDATE programacion_asistencia SET estado = 'Confirmada', fecha_confirmacion = NOW() WHERE id = ? AND estado IN ('Programada','Reprogramada')");
            $stmt->bind_param('i', $cita);
        }
        $stmt->execute();
        if ($accion === 'confirmar' && $stmt->affected_rows !== 1) {
            throw new InvalidArgumentException('La cita ya fue confirmada.');
        }
        $conn->commit();
        return 'Solicitud actualizada correctamente.';
    } catch (Throwable $error) {
        $conn->rollback();
        throw $error;
    }
}

function validar_cita_activa(mysqli $conn, int $cita, int $solicitud): void {
    $stmt = $conn->prepare("SELECT id FROM programacion_asistencia WHERE id = ? AND solicitud_id = ? AND estado <> 'Finalizada' FOR UPDATE");
    $stmt->bind_param('ii', $cita, $solicitud);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        throw new InvalidArgumentException('La cita no existe o ya fue finalizada.');
    }
}
