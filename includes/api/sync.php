<?php

function api_create_ficha(mysqli $conn, array $user, array $input): array {
    api_require_roles($user, ['Técnico', 'Usuario externo']);

    $centroId = (int) ($input['centro_poblado_id'] ?? 0);
    $sistemaId = (int) ($input['sistema_agua_id'] ?? 0);
    $fechaRegistro = trim((string) ($input['fecha_registro'] ?? date('Y-m-d')));
    $municipalidad = trim((string) ($input['municipalidad'] ?? ''));
    $mediciones = $input['mediciones'] ?? [];
    $clientUuid = trim((string) ($input['client_uuid'] ?? ''));
    $payloadHash = api_payload_hash($input);
    $dispositivo = api_null_string($input['dispositivo'] ?? $input['device'] ?? null);

    if ($clientUuid === '' || strlen($clientUuid) > 80) {
        throw new ApiException('client_uuid es obligatorio y admite hasta 80 caracteres.', 422);
    }
    if (!is_array($mediciones) || !array_is_list($mediciones) || count($mediciones) !== 4) {
        throw new ApiException('La ficha requiere las cuatro mediciones.', 422);
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaRegistro);
    if (!$date || $date->format('Y-m-d') !== $fechaRegistro) {
        throw new ApiException('Fecha de registro invalida.', 422);
    }
    foreach ($mediciones as $medicion) {
        if (!is_array($medicion) || !isset($medicion['cloro_residual_mgL']) ||
            !is_scalar($medicion['cloro_residual_mgL']) ||
            !is_numeric($medicion['cloro_residual_mgL']) ||
            !is_finite((float) $medicion['cloro_residual_mgL']) ||
            (float) $medicion['cloro_residual_mgL'] < 0 || (float) $medicion['cloro_residual_mgL'] > 999.99) {
            throw new ApiException('Cada medicion requiere cloro numerico entre 0 y 999.99.', 422);
        }
    }

    if ($centroId <= 0 || $fechaRegistro === '') {
        throw new ApiException('centro_poblado_id y fecha_registro son obligatorios.', 422);
    }

    if (!api_user_can_access_centro($conn, $user, $centroId)) {
        throw new ApiException('No tienes acceso al centro poblado indicado.', 403);
    }

    if ($clientUuid !== '') {
        $stmtExisting = $conn->prepare("SELECT id, centro_poblado_id, payload_hash, creado_por FROM ficha_tecnica WHERE client_uuid = ? LIMIT 1");
        $stmtExisting->bind_param("s", $clientUuid);
        $stmtExisting->execute();
        $existing = $stmtExisting->get_result()->fetch_assoc();
        if ($existing) {
            if ((int) $existing['creado_por'] !== (int) $user['id'] ||
                !api_user_can_access_centro($conn, $user, (int) $existing['centro_poblado_id'])) {
                throw new ApiException('Ficha no disponible.', 404);
            }
            if ($existing['payload_hash'] !== $payloadHash) {
                throw new ApiException('El UUID ya existe con otro contenido.', 409);
            }
            api_log_sync($conn, $clientUuid, (int) $user['id'], 'ficha', (int) $existing['id'], $payloadHash, 'Duplicado', 'Ficha ya recibida anteriormente.');
            return ['id' => (int) $existing['id'], 'client_uuid' => $clientUuid, 'duplicated' => true, 'sync_estado' => 'Duplicado'];
        }
    } else {
        $clientUuid = null;
    }

    $stmtCentro = $conn->prepare("
        SELECT c.id, c.nombre, c.distrito, c.provincia, c.departamento, m.nombre AS municipalidad
        FROM centros_poblados c
        LEFT JOIN municipalidades m ON m.id = c.municipalidad_id
        WHERE c.id = ?
    ");
    $stmtCentro->bind_param("i", $centroId);
    $stmtCentro->execute();
    $centro = $stmtCentro->get_result()->fetch_assoc();
    if (!$centro) {
        throw new ApiException('Centro poblado no encontrado.', 404);
    }

    $municipalidad = $municipalidad ?: ($centro['municipalidad'] ?? '');
    $puntosBase = ['Reservorio', 'Primera Vivienda', 'Vivienda Intermedia', 'Ultima Vivienda'];
    $primeraMedicion = is_array($mediciones) && isset($mediciones[0]) && is_array($mediciones[0]) ? $mediciones[0] : [];
    $primerPunto = trim((string) ($primeraMedicion['punto'] ?? $puntosBase[0]));
    $primerCloro = api_decimal_or_null($primeraMedicion['cloro_residual_mgL'] ?? null);
    $primeraFecha = trim((string) ($primeraMedicion['fecha_muestreo'] ?? $fechaRegistro)) ?: null;
    $primeraHora = trim((string) ($primeraMedicion['hora_muestreo'] ?? '')) ?: null;
    $usuarioNombre = $user['nombre'] ?? null;
    $usuarioFirma = 0;
    $null = null;

    $conn->begin_transaction();

    try {
        $sistema = $conn->prepare('SELECT nombre, tipo_sistema FROM sistemas_agua WHERE id = ? AND centro_poblado_id = ? FOR UPDATE');
        $sistema->execute([$sistemaId, $centroId]);
        $sistemaDatos = $sistema->get_result()->fetch_assoc();
        if (!$sistemaDatos) {
            throw new ApiException('Selecciona un sistema de agua del centro poblado.', 422);
        }
        $placeholders = implode(', ', array_merge(['?', "'Procesada'"], array_fill(0, 37, '?')));
        $stmt = $conn->prepare("
            INSERT INTO ficha_tecnica (
                client_uuid, sync_estado, payload_hash, dispositivo_origen, creado_por, sistema_agua_id,
                centro_poblado_id, localidad_anexo, distrito, provincia, departamento, establecimiento_salud,
                fecha_registro, municipalidad, jass, tipo_sistema_agua, tipo_bombeo,
                nombre_fuente_captacion, reservorio_1_fecha, reservorio_1_hora, reservorio_1_valor,
                reservorio_2_fecha, reservorio_2_hora, reservorio_2_valor,
                ubicacion_punto, punto_toma, fecha_muestreo, hora_muestreo, cloro_residual_mgL,
                usuario_nombre, usuario_dni, usuario_firma, observacion_1, observacion_2,
                representante_oc, responsable_area_tecnica, representante_drvcs_grvcs,
                pdf_archivo, pdf_nombre_original
            ) VALUES ($placeholders)
        ");

        $params = [
            $clientUuid,
            $payloadHash,
            $dispositivo,
            (int) $user['id'],
            $sistemaId,
            $centroId,
            $centro['nombre'],
            $centro['distrito'],
            $centro['provincia'],
            $centro['departamento'],
            $input['establecimiento_salud'] ?? null,
            $fechaRegistro,
            $municipalidad,
            $input['jass'] ?? null,
            $sistemaDatos['tipo_sistema'],
            $input['tipo_bombeo'] ?? null,
            $sistemaDatos['nombre'],
            $primeraFecha,
            $primeraHora,
            $primerCloro,
            $null,
            $null,
            $null,
            $primerPunto,
            $primerPunto,
            $primeraFecha,
            $primeraHora,
            $primerCloro,
            $usuarioNombre,
            $input['usuario_dni'] ?? null,
            $usuarioFirma,
            $input['observacion_1'] ?? null,
            $input['observacion_2'] ?? null,
            $input['representante_oc'] ?? null,
            $input['responsable_area_tecnica'] ?? null,
            $input['representante_drvcs_grvcs'] ?? null,
            $null,
            $null,
        ];
        api_bind($stmt, str_repeat('s', count($params)), $params);
        $stmt->execute();
        $fichaId = $conn->insert_id;

        $stmtMedicion = $conn->prepare("
            INSERT INTO ficha_red_distribucion (
                client_uuid, ficha_id, numero, ubicacion_punto, punto_toma, fecha_muestreo,
                hora_muestreo, cloro_residual_mgL, latitud, longitud, precision_gps, gps_estado,
                usuario_nombre, usuario_dni, usuario_firma
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        for ($i = 0; $i < min(4, count($mediciones)); $i++) {
            if (!is_array($mediciones[$i])) {
                continue;
            }
            $numero = $i + 1;
            $punto = trim((string) ($mediciones[$i]['punto'] ?? $puntosBase[$i])) ?: $puntosBase[$i];
            $fecha = trim((string) ($mediciones[$i]['fecha_muestreo'] ?? '')) ?: null;
            $hora = trim((string) ($mediciones[$i]['hora_muestreo'] ?? '')) ?: null;
            $cloro = api_decimal_or_null($mediciones[$i]['cloro_residual_mgL'] ?? null);
            $latitud = api_decimal_or_null($mediciones[$i]['latitud'] ?? null);
            $longitud = api_decimal_or_null($mediciones[$i]['longitud'] ?? null);
            $precision = api_decimal_or_null($mediciones[$i]['precision_gps'] ?? $mediciones[$i]['precision'] ?? null);
            if ($precision !== null && ((float) $precision < 0 || (float) $precision > 999999.99)) {
                throw new InvalidArgumentException('Precision GPS fuera de rango.');
            }
            $gpsEstado = api_null_string($mediciones[$i]['gps_estado'] ?? null);
            if (!api_valid_gps($latitud, $longitud)) {
                throw new InvalidArgumentException('Coordenadas GPS fuera de rango.');
            }
            if ($gpsEstado === null) {
                $gpsEstado = ($latitud !== null && $longitud !== null) ? 'Disponible' : 'No capturado';
            }
            if (!in_array($gpsEstado, ['Disponible', 'No disponible', 'No capturado'], true)) {
                throw new InvalidArgumentException('Estado GPS inválido.');
            }
            $persona = trim((string) ($mediciones[$i]['usuario_nombre'] ?? '')) ?: null;
            $dni = trim((string) ($mediciones[$i]['usuario_dni'] ?? '')) ?: null;
            $medicionUuid = api_null_string($mediciones[$i]['client_uuid'] ?? null);
            $firma = 0;

            $stmtMedicion->bind_param(
                "siisssssssssssi",
                $medicionUuid,
                $fichaId,
                $numero,
                $punto,
                $punto,
                $fecha,
                $hora,
                $cloro,
                $latitud,
                $longitud,
                $precision,
                $gpsEstado,
                $persona,
                $dni,
                $firma
            );
            $stmtMedicion->execute();
        }

        $archivos = [];
        api_store_evidencias($conn, $fichaId, $input['evidencias'] ?? [], $archivos);

        sync_chlorine_alerts($conn);
        api_log_sync($conn, $clientUuid ?: 'ficha-' . $fichaId, (int) $user['id'], 'ficha', (int) $fichaId, $payloadHash, 'Recibido', 'Ficha sincronizada correctamente.');
        $conn->commit();

        return ['id' => (int) $fichaId, 'client_uuid' => $clientUuid, 'duplicated' => false, 'sync_estado' => 'Procesada'];
    } catch (InvalidArgumentException | ApiException $e) {
        $conn->rollback();
        foreach ($archivos ?? [] as $archivo) { if (is_file($archivo)) { unlink($archivo); } }
        api_log_sync($conn, $clientUuid ?: 'sin-client-uuid-' . bin2hex(random_bytes(4)), (int) $user['id'], 'ficha', null, $payloadHash, 'Error', $e->getMessage());
        throw $e instanceof ApiException ? $e : new ApiException($e->getMessage(), 422);
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('SGMCR ficha: ' . $e->getMessage());
        foreach ($archivos ?? [] as $archivo) { if (is_file($archivo)) { unlink($archivo); } }
        if ($e instanceof mysqli_sql_exception && $e->getCode() === 1062) {
            return api_create_ficha($conn, $user, $input);
        }
        api_log_sync($conn, $clientUuid ?: 'sin-client-uuid-' . bin2hex(random_bytes(4)), (int) $user['id'], 'ficha', null, $payloadHash, 'Error', 'No se pudo registrar la ficha.');
        throw new ApiException('No se pudo registrar la ficha.', 500);
    }
}

function api_log_sync(mysqli $conn, string $clientUuid, int $usuarioId, string $recurso, ?int $recursoId, string $payloadHash, string $estado, ?string $mensaje): void {
    $stmt = $conn->prepare("
        INSERT INTO api_sync_log (client_uuid, usuario_id, recurso, recurso_id, payload_hash, estado, mensaje)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            recurso_id = VALUES(recurso_id),
            payload_hash = VALUES(payload_hash),
            estado = VALUES(estado),
            mensaje = VALUES(mensaje),
            fecha_recepcion = CURRENT_TIMESTAMP
    ");
    $stmt->bind_param("sisisss", $clientUuid, $usuarioId, $recurso, $recursoId, $payloadHash, $estado, $mensaje);
    $stmt->execute();
}

function api_store_evidencias(mysqli $conn, int $fichaId, $evidencias, array &$archivos): void {
    if (!is_array($evidencias)) {
        throw new InvalidArgumentException('evidencias debe ser una lista.');
    }
    if (!$evidencias) {
        return;
    }

    $uploadDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'fichas' . DIRECTORY_SEPARATOR . 'adjuntos';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $allowed = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    $stmt = $conn->prepare("
        INSERT INTO ficha_adjuntos
            (client_uuid, ficha_id, archivo, nombre_original, tipo_mime, tamano, contenido_hash, categoria, origen)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'API')
    ");

    foreach ($evidencias as $evidencia) {
        if (!is_array($evidencia)) {
            continue;
        }

        $mime = api_null_string($evidencia['tipo_mime'] ?? null) ?: 'application/octet-stream';
        if (!isset($allowed[$mime])) {
            throw new InvalidArgumentException('Formato de evidencia no permitido.');
        }

        $base64 = (string) ($evidencia['contenido_base64'] ?? '');
        $base64 = preg_replace('/^data:[^;]+;base64,/', '', $base64);
        $bytes = base64_decode($base64, true);
        if ($bytes === false) {
            throw new InvalidArgumentException('Evidencia con base64 inválido.');
        }

        $size = strlen($bytes);
        if ($size === 0 || $size > API_MAX_EVIDENCE_BYTES) {
            throw new InvalidArgumentException('Cada evidencia debe pesar como maximo 10 MB.');
        }

        $detectedMime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if ($detectedMime !== $mime) {
            throw new InvalidArgumentException('El contenido de la evidencia no coincide con su tipo MIME.');
        }

        $hash = hash('sha256', $bytes);
        $clientUuid = api_null_string($evidencia['client_uuid'] ?? null);
        $existing = $conn->prepare('SELECT id FROM ficha_adjuntos WHERE ficha_id = ? AND contenido_hash = ? LIMIT 1');
        $existing->bind_param('is', $fichaId, $hash);
        $existing->execute();
        if ($existing->get_result()->num_rows > 0) { continue; }
        $original = basename((string) ($evidencia['nombre_original'] ?? ('evidencia.' . $allowed[$mime])));
        $categoria = api_null_string($evidencia['categoria'] ?? null) ?: 'Evidencia fotografica';
        $filename = 'api_' . $fichaId . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
        $destino = $uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (file_put_contents($destino, $bytes) === false) {
            throw new RuntimeException('No se pudo guardar una evidencia.');
        }
        $archivos[] = $destino;

        $stmt->bind_param("sisssiss", $clientUuid, $fichaId, $filename, $original, $mime, $size, $hash, $categoria);
        $stmt->execute();
    }
}

function api_sync_fichas(mysqli $conn, array $user, array $input): array {
    api_require_roles($user, ['Técnico', 'Usuario externo']);
    $items = $input['items'] ?? [];
    if (!is_array($items) || !array_is_list($items) || count($items) > 50) {
        api_error('items debe ser una lista de fichas.', 422);
    }

    $results = [];
    foreach ($items as $index => $item) {
        if (!is_array($item)) {
            $results[] = [
                'index' => $index,
                'ok' => false,
                'error' => 'Item inválido.',
            ];
            continue;
        }

        try {
            $result = api_create_ficha_nonfatal($conn, $user, $item);
            $results[] = [
                'index' => $index,
                'ok' => true,
                'data' => $result,
            ];
        } catch (Throwable $e) {
            $results[] = [
                'index' => $index,
                'client_uuid' => $item['client_uuid'] ?? null,
                'ok' => false,
                'error' => $e->getMessage(),
                'status' => $e instanceof ApiException ? $e->status : 500,
            ];
        }
    }

    return $results;
}

function api_create_ficha_nonfatal(mysqli $conn, array $user, array $input): array {
    return api_create_ficha($conn, $user, $input);
}
?>
