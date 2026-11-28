<?php

const CLORO_MIN_MGL = 0.50;
const CLORO_MAX_MGL = 1.50;

function sync_chlorine_alerts(mysqli $conn): void {
    $min = CLORO_MIN_MGL;
    $max = CLORO_MAX_MGL;

    $sql = "
        INSERT IGNORE INTO alertas
            (ficha_id, medicion_id, tipo, nivel_cloro, severidad, origen, descripcion, estado)
        SELECT
            f.id,
            m.id,
            'Cloro residual',
            m.cloro_residual_mgL,
            CASE WHEN m.cloro_residual_mgL < ? THEN 'Bajo' ELSE 'Alto' END,
            'Medicion',
            CONCAT(
                'Cloro residual ',
                CASE WHEN m.cloro_residual_mgL < ? THEN 'bajo' ELSE 'alto' END,
                ' en ',
                COALESCE(c.nombre, f.localidad_anexo, 'Sin centro poblado'),
                ': ',
                m.cloro_residual_mgL,
                ' mg/L'
            ),
            'Pendiente'
        FROM ficha_tecnica f
        INNER JOIN ficha_red_distribucion m ON m.ficha_id = f.id
        LEFT JOIN centros_poblados c ON c.id = f.centro_poblado_id
        WHERE m.cloro_residual_mgL IS NOT NULL
          AND (m.cloro_residual_mgL < ? OR m.cloro_residual_mgL > ?)
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("dddd", $min, $min, $min, $max);
    $stmt->execute();
}
