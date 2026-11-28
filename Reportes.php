<?php
session_start();
require 'conexion.php';
require 'includes/helpers.php';
require 'includes/phase1.php';

require_any_role(['Administrador', 'Supervisor']);

$municipalidadUsuarioId = has_role('Municipalidad') ? current_municipalidad_id() : null;
$fechaDesde = trim($_GET['desde'] ?? '');
$fechaHasta = trim($_GET['hasta'] ?? '');
$centroFiltro = (int) ($_GET['centro_poblado_id'] ?? 0);
foreach ([$fechaDesde, $fechaHasta] as $fecha) {
    $validada = $fecha === '' ? null : DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
    if ($fecha !== '' && (!$validada || $validada->format('Y-m-d') !== $fecha)) {
        http_response_code(400);
        exit('Fecha de filtro invalida.');
    }
}
if ($fechaDesde !== '' && $fechaHasta !== '' && $fechaDesde > $fechaHasta) {
    http_response_code(400);
    exit('La fecha inicial debe ser anterior o igual a la final.');
}

$where = [];
$types = '';
$params = [];

$where[] = datass_scope_sql(datass_session_user(), 'f.centro_poblado_id', $params);
$types = str_repeat('i', count($params));

if ($fechaDesde !== '') {
    $where[] = 'COALESCE(m.fecha_muestreo, f.fecha_registro) >= ?';
    $types .= 's';
    $params[] = $fechaDesde;
}

if ($fechaHasta !== '') {
    $where[] = 'COALESCE(m.fecha_muestreo, f.fecha_registro) <= ?';
    $types .= 's';
    $params[] = $fechaHasta;
}

if ($centroFiltro > 0) {
    $where[] = 'f.centro_poblado_id = ?';
    $types .= 'i';
    $params[] = $centroFiltro;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT
        f.id,
        COALESCE(c.nombre, f.localidad_anexo, 'Sin centro poblado') AS centro_poblado,
        c.distrito,
        c.provincia,
        COALESCE(m.fecha_muestreo, f.fecha_registro) AS fecha_registro,
        CASE WHEN m.id IS NULL THEN f.cloro_residual_mgL ELSE m.cloro_residual_mgL END AS cloro_residual_mgL,
        m.ubicacion_punto,
        f.usuario_nombre,
        CASE
            WHEN (CASE WHEN m.id IS NULL THEN f.cloro_residual_mgL ELSE m.cloro_residual_mgL END) < ? THEN 'Bajo'
            WHEN (CASE WHEN m.id IS NULL THEN f.cloro_residual_mgL ELSE m.cloro_residual_mgL END) > ? THEN 'Alto'
            WHEN (CASE WHEN m.id IS NULL THEN f.cloro_residual_mgL ELSE m.cloro_residual_mgL END) IS NULL THEN 'Sin dato'
            ELSE 'Normal'
        END AS estado_cloro,
        (SELECT COUNT(*) FROM ficha_adjuntos a WHERE a.ficha_id = f.id) AS total_adjuntos
    FROM ficha_tecnica f
    LEFT JOIN centros_poblados c ON c.id = f.centro_poblado_id
    LEFT JOIN ficha_red_distribucion m ON m.ficha_id = f.id
    $whereSql
    ORDER BY f.fecha_registro DESC, f.id DESC
";

$stmt = $conn->prepare($sql);
$min = CLORO_MIN_MGL;
$max = CLORO_MAX_MGL;
$allTypes = 'dd' . $types;
$allParams = array_merge([$min, $max], $params);
bind_report_params($stmt, $allTypes, $allParams);
$stmt->execute();
$resultado = $stmt->get_result();

$scopeParams = [];
$scope = datass_scope_sql(datass_session_user(), 'c.id', $scopeParams);
$stmtCentros = $conn->prepare("SELECT c.id, c.nombre, c.distrito, c.provincia FROM centros_poblados c WHERE $scope ORDER BY c.nombre");
$stmtCentros->execute($scopeParams);
$centros = $stmtCentros->get_result();

$resumen = ['total' => 0, 'bajo' => 0, 'normal' => 0, 'alto' => 0, 'sin_dato' => 0];
$filas = [];
while ($fila = $resultado->fetch_assoc()) {
    $filas[] = $fila;
    $resumen['total']++;
    if ($fila['estado_cloro'] === 'Bajo') { $resumen['bajo']++; }
    elseif ($fila['estado_cloro'] === 'Alto') { $resumen['alto']++; }
    elseif ($fila['estado_cloro'] === 'Normal') { $resumen['normal']++; }
    else { $resumen['sin_dato']++; }
}

function bind_report_params(mysqli_stmt $stmt, string $types, array &$params): void {
    $refs = [$types];
    foreach ($params as $key => &$value) {
        $refs[] = &$value;
    }
    call_user_func_array([$stmt, 'bind_param'], $refs);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reporte de Mediciones de Cloro</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="Reportes.css">
    <style>
        .report-header { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 18px; }
        .report-header h1 { margin: 0; color: #102a43; font-size: 28px; }
        .report-header p { margin: 5px 0 0; color: #6b7c93; }
        .filters { display: grid; grid-template-columns: repeat(4, minmax(150px, 1fr)); gap: 10px; background: #fff; border: 1px solid #e3ebf3; border-radius: 8px; padding: 14px; margin-bottom: 16px; }
        .filters label { display: flex; flex-direction: column; gap: 6px; color: #334e68; font-size: 13px; font-weight: 700; }
        .filters input, .filters select { padding: 9px; border: 1px solid #cbd9e6; border-radius: 6px; }
        .filters button, .button { border: 0; border-radius: 6px; padding: 10px 13px; background: #007d8a; color: #fff; text-decoration: none; font-weight: 700; cursor: pointer; }
        .summary-grid { display: grid; grid-template-columns: repeat(5, minmax(120px, 1fr)); gap: 10px; margin-bottom: 16px; }
        .summary-card { background: #fff; border: 1px solid #e3ebf3; border-radius: 8px; padding: 13px; }
        .summary-card strong { display: block; color: #102a43; font-size: 24px; }
        .summary-card span { color: #6b7c93; font-size: 13px; }
        .report-table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e3ebf3; }
        .report-table th, .report-table td { padding: 10px; border-bottom: 1px solid #edf1f5; text-align: left; }
        .report-table th { background: #f7fafc; color: #627d98; font-size: 12px; text-transform: uppercase; }
        .badge { display: inline-block; min-width: 66px; text-align: center; border-radius: 999px; padding: 4px 8px; font-weight: 700; font-size: 12px; }
        .badge.normal { color: #1b5e20; background: #e8f5e9; }
        .badge.bajo { color: #a63c2d; background: #ffe3dd; }
        .badge.alto { color: #865000; background: #fff0c9; }
        .badge.sin-dato { color: #52606d; background: #eef2f7; }
        @media print { .sidebar, .datass-header, .filters, .button { display: none; } .main { padding: 0; margin: 0; } }
        @media (max-width: 900px) { .filters, .summary-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<?php require __DIR__ . '/includes/views/sidebar.php'; ?>

<div class="main">
    <header class="datass-header">
        <div class="datass-brand"><strong>DATASS</strong></div>
        <div class="datass-user">
            <div class="user-avatar"><?php echo e(strtoupper(substr($_SESSION['nombre'] ?? 'U', 0, 1))); ?></div>
            <div>
                <strong><?php echo e($_SESSION['nombre']); ?></strong>
                <span><?php echo e($_SESSION['rol']); ?></span>
            </div>
        </div>
    </header>

    <section class="content">
        <div class="report-header">
            <div>
                <h1>Reporte de mediciones de cloro residual</h1>
                <p>Consulta consolidada de fichas registradas, estados de cloro y adjuntos.</p>
            </div>
            <a class="button" href="#" onclick="window.print(); return false;">Imprimir</a>
        </div>

        <form class="filters" method="get">
            <label>Desde
                <input type="date" name="desde" value="<?php echo e($fechaDesde); ?>">
            </label>
            <label>Hasta
                <input type="date" name="hasta" value="<?php echo e($fechaHasta); ?>">
            </label>
            <label>Centro poblado
                <select name="centro_poblado_id">
                    <option value="0">Todos</option>
                    <?php while ($centro = $centros->fetch_assoc()): ?>
                        <option value="<?php echo e($centro['id']); ?>" <?php echo $centroFiltro === (int) $centro['id'] ? 'selected' : ''; ?>>
                            <?php echo e($centro['nombre'] . ' - ' . $centro['distrito'] . ', ' . $centro['provincia']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </label>
            <label>Acción
                <button type="submit">Consultar</button>
            </label>
        </form>

        <div class="summary-grid">
            <div class="summary-card"><strong><?php echo e($resumen['total']); ?></strong><span>Total mediciones</span></div>
            <div class="summary-card"><strong><?php echo e($resumen['normal']); ?></strong><span>Normal</span></div>
            <div class="summary-card"><strong><?php echo e($resumen['bajo']); ?></strong><span>Bajo</span></div>
            <div class="summary-card"><strong><?php echo e($resumen['alto']); ?></strong><span>Alto</span></div>
            <div class="summary-card"><strong><?php echo e($resumen['sin_dato']); ?></strong><span>Sin dato</span></div>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Centro poblado</th>
                    <th>Ubicación</th>
                    <th>Fecha</th>
                    <th>Cloro mg/L</th>
                    <th>Estado</th>
                    <th>Usuario</th>
                    <th>Adjuntos</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$filas): ?>
                <tr><td colspan="8">No hay mediciones para los filtros seleccionados.</td></tr>
            <?php endif; ?>
            <?php foreach ($filas as $fila): ?>
                <?php $estadoClase = strtolower(str_replace(' ', '-', $fila['estado_cloro'])); ?>
                <tr>
                    <td><?php echo e($fila['id']); ?></td>
                    <td><?php echo e($fila['centro_poblado']); ?><br><small><?php echo e($fila['ubicacion_punto'] ?? ''); ?></small></td>
                    <td><?php echo e(trim(($fila['distrito'] ?? '') . ', ' . ($fila['provincia'] ?? ''), ', ')); ?></td>
                    <td><?php echo e($fila['fecha_registro']); ?></td>
                    <td><?php echo e($fila['cloro_residual_mgL'] ?? ''); ?></td>
                    <td><span class="badge <?php echo e($estadoClase); ?>"><?php echo e($fila['estado_cloro']); ?></span></td>
                    <td><?php echo e($fila['usuario_nombre']); ?></td>
                    <td><?php echo e($fila['total_adjuntos']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
</body>
</html>
