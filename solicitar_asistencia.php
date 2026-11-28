<?php
session_start();
require 'conexion.php';
require 'includes/helpers.php';
require 'includes/asistencia.php';

require_any_role(['Usuario externo']);

$error = '';
$success = $_SESSION['asistencia_confirmacion'] ?? '';
unset($_SESSION['asistencia_confirmacion']);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "La solicitud no es válida. Recarga la página e intenta nuevamente.";
    } else {
        $sistemaId = (int) ($_POST['sistema_agua_id'] ?? 0);
        $params = [$sistemaId];
        $scope = datass_scope_sql(datass_session_user(), 's.centro_poblado_id', $params);
        $sistema = $conn->prepare("SELECT s.centro_poblado_id FROM sistemas_agua s WHERE s.id = ? AND $scope");
        $sistema->execute($params);
        $centro_poblado_id = (int) ($sistema->get_result()->fetch_assoc()['centro_poblado_id'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $fecha_solicitud = date('Y-m-d');
        $usuario_id = (int) $_SESSION['id'];

        if ($centro_poblado_id <= 0 || $motivo === '') {
            $error = "Selecciona un sistema autorizado e ingresa el motivo de la asistencia.";
        } else {
            $centroExiste = user_can_access_centro($conn, $centro_poblado_id);

            if (!$centroExiste) {
                $error = "Selecciona un centro poblado válido.";
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO solicitudes_asistencia
                        (centro_poblado_id, usuario_id, sistema_agua_id, motivo, descripcion, fecha_solicitud, estado)
                    VALUES (?, ?, ?, ?, ?, ?, 'Pendiente')
                ");
                $stmt->bind_param("iiisss", $centro_poblado_id, $usuario_id, $sistemaId, $motivo, $descripcion, $fecha_solicitud);

                if ($stmt->execute()) {
                    $_SESSION['asistencia_confirmacion'] = "Solicitud de asistencia técnica registrada correctamente.";
                    header('Location: solicitar_asistencia.php', true, 303);
                    exit;
                } else {
                    $error = "No se pudo registrar la solicitud.";
                }
            }
        }
    }
}

$sistemas = asistencia_sistemas_disponibles($conn, datass_session_user());
$solicitudes = asistencia_mis_solicitudes($conn, datass_session_user());
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Solicitar Asistencia Técnica</title>
<link rel="stylesheet" href="dashboard.css">
<style>
.page-title { display: flex; justify-content: space-between; gap: 12px; align-items: center; margin-bottom: 18px; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px; }
label { display: flex; flex-direction: column; gap: 6px; color: #333; font-size: 14px; }
select, textarea { padding: 9px; border: 1px solid #ccc; border-radius: 5px; font-family: Arial, sans-serif; }
textarea { min-height: 88px; resize: vertical; }
.full { grid-column: 1 / -1; }
.button, button { padding: 9px 14px; border: none; border-radius: 5px; background: #c62828; color: #fff; cursor: pointer; text-decoration: none; font-size: 14px; }
.alert { padding: 10px 12px; border-radius: 5px; margin-bottom: 14px; }
.alert.error { background: #fdecea; color: #b71c1c; }
.alert.success { background: #e8f5e9; color: #1b5e20; }
table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 18px; }
th, td { padding: 9px; border: 1px solid #ddd; text-align: left; vertical-align: top; }
th { background: #f5f5f5; }
.status { font-weight: bold; }
@media (max-width: 800px) { .form-grid { grid-template-columns: 1fr; } }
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
            <h2>Solicitud de Asistencia Técnica</h2>
        </div>

        <?php if ($error): ?>
            <div class="alert error"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <?php if ($sistemas->num_rows === 0): ?>
            <p>No hay sistemas de agua disponibles en tus centros asignados.</p>
        <?php else: ?>
        <form class="request-card" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <div class="form-grid">
                <label class="full">
                    Sistema de agua
                    <select name="sistema_agua_id" required>
                        <option value="">Seleccionar sistema</option>
                        <?php while ($sistema = $sistemas->fetch_assoc()): ?>
                            <option value="<?php echo e($sistema['id']); ?>">
                                <?php echo e($sistema['centro'] . ' - ' . $sistema['nombre']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </label>
                <label class="full">
                    Motivo
                    <textarea name="motivo" required placeholder="Describe el motivo principal de la asistencia técnica"></textarea>
                </label>
                <label class="full">
                    Descripción adicional
                    <textarea name="descripcion" placeholder="Agrega detalles, ubicación o información relevante"></textarea>
                </label>
            </div>
            <button type="submit">Enviar solicitud</button>
        </form>
        <?php endif; ?>

        <h3 class="section-heading">Mis solicitudes</h3>
        <div class="table-card"><table class="assistance-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Centro poblado</th>
                    <th>Sistema de agua</th>
                    <th>Motivo</th>
                    <th>Estado</th>
                    <th>Cita vigente</th>
                    <th>Fecha atención</th>
                    <th>Observación</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($solicitudes->num_rows === 0): ?>
                    <tr><td colspan="9">No hay solicitudes registradas.</td></tr>
                <?php endif; ?>
                <?php while ($row = $solicitudes->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo e($row['id']); ?></td>
                        <td><?php echo e($row['fecha_solicitud']); ?></td>
                        <td><?php echo e($row['centro_poblado']); ?></td>
                        <td><?php echo e($row['sistema'] ?? 'Sin sistema vinculado'); ?></td>
                        <td><?php echo e($row['motivo']); ?></td>
                        <td class="status"><?php echo e($row['estado']); ?></td>
                        <td>
                            <?php if ($row['estado_cita']): ?>
                                <?php echo e($row['fecha_programada'] . ' ' . substr($row['hora_programada'], 0, 5)); ?>
                                <br><small><?php echo e($row['estado_cita']); ?></small>
                            <?php else: ?>
                                Sin cita vigente
                            <?php endif; ?>
                        </td>
                        <td><?php echo e($row['fecha_atencion'] ?? ''); ?></td>
                        <td><?php echo e($row['motivo_rechazo'] ?? ''); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table></div>
    </section>
</div>
</body>
</html>
