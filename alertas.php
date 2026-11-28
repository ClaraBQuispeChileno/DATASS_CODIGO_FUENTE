<?php
session_start();
require 'conexion.php';
require 'includes/api.php';

require_any_role(['Supervisor']);
sync_chlorine_alerts($conn);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'La solicitud no es válida. Recarga la página e intenta nuevamente.';
    } else {
        $alertaId = (int) ($_POST['alerta_id'] ?? 0);
        if ($alertaId <= 0) {
            $error = 'Selecciona una alerta válida.';
        } else {
            $status = datass_close_alert($conn, datass_session_user(), $alertaId);
            if ($status === 200) {
                $success = 'Alerta marcada como atendida.';
            } else {
                $error = 'No se pudo actualizar la alerta.';
            }
        }
    }
}

$estado = $_GET['estado'] ?? 'Pendiente';
$severidad = $_GET['severidad'] ?? '';
$centroFiltro = (int) ($_GET['centro_poblado_id'] ?? 0);

$where = ["a.tipo = 'Cloro residual'"];
$types = '';
$params = [];

if ($estado !== '') {
    $where[] = 'a.estado = ?';
    $types .= 's';
    $params[] = $estado;
}
if ($severidad !== '') {
    $where[] = 'a.severidad = ?';
    $types .= 's';
    $params[] = $severidad;
}
if ($centroFiltro > 0) {
    $where[] = 'f.centro_poblado_id = ?';
    $types .= 'i';
    $params[] = $centroFiltro;
}
$scopeParams = [];
$where[] = datass_scope_sql(datass_session_user(), 'f.centro_poblado_id', $scopeParams);
$types .= str_repeat('i', count($scopeParams));
array_push($params, ...$scopeParams);

$whereSql = 'WHERE ' . implode(' AND ', $where);
$alertaFichaJoin = DATASS_ALERT_FICHA_JOIN;
$stmt = $conn->prepare("
    SELECT a.id, a.fecha_alerta, a.descripcion, a.estado, a.nivel_cloro, a.severidad,
           f.id AS ficha_id, f.fecha_registro,
           COALESCE(c.nombre, f.localidad_anexo, 'Sin centro poblado') AS centro_poblado,
           COALESCE(c.distrito, f.distrito) AS distrito,
           COALESCE(c.provincia, f.provincia) AS provincia
    FROM alertas a
    $alertaFichaJoin
    LEFT JOIN centros_poblados c ON c.id = f.centro_poblado_id
    $whereSql
    ORDER BY FIELD(a.estado, 'Pendiente', 'Atendida'), a.fecha_alerta DESC, a.id DESC
    LIMIT 200
");
api_bind($stmt, $types, $params);
$stmt->execute();
$alertas = $stmt->get_result();

$scopeParams = [];
$scope = datass_scope_sql(datass_session_user(), 'c.id', $scopeParams);
$stmtCentros = $conn->prepare("SELECT c.id, c.nombre, c.distrito, c.provincia FROM centros_poblados c WHERE $scope ORDER BY c.nombre");
$stmtCentros->execute($scopeParams);
$centros = $stmtCentros->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Alertas SGMCR</title>
<link rel="stylesheet" href="dashboard.css">
<style>
.page-head { display:flex; justify-content:space-between; align-items:flex-start; gap:14px; margin:12px 0 18px; }
.page-head h1 { margin:0; color:#102a43; font-size:28px; }
.page-head p { margin:6px 0 0; color:#6b7c93; }
.button, button { border:0; border-radius:7px; padding:9px 12px; background:#007d8a; color:#fff; text-decoration:none; font-weight:700; cursor:pointer; }
.button.light { background:#e0f4f2; color:#006875; }
.filters { display:grid; grid-template-columns:repeat(4,minmax(140px,1fr)); gap:10px; background:#fff; border:1px solid #e3ebf3; border-radius:8px; padding:14px; margin-bottom:16px; }
.filters label { display:grid; gap:6px; color:#334e68; font-size:13px; font-weight:700; }
.filters select { min-height:40px; border:1px solid #cbd9e6; border-radius:6px; padding:8px; }
.alert { padding:10px 12px; border-radius:7px; margin-bottom:12px; }
.alert.error { background:#fdecea; color:#b71c1c; }
.alert.success { background:#e8f5e9; color:#1b5e20; }
table { width:100%; border-collapse:collapse; background:#fff; border:1px solid #e3ebf3; }
th,td { padding:10px; border-bottom:1px solid #edf1f5; text-align:left; vertical-align:top; }
th { background:#f7fafc; color:#627d98; font-size:12px; text-transform:uppercase; }
.badge { display:inline-block; min-width:70px; text-align:center; border-radius:999px; padding:4px 8px; font-size:12px; font-weight:800; }
.badge.Bajo { color:#a63c2d; background:#ffe3dd; }
.badge.Alto { color:#865000; background:#fff0c9; }
.badge.estado { color:#0f5132; background:#d1e7dd; }
.badge.estado.Pendiente { color:#842029; background:#f8d7da; }
@media (max-width:900px){ .filters{grid-template-columns:1fr;} .page-head{display:block;} }
</style>
</head>
<body>
<?php require __DIR__ . '/includes/views/sidebar.php'; ?>
<div class="main">
    <section class="content">
        <div class="page-head">
            <div>
                <h1>Alertas de cloro residual</h1>
                <p>Seguimiento operativo de mediciones fuera del rango recomendado.</p>
            </div>
        </div>

        <?php if ($error): ?><div class="alert error"><?php echo e($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert success"><?php echo e($success); ?></div><?php endif; ?>

        <form class="filters" method="get">
            <label>Estado
                <select name="estado">
                    <option value="">Todos</option>
                    <option value="Pendiente" <?php echo $estado === 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                    <option value="Atendida" <?php echo $estado === 'Atendida' ? 'selected' : ''; ?>>Atendida</option>
                </select>
            </label>
            <label>Severidad
                <select name="severidad">
                    <option value="">Todas</option>
                    <option value="Bajo" <?php echo $severidad === 'Bajo' ? 'selected' : ''; ?>>Bajo</option>
                    <option value="Alto" <?php echo $severidad === 'Alto' ? 'selected' : ''; ?>>Alto</option>
                </select>
            </label>
            <label>Centro poblado
                <select name="centro_poblado_id">
                    <option value="0">Todos</option>
                    <?php while ($centro = $centros->fetch_assoc()): ?>
                        <option value="<?php echo e($centro['id']); ?>" <?php echo $centroFiltro === (int) $centro['id'] ? 'selected' : ''; ?>>
                            <?php echo e($centro['nombre'] . ' - ' . $centro['distrito']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </label>
            <label>Acción
                <button type="submit">Filtrar</button>
            </label>
        </form>

        <table>
            <thead><tr><th>ID</th><th>Centro</th><th>Fecha</th><th>Cloro</th><th>Severidad</th><th>Estado</th><th>Detalle</th><th>Acción</th></tr></thead>
            <tbody>
            <?php if ($alertas->num_rows === 0): ?><tr><td colspan="8">No hay alertas para los filtros seleccionados.</td></tr><?php endif; ?>
            <?php while ($row = $alertas->fetch_assoc()): ?>
                <tr>
                    <td><?php echo e($row['id']); ?></td>
                    <td><?php echo e($row['centro_poblado']); ?><br><small><?php echo e(trim(($row['distrito'] ?? '') . ', ' . ($row['provincia'] ?? ''), ', ')); ?></small></td>
                    <td><?php echo e($row['fecha_registro']); ?></td>
                    <td><?php echo e($row['nivel_cloro']); ?> mg/L</td>
                    <td><span class="badge <?php echo e($row['severidad']); ?>"><?php echo e($row['severidad']); ?></span></td>
                    <td><span class="badge estado <?php echo e($row['estado']); ?>"><?php echo e($row['estado']); ?></span></td>
                    <td><?php echo e($row['descripcion']); ?></td>
                    <td>
                        <?php if ($row['estado'] === 'Pendiente'): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <input type="hidden" name="alerta_id" value="<?php echo e($row['id']); ?>">
                            <button type="submit">Atendida</button>
                        </form>
                        <?php else: ?>
                            Cerrada
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</div>
</body>
</html>
