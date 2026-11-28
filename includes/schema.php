<?php

function column_exists(mysqli $conn, string $table, string $column): bool {
    $stmt = $conn->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->bind_param("ss", $table, $column);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function index_exists(mysqli $conn, string $table, string $index): bool {
    $stmt = $conn->prepare('SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
    $stmt->bind_param("ss", $table, $index);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function ensure_phase1_schema(mysqli $conn): void {
    if (PHP_SAPI !== 'cli') {
        throw new RuntimeException('Ejecuta las migraciones desde la terminal.');
    }
    foreach (['ficha_tecnica', 'solicitudes_asistencia'] as $table) {
        if (!column_exists($conn, $table, 'sistema_agua_id')) {
            $conn->query("ALTER TABLE $table ADD sistema_agua_id INT NULL, ADD FOREIGN KEY (sistema_agua_id) REFERENCES sistemas_agua(id)");
        }
    }
    if (!column_exists($conn, 'programacion_asistencia', 'ficha_id')) {
        $conn->query('ALTER TABLE programacion_asistencia ADD ficha_id INT NULL, ADD UNIQUE KEY uq_visita_ficha (ficha_id), ADD FOREIGN KEY (ficha_id) REFERENCES ficha_tecnica(id)');
    }
    $conn->query("
        CREATE TABLE IF NOT EXISTS alertas (
            id INT NOT NULL AUTO_INCREMENT,
            solicitud_id INT DEFAULT NULL,
            medicion_id INT DEFAULT NULL,
            fecha_alerta TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            descripcion TEXT COLLATE utf8mb4_unicode_ci,
            estado ENUM('Pendiente','Atendida') COLLATE utf8mb4_unicode_ci DEFAULT 'Pendiente',
            PRIMARY KEY (id),
            KEY medicion_id (medicion_id),
            KEY fk_alertas_solicitudes (solicitud_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $alertColumns = [
        'ficha_id' => 'ALTER TABLE alertas ADD COLUMN ficha_id INT NULL AFTER id',
        'tipo' => "ALTER TABLE alertas ADD COLUMN tipo VARCHAR(40) NULL DEFAULT 'Cloro residual' AFTER medicion_id",
        'nivel_cloro' => 'ALTER TABLE alertas ADD COLUMN nivel_cloro DECIMAL(5,2) NULL AFTER tipo',
        'severidad' => "ALTER TABLE alertas ADD COLUMN severidad ENUM('Bajo','Alto') NULL AFTER nivel_cloro",
        'origen' => "ALTER TABLE alertas ADD COLUMN origen VARCHAR(30) NULL DEFAULT 'Sistema' AFTER severidad",
    ];

    foreach ($alertColumns as $column => $sql) {
        if (!column_exists($conn, 'alertas', $column)) {
            $conn->query($sql);
        }
    }

    if (!index_exists($conn, 'alertas', 'uq_alertas_medicion_tipo')) {
        // Las alertas antiguas por ficha se conservan como historicas.
        $conn->query("UPDATE alertas SET medicion_id = NULL WHERE origen = 'Sistema'");
        $conn->query("ALTER TABLE alertas ADD UNIQUE KEY uq_alertas_medicion_tipo (medicion_id, tipo)");
    }
    if (index_exists($conn, 'alertas', 'uq_alertas_ficha_tipo')) {
        $conn->query("ALTER TABLE alertas DROP INDEX uq_alertas_ficha_tipo");
    }

    if (!index_exists($conn, 'alertas', 'idx_alertas_estado_fecha')) {
        $conn->query("ALTER TABLE alertas ADD KEY idx_alertas_estado_fecha (estado, fecha_alerta)");
    }

    $conn->query("
        INSERT INTO roles (nombre_rol, descripcion)
        SELECT 'Técnico', 'Usuario que registra fichas de cloracion y atiende visitas'
        WHERE NOT EXISTS (SELECT 1 FROM roles WHERE nombre_rol = 'Técnico')
    ");
    $conn->query("
        INSERT INTO roles (nombre_rol, descripcion)
        SELECT 'Supervisor', 'Usuario que consulta alertas, reportes e indicadores'
        WHERE NOT EXISTS (SELECT 1 FROM roles WHERE nombre_rol = 'Supervisor')
    ");
    $conn->query("
        INSERT INTO roles (nombre_rol, descripcion)
        SELECT 'Usuario externo', 'Usuario autorizado para registrar fichas o solicitudes en su ambito'
        WHERE NOT EXISTS (SELECT 1 FROM roles WHERE nombre_rol = 'Usuario externo')
    ");

    if (column_exists($conn, 'solicitudes_asistencia', 'estado')) {
        $conn->query("
            ALTER TABLE solicitudes_asistencia
            MODIFY estado ENUM('Pendiente','En Proceso','Atendida','Rechazada')
            COLLATE utf8mb4_unicode_ci DEFAULT 'Pendiente'
        ");
    }

    if (!column_exists($conn, 'solicitudes_asistencia', 'motivo_rechazo')) {
        $conn->query("ALTER TABLE solicitudes_asistencia ADD COLUMN motivo_rechazo TEXT NULL AFTER observaciones");
    }
}

function ensure_phase2_schema(mysqli $conn): void {
    ensure_phase1_schema($conn);

    $conn->query("
        CREATE TABLE IF NOT EXISTS api_tokens (
            id INT NOT NULL AUTO_INCREMENT,
            usuario_id INT NOT NULL,
            token_hash CHAR(64) NOT NULL,
            nombre_dispositivo VARCHAR(120) DEFAULT NULL,
            fecha_creacion TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            fecha_expiracion DATETIME NOT NULL,
            ultimo_uso TIMESTAMP NULL DEFAULT NULL,
            revocado TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY uq_api_tokens_hash (token_hash),
            KEY idx_api_tokens_usuario (usuario_id),
            KEY idx_api_tokens_expiracion (fecha_expiracion),
            CONSTRAINT fk_api_tokens_usuario
                FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    if (!column_exists($conn, 'ficha_tecnica', 'client_uuid')) {
        $conn->query("ALTER TABLE ficha_tecnica ADD COLUMN client_uuid VARCHAR(80) NULL AFTER id");
    }
    if (!column_exists($conn, 'api_tokens', 'rol_emision')) {
        $conn->query('ALTER TABLE api_tokens ADD COLUMN rol_emision INT NULL');
    }

    if (!index_exists($conn, 'ficha_tecnica', 'uq_ficha_client_uuid')) {
        $conn->query("ALTER TABLE ficha_tecnica ADD UNIQUE KEY uq_ficha_client_uuid (client_uuid)");
    }

    if (!index_exists($conn, 'ficha_tecnica', 'idx_ficha_fecha_centro')) {
        $conn->query("ALTER TABLE ficha_tecnica ADD KEY idx_ficha_fecha_centro (fecha_registro, centro_poblado_id)");
    }
}

function ensure_phase3_schema(mysqli $conn): void {
    ensure_phase2_schema($conn);

    $fichaColumns = [
        'creado_por' => 'ALTER TABLE ficha_tecnica ADD COLUMN creado_por INT NULL',
        'sync_estado' => "ALTER TABLE ficha_tecnica ADD COLUMN sync_estado ENUM('Recibida','Procesada','Error') NOT NULL DEFAULT 'Procesada' AFTER client_uuid",
        'sincronizado_en' => 'ALTER TABLE ficha_tecnica ADD COLUMN sincronizado_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER sync_estado',
        'payload_hash' => 'ALTER TABLE ficha_tecnica ADD COLUMN payload_hash CHAR(64) NULL AFTER sincronizado_en',
        'dispositivo_origen' => 'ALTER TABLE ficha_tecnica ADD COLUMN dispositivo_origen VARCHAR(120) NULL AFTER payload_hash',
    ];

    foreach ($fichaColumns as $column => $sql) {
        if (!column_exists($conn, 'ficha_tecnica', $column)) {
            $conn->query($sql);
        }
    }

    $medicionColumns = [
        'client_uuid' => 'ALTER TABLE ficha_red_distribucion ADD COLUMN client_uuid VARCHAR(80) NULL AFTER id',
        'latitud' => 'ALTER TABLE ficha_red_distribucion ADD COLUMN latitud DECIMAL(10,7) NULL AFTER cloro_residual_mgL',
        'longitud' => 'ALTER TABLE ficha_red_distribucion ADD COLUMN longitud DECIMAL(10,7) NULL AFTER latitud',
        'precision_gps' => 'ALTER TABLE ficha_red_distribucion ADD COLUMN precision_gps DECIMAL(8,2) NULL AFTER longitud',
        'gps_estado' => "ALTER TABLE ficha_red_distribucion ADD COLUMN gps_estado ENUM('Disponible','No disponible','No capturado') NOT NULL DEFAULT 'No capturado' AFTER precision_gps",
    ];

    foreach ($medicionColumns as $column => $sql) {
        if (!column_exists($conn, 'ficha_red_distribucion', $column)) {
            $conn->query($sql);
        }
    }

    if (!index_exists($conn, 'ficha_red_distribucion', 'idx_mediciones_client_uuid')) {
        $conn->query("ALTER TABLE ficha_red_distribucion ADD KEY idx_mediciones_client_uuid (client_uuid)");
    }

    $adjuntoColumns = [
        'client_uuid' => 'ALTER TABLE ficha_adjuntos ADD COLUMN client_uuid VARCHAR(80) NULL AFTER id',
        'contenido_hash' => 'ALTER TABLE ficha_adjuntos ADD COLUMN contenido_hash CHAR(64) NULL AFTER tamano',
        'origen' => "ALTER TABLE ficha_adjuntos ADD COLUMN origen VARCHAR(30) NOT NULL DEFAULT 'Web' AFTER categoria",
    ];

    foreach ($adjuntoColumns as $column => $sql) {
        if (!column_exists($conn, 'ficha_adjuntos', $column)) {
            $conn->query($sql);
        }
    }

    if (!index_exists($conn, 'ficha_adjuntos', 'idx_adjuntos_client_uuid')) {
        $conn->query("ALTER TABLE ficha_adjuntos ADD KEY idx_adjuntos_client_uuid (client_uuid)");
    }

    $conn->query("
        CREATE TABLE IF NOT EXISTS api_sync_log (
            id INT NOT NULL AUTO_INCREMENT,
            client_uuid VARCHAR(80) NOT NULL,
            usuario_id INT NOT NULL,
            recurso VARCHAR(40) NOT NULL,
            recurso_id INT DEFAULT NULL,
            payload_hash CHAR(64) NOT NULL,
            estado ENUM('Recibido','Duplicado','Error') NOT NULL,
            mensaje VARCHAR(255) DEFAULT NULL,
            fecha_recepcion TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_sync_client_recurso (client_uuid, recurso),
            KEY idx_sync_usuario_fecha (usuario_id, fecha_recepcion)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}
