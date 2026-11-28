<?php
session_start();
require 'conexion.php';
require 'includes/helpers.php';

require_login();
$actor = datass_session_user();
$admin = has_role('Administrador');
$soloLectura = !has_any_role(['Administrador', 'Técnico', 'Usuario externo']);
$error = $success = '';
$editando = null;
$busqueda = trim($_GET['buscar'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $nombre = trim($_POST['nombre'] ?? '');
    $tipo = trim($_POST['tipo_sistema'] ?? '');
    if (!verify_csrf_token($_POST['csrf_token'] ?? '') || $soloLectura ||
        !in_array($accion, ['crear', 'actualizar'], true) || ($accion === 'crear' && !$admin)) {
        http_response_code(403);
        $error = 'Operacion no autorizada.';
    } elseif ($nombre === '') {
        $error = 'Ingresa el nombre.';
    } elseif ($accion === 'crear') {
        $centro = (int) ($_POST['centro_poblado_id'] ?? 0);
        if (!user_can_access_centro($conn, $centro)) {
            $error = 'Selecciona un centro valido.';
        } else {
            $stmt = $conn->prepare('INSERT INTO sistemas_agua (nombre, tipo_sistema, centro_poblado_id, municipalidad_id) SELECT ?, ?, id, municipalidad_id FROM centros_poblados WHERE id = ?');
            $stmt->execute([$nombre, $tipo, $centro]);
            $success = 'Registro creado.';
        }
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $params = [$nombre, $tipo, $id];
        $scope = datass_scope_sql($actor, 'r.centro_poblado_id', $params);
        $lookup = $conn->prepare("SELECT r.id FROM sistemas_agua r WHERE r.id = ? AND $scope");
        $lookup->execute(array_slice($params, 2));
        if (!$lookup->get_result()->fetch_assoc()) {
            http_response_code(404);
            $error = 'Registro no disponible.';
        } else {
            $stmt = $conn->prepare("UPDATE sistemas_agua r SET nombre = ?, tipo_sistema = ? WHERE r.id = ? AND $scope");
            $stmt->execute($params);
            $success = 'Registro actualizado.';
        }
    }
}

if (isset($_GET['editar']) && !$soloLectura) {
    $params = [(int) $_GET['editar']];
    $scope = datass_scope_sql($actor, 'r.centro_poblado_id', $params);
    $stmt = $conn->prepare("SELECT r.* FROM sistemas_agua r WHERE r.id = ? AND $scope");
    $stmt->execute($params);
    $editando = $stmt->get_result()->fetch_assoc();
    if (!$editando) { http_response_code(404); $error = 'Registro no disponible.'; }
}
$centros = $admin && !$editando ? $conn->query('SELECT id, nombre, distrito, provincia FROM centros_poblados ORDER BY nombre') : null;
$params = [];
$scope = datass_scope_sql($actor, 'r.centro_poblado_id', $params);
$filter = '';
if ($busqueda !== '') {
    $filter = ' AND (r.nombre LIKE ? OR c.nombre LIKE ?)';
    array_push($params, "%$busqueda%", "%$busqueda%");
}
$stmt = $conn->prepare("SELECT r.*, c.nombre AS centro_poblado, c.distrito, c.provincia, m.nombre AS municipalidad
    FROM sistemas_agua r JOIN centros_poblados c ON c.id = r.centro_poblado_id
    LEFT JOIN municipalidades m ON m.id = r.municipalidad_id
    WHERE $scope $filter ORDER BY c.nombre, r.nombre");
$stmt->execute($params);
$sistemas = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Mantenimiento de Sistemas de Agua</title>
<link rel="stylesheet" href="dashboard.css">
<style>
.toolbar { display: flex; justify-content: space-between; gap: 12px; align-items: center; margin-bottom: 18px; }
.toolbar form { display: flex; gap: 8px; align-items: center; }
.toolbar input { min-width: 280px; padding: 8px; border: 1px solid #ccc; border-radius: 5px; }
.button, button { padding: 9px 14px; border: none; border-radius: 5px; background: #c62828; color: #fff; cursor: pointer; text-decoration: none; font-size: 14px; }
.button.light { background: #eee; color: #333; }
.button.secondary { background: #555; }
.form-grid { display: grid; grid-template-columns: repeat(4, minmax(140px, 1fr)); gap: 12px; margin-bottom: 18px; }
label { display: flex; flex-direction: column; gap: 5px; font-size: 14px; color: #333; }
input, select { padding: 9px; border: 1px solid #ccc; border-radius: 5px; }
.form-actions, .actions { display: flex; gap: 8px; }
.alert { padding: 10px 12px; border-radius: 5px; margin-bottom: 14px; }
.alert.error { background: #fdecea; color: #b71c1c; }
.alert.success { background: #e8f5e9; color: #1b5e20; }
table { width: 100%; border-collapse: collapse; background: #fff; }
th, td { padding: 9px; border: 1px solid #ddd; text-align: left; }
th { background: #f5f5f5; }
.delete-form { margin: 0; }
@media (max-width: 900px) { .form-grid, .toolbar, .toolbar form { display: flex; flex-direction: column; align-items: stretch; } .toolbar input { min-width: 0; } }
</style>
</head>
<body>
<?php require __DIR__ . '/includes/views/sidebar.php'; ?>
<div class="main">
    <header><div class="user-info"><span><?php echo e($_SESSION['nombre']); ?></span> | <span><?php echo e($_SESSION['rol']); ?></span></div></header>
    <section class="content">
        <div class="toolbar">
            <h2>Sistemas de Agua</h2>
            <form method="get">
                <input type="text" name="buscar" value="<?php echo e($busqueda); ?>" placeholder="Buscar sistema, centro o municipalidad">
                <button type="submit">Buscar</button>
                <?php if ($busqueda !== ''): ?><a class="button light" href="mantenimiento_sistemas_agua.php">Limpiar</a><?php endif; ?>
            </form>
        </div>
        <?php if ($error): ?><div class="alert error"><?php echo e($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert success"><?php echo e($success); ?></div><?php endif; ?>
        <?php if (!$soloLectura && ($admin || $editando)): ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="accion" value="<?php echo $editando ? 'actualizar' : 'crear'; ?>">
            <input type="hidden" name="id" value="<?php echo e($editando['id'] ?? ''); ?>">
            <div class="form-grid">
                <label>Nombre del sistema
                    <input type="text" name="nombre" value="<?php echo e($editando['nombre'] ?? ''); ?>" required>
                </label>
                <label>Tipo de sistema
                    <input type="text" name="tipo_sistema" value="<?php echo e($editando['tipo_sistema'] ?? ''); ?>">
                </label>
                <label>Centro poblado
                    <select name="centro_poblado_id" required>
                        <option value="">Seleccionar</option>
                        <?php while ($centro = $centros->fetch_assoc()): ?>
                            <option value="<?php echo e($centro['id']); ?>" <?php echo (($editando['centro_poblado_id'] ?? '') == $centro['id']) ? 'selected' : ''; ?>>
                                <?php echo e($centro['nombre']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </label>

            </div>
            <div class="form-actions">
                <button type="submit"><?php echo $editando ? 'Actualizar' : 'Registrar'; ?></button>
                <?php if ($editando): ?><a class="button secondary" href="mantenimiento_sistemas_agua.php">Cancelar edición</a><?php endif; ?>
            </div>
        </form>
        <?php else: ?>
            <p class="hint">Consulta de sistemas de agua de los centros poblados de tu municipalidad.</p>
        <?php endif; ?>
        <br>
        <table>
            <thead><tr><th>ID</th><th>Sistema</th><th>Tipo</th><th>Centro poblado</th><th>Municipalidad</th><th>Acciones</th></tr></thead>
            <tbody>
                <?php if ($sistemas->num_rows === 0): ?><tr><td colspan="6">No hay sistemas de agua registrados.</td></tr><?php endif; ?>
                <?php while ($row = $sistemas->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo e($row['id']); ?></td>
                        <td><?php echo e($row['nombre']); ?></td>
                        <td><?php echo e($row['tipo_sistema']); ?></td>
                        <td><?php echo e($row['centro_poblado']); ?></td>
                        <td><?php echo e($row['municipalidad']); ?></td>
                        <td><?php if (!$soloLectura): ?><div class="actions">
                            <a class="button light" href="mantenimiento_sistemas_agua.php?editar=<?php echo e($row['id']); ?>">Editar</a>
                        </div><?php else: ?>Solo lectura<?php endif; ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</div>
</body>
</html>
