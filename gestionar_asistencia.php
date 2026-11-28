<?php
session_start();
require 'conexion.php';
require 'includes/helpers.php';
require 'includes/phase1.php';

require_any_role(['Administrador', 'Técnico']);
$admin = has_role('Administrador');
$actor = datass_session_user();

$error = '';
$success = '';

require 'includes/asistencia.php';
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'La solicitud no es valida. Recarga la pagina.';
    } else {
        try {
            if ($admin) {
                $success = gestionar_cita($conn, $_POST, true);
            } elseif (($_POST['accion'] ?? '') === 'atender' &&
                atender_visita($conn, $actor, (int) ($_POST['programacion_id'] ?? 0), (int) ($_POST['ficha_id'] ?? 0))) {
                $success = 'Visita atendida y ficha vinculada.';
            } else {
                http_response_code(404);
                $error = 'Visita o ficha no disponible para esta operacion.';
            }
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $error = 'No se pudo actualizar la solicitud.';
        }
    }
}

$tecnicosPorCentro = [];
$tecnicos = $admin ? $conn->query("SELECT uc.centro_poblado_id, u.id, u.nombre FROM usuario_centros_poblados uc JOIN usuarios u ON u.id = uc.usuario_id JOIN roles r ON r.id = u.rol_id WHERE u.estado = 1 AND r.nombre_rol = 'Técnico' ORDER BY u.nombre, u.id") : null;
while ($tecnicos && ($tecnico = $tecnicos->fetch_assoc())) {
    $tecnicosPorCentro[$tecnico['centro_poblado_id']][] = $tecnico;
}

$solicitudes = $admin ? $conn->query("
    SELECT s.id, s.centro_poblado_id, s.fecha_solicitud, s.motivo, s.descripcion, s.estado, s.fecha_atencion, s.motivo_rechazo,
           c.nombre AS centro_poblado, c.distrito, c.provincia,
           u.nombre AS solicitante, u.correo
    FROM solicitudes_asistencia s
    INNER JOIN centros_poblados c ON s.centro_poblado_id = c.id
    INNER JOIN usuarios u ON s.usuario_id = u.id
    ORDER BY FIELD(s.estado, 'Pendiente', 'En Proceso', 'Atendida'), s.id DESC
") : null;

$params = [];
$where = '';
if (!$admin) {
    $params[] = $actor['id'];
    $scope = datass_scope_sql($actor, 's.centro_poblado_id', $params);
    $where = "WHERE p.tecnico_asignado = ? AND $scope";
}
$stmt = $conn->prepare("
    SELECT p.id, p.solicitud_id, p.fecha_programada, p.hora_programada, p.estado,
           s.sistema_agua_id, a.nombre AS sistema, p.ficha_id, p.zona_localizacion, p.observaciones, p.tecnico_asignado, s.centro_poblado_id, s.estado AS estado_solicitud, u.nombre AS tecnico
    FROM programacion_asistencia p
    INNER JOIN solicitudes_asistencia s ON s.id = p.solicitud_id
    INNER JOIN usuarios u ON p.tecnico_asignado = u.id
    LEFT JOIN sistemas_agua a ON a.id = s.sistema_agua_id
    $where
    ORDER BY p.fecha_programada DESC, p.hora_programada DESC
");
$stmt->execute($params);
$programaciones = $stmt->get_result();
$fichasPorSistema = [];
if (!$admin) {
    $params = [$actor['id']];
    $scope = datass_scope_sql($actor, 'f.centro_poblado_id', $params);
    $stmt = $conn->prepare("SELECT f.id, f.fecha_registro, f.sistema_agua_id FROM ficha_tecnica f WHERE f.creado_por = ? AND f.sync_estado = 'Procesada' AND f.sistema_agua_id IS NOT NULL AND $scope AND NOT EXISTS (SELECT 1 FROM programacion_asistencia p WHERE p.ficha_id = f.id) ORDER BY f.fecha_registro DESC, f.id DESC");
    $stmt->execute($params);
    $fichas = $stmt->get_result();
    while ($ficha = $fichas->fetch_assoc()) {
        $fichasPorSistema[$ficha['sistema_agua_id']][] = $ficha;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Gestionar Asistencia Técnica</title>
<link rel="stylesheet" href="dashboard.css">
<style>
.page-title { display: flex; justify-content: space-between; gap: 12px; align-items: center; margin-bottom: 18px; }
.button, button { padding: 9px 14px; border: none; border-radius: 5px; background: #c62828; color: #fff; cursor: pointer; text-decoration: none; font-size: 14px; }
.button.light { background: #eee; color: #333; }
.alert { padding: 10px 12px; border-radius: 5px; margin-bottom: 14px; }
.alert.error { background: #fdecea; color: #b71c1c; }
.alert.success { background: #e8f5e9; color: #1b5e20; }
table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 16px; }
th, td { padding: 9px; border: 1px solid #ddd; text-align: left; vertical-align: top; }
th { background: #f5f5f5; }
.schedule-form { display: grid; grid-template-columns: 135px 115px 1fr; gap: 6px; min-width: 430px; }
.schedule-form input, .schedule-form textarea { padding: 7px; border: 1px solid #ccc; border-radius: 5px; font-family: Arial, sans-serif; }
.schedule-form textarea { grid-column: 1 / -1; min-height: 54px; resize: vertical; }
.schedule-form button { grid-column: 1 / -1; }
.status { font-weight: bold; }
@media (max-width: 1000px) { .schedule-form { min-width: 0; grid-template-columns: 1fr; } .schedule-form textarea, .schedule-form button { grid-column: auto; } }
</style>
<link rel="stylesheet" href="asistencia.css?v=1">
</head>
<body>
<?php require __DIR__ . '/includes/views/sidebar.php'; ?>

<div class="main">
    <header>
        <div class="user-info">
            <span><?php echo e($_SESSION['nombre']); ?></span> |
            <span><?php echo e($_SESSION['rol']); ?></span>
        </div>
    </header>

    <section class="content assistance-page">
        <div class="page-title">
            <h2>Gestión de Asistencia Técnica</h2>
        </div>

        <?php if ($error): ?>
            <div class="alert error"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <?php if ($admin): ?>
        <h3 class="section-heading">Solicitudes recibidas</h3>
        <div class="table-card"><table class="assistance-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Solicitante</th>
                    <th>Centro poblado</th>
                    <th>Motivo</th>
                    <th>Estado</th>
                    <th>Programar</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($solicitudes->num_rows === 0): ?>
                    <tr><td colspan="6">No hay solicitudes registradas.</td></tr>
                <?php endif; ?>
                <?php while ($row = $solicitudes->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo e($row['id']); ?></td>
                        <td><?php echo e($row['solicitante']); ?><br><small><?php echo e($row['correo']); ?></small></td>
                        <td><?php echo e($row['centro_poblado']); ?><br><small><?php echo e($row['distrito'] . ', ' . $row['provincia']); ?></small></td>
                        <td><?php echo e($row['motivo']); ?><br><small><?php echo e($row['descripcion']); ?></small></td>
                        <td class="status"><?php echo e($row['estado']); ?></td>
                        <td>
                            <?php if ($row['estado'] === 'Pendiente'): ?>
                                <form class="schedule-form" method="post">
                                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                    <input type="hidden" name="accion" value="programar">
                                    <input type="hidden" name="solicitud_id" value="<?php echo e($row['id']); ?>">
                                    <?php require __DIR__ . '/includes/selector_tecnico.php'; ?>
                                    <input type="date" name="fecha_programada" value="<?php echo e($row['fecha_atencion'] ?? ''); ?>" required>
                                    <input type="time" name="hora_programada" required>
                                    <input type="text" name="zona_localizacion" placeholder="Zona/localización">
                                    <textarea name="observaciones" placeholder="Observaciones para la atención"></textarea>
                                    <button type="submit">Aceptar y agendar</button>
                                </form>
                                <?php if (has_role('Administrador')): ?>
                                    <form class="schedule-form" method="post" style="margin-top:8px;">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                        <input type="hidden" name="accion" value="rechazar">
                                        <input type="hidden" name="solicitud_id" value="<?php echo e($row['id']); ?>">
                                        <textarea name="motivo_rechazo" placeholder="Motivo de rechazo" required></textarea>
                                        <button type="submit">Rechazar solicitud</button>
                                    </form>
                                <?php endif; ?>
                            <?php elseif ($row['estado'] === 'En Proceso'): ?>
                                Cita programada
                            <?php elseif ($row['estado'] === 'Rechazada'): ?>
                                Rechazada<br><small><?php echo e($row['motivo_rechazo']); ?></small>
                            <?php else: ?>
                                Atendida
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table></div>

        <?php endif; ?>
        <h3 class="section-heading"><?php echo $admin ? 'Programaciones' : 'Mis visitas'; ?></h3>
        <div class="table-card"><table class="assistance-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Solicitud</th>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Técnico</th>
                    <th>Estado</th>
                    <th>Zona</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($programaciones->num_rows === 0): ?>
                    <tr><td colspan="8">No hay programaciones registradas.</td></tr>
                <?php endif; ?>
                <?php while ($row = $programaciones->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo e($row['id']); ?></td>
                        <td><?php echo e($row['solicitud_id']); ?><br><small><?php echo e($row['sistema'] ?? 'Sin sistema vinculado'); ?></small></td>
                        <td><?php echo e($row['fecha_programada']); ?></td>
                        <td><?php echo e($row['hora_programada']); ?></td>
                        <td><?php echo e($row['tecnico']); ?></td>
                        <td><?php echo e($row['estado']); ?></td>
                        <td><?php echo e($row['zona_localizacion']); ?></td>
                        <td>
                            <?php if (!$admin && $row['estado'] !== 'Finalizada' && $row['estado_solicitud'] === 'En Proceso'): ?>
                                <?php $opciones = $fichasPorSistema[$row['sistema_agua_id']] ?? []; ?>
                                <?php if ($opciones): ?>
                                    <form method="post">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                        <input type="hidden" name="accion" value="atender">
                                        <input type="hidden" name="programacion_id" value="<?php echo e($row['id']); ?>">
                                        <label>Ficha del sistema
                                            <select name="ficha_id" required>
                                                <option value="">Seleccionar ficha</option>
                                                <?php foreach ($opciones as $ficha): ?>
                                                    <option value="<?php echo e($ficha['id']); ?>">#<?php echo e($ficha['id'] . ' - ' . $ficha['fecha_registro']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                        <button type="submit">Registrar atenci&oacute;n</button>
                                    </form>
                                <?php else: ?>
                                    <?php echo $row['sistema_agua_id'] ? 'Sin fichas disponibles' : 'Sin sistema vinculado'; ?>
                                <?php endif; ?>
                            <?php elseif ($admin && $row['estado'] !== 'Finalizada' && $row['estado_solicitud'] === 'En Proceso'): ?>
                                <?php if ($row['estado'] !== 'Confirmada'): ?>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                    <input type="hidden" name="programacion_id" value="<?php echo e($row['id']); ?>">
                                    <input type="hidden" name="solicitud_id" value="<?php echo e($row['solicitud_id']); ?>">
                                    <button type="submit" name="accion" value="confirmar">Confirmar cita</button>
                                </form>
                                <?php endif; ?>
                                <details>
                                    <summary>Reprogramar</summary>
                                    <form class="schedule-form" method="post">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                        <input type="hidden" name="accion" value="reprogramar">
                                        <input type="hidden" name="programacion_id" value="<?php echo e($row['id']); ?>">
                                        <input type="hidden" name="solicitud_id" value="<?php echo e($row['solicitud_id']); ?>">
                                        <?php require __DIR__ . '/includes/selector_tecnico.php'; ?>
                                        <input type="date" name="fecha_programada" value="<?php echo e($row['fecha_programada']); ?>" required aria-label="Nueva fecha">
                                        <input type="time" name="hora_programada" value="<?php echo e(substr($row['hora_programada'], 0, 5)); ?>" required aria-label="Nueva hora">
                                        <input name="zona_localizacion" value="<?php echo e($row['zona_localizacion']); ?>" aria-label="Zona">
                                        <textarea name="observaciones" aria-label="Observaciones"><?php echo e($row['observaciones']); ?></textarea>
                                        <button type="submit">Guardar reprogramacion</button>
                                    </form>
                                </details>
                            <?php else: ?>
                                <?php echo $row['ficha_id'] ? 'Ficha #' . e($row['ficha_id']) : e($row['estado']); ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table></div>
    </section>
</div>
</body>
</html>
