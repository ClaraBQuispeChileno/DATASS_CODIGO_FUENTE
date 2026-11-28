<?php
session_start();
require 'conexion.php';
require 'includes/helpers.php';

require_any_role(['Administrador', 'Municipalidad']);
$esMunicipalidad = has_role('Municipalidad');
$municipalidadIdUsuario = current_municipalidad_id();

$error = '';
$success = '';
$editando = null;
$busqueda = trim($_GET['buscar'] ?? '');
$filtroMunicipalidad = (int) ($_GET['municipalidad_id'] ?? 0);
$accion = $_POST['accion'] ?? '';

// Obtiene la ubicacion territorial desde la municipalidad elegida en el formulario.
function municipalidad_por_id($conn, $id) {
    $stmt = $conn->prepare("SELECT id, distrito, provincia, departamento FROM municipalidades WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Crea, actualiza o elimina centros poblados segun la accion enviada por el formulario.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "La solicitud no es valida. Recarga la pagina e intenta nuevamente.";
    } elseif ($accion === 'crear' || $accion === 'actualizar') {
        $id = (int) ($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $municipalidadId = (int) ($_POST['municipalidad_id'] ?? 0);
        $municipalidad = $municipalidadId > 0 ? municipalidad_por_id($conn, $municipalidadId) : null;

        if ($nombre === '') {
            $error = "El nombre del centro poblado es obligatorio.";
        } elseif (!$municipalidad) {
            $error = "Selecciona un distrito valido.";
        } elseif ($esMunicipalidad && (int) $municipalidad['id'] !== $municipalidadIdUsuario) {
            $error = "Solo puedes registrar centros poblados para tu municipalidad.";
        } elseif ($esMunicipalidad && $accion === 'actualizar' && !user_can_access_centro($conn, $id)) {
            $error = "Solo puedes actualizar centros poblados de tu municipalidad.";
        } elseif ($accion === 'crear') {
            $stmt = $conn->prepare("
                INSERT INTO centros_poblados (nombre, municipalidad_id, distrito, provincia, departamento)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sisss", $nombre, $municipalidad['id'], $municipalidad['distrito'], $municipalidad['provincia'], $municipalidad['departamento']);

            if ($stmt->execute()) {
                $success = "Centro poblado registrado correctamente.";
            } else {
                $error = "No se pudo registrar el centro poblado.";
            }
        } else {
            if ($id <= 0) {
                $error = "Selecciona un centro poblado valido para actualizar.";
            } else {
                $stmt = $conn->prepare("
                    UPDATE centros_poblados
                    SET nombre = ?, municipalidad_id = ?, distrito = ?, provincia = ?, departamento = ?
                    WHERE id = ?
                ");
                $stmt->bind_param("sisssi", $nombre, $municipalidad['id'], $municipalidad['distrito'], $municipalidad['provincia'], $municipalidad['departamento'], $id);

                if ($stmt->execute()) {
                    $success = "Centro poblado actualizado correctamente.";
                } else {
                    $error = "No se pudo actualizar el centro poblado.";
                }
            }
        }
    } elseif ($accion === 'eliminar') {
        http_response_code(403);
        $error = 'La eliminacion no esta autorizada.';
    }
}

if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    $stmt = $conn->prepare($esMunicipalidad ? "
        SELECT c.id, c.nombre, c.municipalidad_id, c.distrito, c.provincia, c.departamento
        FROM centros_poblados c WHERE c.id = ? AND c.municipalidad_id = ?
    " : "
        SELECT c.id, c.nombre, c.municipalidad_id, c.distrito, c.provincia, c.departamento
        FROM centros_poblados c
        WHERE c.id = ?
    ");
    if ($esMunicipalidad) { $stmt->bind_param("ii", $idEditar, $municipalidadIdUsuario); } else { $stmt->bind_param("i", $idEditar); }
    $stmt->execute();
    $editando = $stmt->get_result()->fetch_assoc();

    if (!$editando) {
        $error = "No se encontro el centro poblado seleccionado.";
    }
}

// Fuente del selector Distrito: se alimenta directamente desde municipalidades.distrito.
$municipalidades = $esMunicipalidad ? $conn->prepare("
    SELECT m.id, m.distrito, m.provincia, m.departamento, COUNT(c.id) AS total_centros
    FROM municipalidades m LEFT JOIN centros_poblados c ON c.municipalidad_id = m.id
    WHERE m.id = ? GROUP BY m.id, m.distrito, m.provincia, m.departamento
") : $conn->query("
    SELECT m.id, m.distrito, m.provincia, m.departamento, COUNT(c.id) AS total_centros
    FROM municipalidades m
    LEFT JOIN centros_poblados c ON c.municipalidad_id = m.id
    GROUP BY m.id, m.distrito, m.provincia, m.departamento
    ORDER BY m.distrito, m.departamento, m.provincia
");
if ($esMunicipalidad) { $municipalidades->bind_param('i', $municipalidadIdUsuario); $municipalidades->execute(); $municipalidades = $municipalidades->get_result(); }

$where = [];
$types = '';
$params = [];

if ($busqueda !== '') {
    $like = '%' . $busqueda . '%';
    $where[] = "(c.nombre LIKE ? OR COALESCE(m.distrito, c.distrito) LIKE ? OR COALESCE(m.provincia, c.provincia) LIKE ? OR COALESCE(m.departamento, c.departamento) LIKE ?)";
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}

if ($filtroMunicipalidad > 0) {
    $where[] = "c.municipalidad_id = ?";
    $params[] = $filtroMunicipalidad;
    $types .= 'i';
}
if ($esMunicipalidad) {
    $where[] = "c.municipalidad_id = ?";
    $params[] = $municipalidadIdUsuario;
    $types .= 'i';
}

// El listado usa municipalidad_id como relacion principal; COALESCE conserva compatibilidad
// con registros antiguos que aun solo tienen la ubicacion guardada como texto.
$sqlCentros = "
    SELECT c.id, c.nombre, c.municipalidad_id,
           COALESCE(m.distrito, c.distrito) AS distrito,
           COALESCE(m.provincia, c.provincia) AS provincia,
           COALESCE(m.departamento, c.departamento) AS departamento,
           COUNT(*) OVER (PARTITION BY c.municipalidad_id) AS total_distrito
    FROM centros_poblados c
    LEFT JOIN municipalidades m ON c.municipalidad_id = m.id
";

if ($where) {
    $sqlCentros .= " WHERE " . implode(" AND ", $where);
}

$sqlCentros .= " ORDER BY departamento, provincia, distrito, c.nombre";

if ($params) {
    $stmt = $conn->prepare($sqlCentros);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $centros = $stmt->get_result();
} else {
    $centros = $conn->query($sqlCentros);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Mantenimiento de Centros Poblados</title>
<link rel="stylesheet" href="dashboard.css">
<style>
.toolbar { display: flex; justify-content: space-between; gap: 12px; align-items: center; margin-bottom: 18px; }
.filters { display: grid; grid-template-columns: minmax(220px, 1fr) minmax(180px, 260px) auto auto; gap: 8px; align-items: center; }
.filters input, .filters select { padding: 9px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; }
.button, button { padding: 9px 14px; border: none; border-radius: 5px; background: #c62828; color: #fff; cursor: pointer; text-decoration: none; font-size: 14px; }
.button.secondary { background: #555; }
.button.light { background: #eee; color: #333; }
.form-grid { display: grid; grid-template-columns: minmax(220px, 1fr) minmax(260px, 1fr); gap: 12px; margin-bottom: 18px; }
.form-grid label { display: flex; flex-direction: column; gap: 5px; font-size: 14px; color: #333; }
.form-grid input, .form-grid select { padding: 9px; border: 1px solid #ccc; border-radius: 5px; }
.form-actions { display: flex; gap: 8px; align-items: end; }
.alert { padding: 10px 12px; border-radius: 5px; margin-bottom: 14px; }
.alert.error { background: #fdecea; color: #b71c1c; }
.alert.success { background: #e8f5e9; color: #1b5e20; }
.district-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; margin: 10px 0 18px; }
.district-chip { border: 1px solid #ddd; border-left: 4px solid #c62828; border-radius: 6px; background: #fff; padding: 10px; }
.district-chip strong { display: block; color: #2f343b; }
.district-chip span { display: block; color: #666; font-size: 12px; margin-top: 3px; }
table { width: 100%; border-collapse: collapse; background: #fff; }
th, td { padding: 9px; border: 1px solid #ddd; text-align: left; vertical-align: middle; }
th { background: #f5f5f5; }
.group-row td { background: #eef2f6; color: #2f343b; font-weight: bold; }
.muted { color: #666; font-size: 12px; font-weight: normal; }
.actions { display: flex; gap: 6px; flex-wrap: wrap; }
.delete-form { margin: 0; }
@media (max-width: 900px) {
    .toolbar { align-items: stretch; flex-direction: column; }
    .filters, .form-grid { grid-template-columns: 1fr; }
}
</style>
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

    <section class="content">
        <div class="toolbar">
            <h2>Centros Poblados</h2>
            <form class="filters" method="get">
                <input type="text" name="buscar" value="<?php echo e($busqueda); ?>" placeholder="Buscar centro poblado, distrito o provincia">
                <select name="municipalidad_id">
                    <option value="0">Todos los distritos</option>
                    <?php mysqli_data_seek($municipalidades, 0); ?>
                    <?php while ($m = $municipalidades->fetch_assoc()): ?>
                        <option value="<?php echo e($m['id']); ?>" <?php echo $filtroMunicipalidad === (int) $m['id'] ? 'selected' : ''; ?>>
                            <?php echo e($m['distrito']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit">Buscar</button>
                <?php if ($busqueda !== '' || $filtroMunicipalidad > 0): ?>
                    <a class="button light" href="mantenimiento_centros.php">Limpiar</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="district-summary">
            <?php mysqli_data_seek($municipalidades, 0); ?>
            <?php while ($m = $municipalidades->fetch_assoc()): ?>
                <div class="district-chip">
                    <strong><?php echo e($m['distrito']); ?></strong>
                    <span><?php echo e($m['provincia'] . ', ' . $m['departamento']); ?></span>
                    <span><?php echo e($m['total_centros']); ?> centro(s) poblado(s)</span>
                </div>
            <?php endwhile; ?>
        </div>

        <?php if ($error): ?>
            <div class="alert error"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert success"><?php echo e($success); ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="accion" value="<?php echo $editando ? 'actualizar' : 'crear'; ?>">
            <input type="hidden" name="id" value="<?php echo e($editando['id'] ?? ''); ?>">

            <div class="form-grid">
                <label>
                    Centro poblado
                    <input type="text" name="nombre" value="<?php echo e($editando['nombre'] ?? ''); ?>" required>
                </label>
                <label>
                    Distrito
                    <select name="municipalidad_id" required>
                        <option value="">Seleccionar distrito</option>
                        <?php mysqli_data_seek($municipalidades, 0); ?>
                        <?php while ($m = $municipalidades->fetch_assoc()): ?>
                            <option value="<?php echo e($m['id']); ?>" <?php echo (int) ($editando['municipalidad_id'] ?? 0) === (int) $m['id'] ? 'selected' : ''; ?>>
                                <?php echo e($m['distrito']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </label>
            </div>

            <div class="form-actions">
                <button type="submit"><?php echo $editando ? 'Actualizar' : 'Registrar'; ?></button>
                <?php if ($editando): ?>
                    <a class="button secondary" href="mantenimiento_centros.php">Cancelar edicion</a>
                <?php endif; ?>
            </div>
        </form>

        <br>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Centro poblado</th>
                    <th>Provincia</th>
                    <th>Departamento</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($centros->num_rows === 0): ?>
                    <tr>
                        <td colspan="5">No hay centros poblados registrados.</td>
                    </tr>
                <?php endif; ?>

                <?php $grupoActual = null; ?>
                <?php while ($row = $centros->fetch_assoc()): ?>
                    <?php
                    $grupo = ($row['departamento'] ?? '') . '|' . ($row['provincia'] ?? '') . '|' . ($row['distrito'] ?? '');
                    if ($grupo !== $grupoActual):
                        $grupoActual = $grupo;
                    ?>
                        <tr class="group-row">
                            <td colspan="5">
                                Distrito: <?php echo e($row['distrito']); ?>
                                <span class="muted">
                                    <?php echo e($row['provincia'] . ', ' . $row['departamento']); ?> -
                                    <?php echo e($row['total_distrito']); ?> centro(s)
                                </span>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <td><?php echo e($row['id']); ?></td>
                        <td><?php echo e($row['nombre']); ?></td>
                        <td><?php echo e($row['provincia']); ?></td>
                        <td><?php echo e($row['departamento']); ?></td>
                        <td>
                            <div class="actions">
                                <a class="button light" href="detalle_centro.php?id=<?php echo e($row['id']); ?>">Ver detalle</a>
                                <a class="button light" href="cuestionario_centro.php?id=<?php echo e($row['id']); ?>">Cuestionario</a>
                                <a class="button light" href="mantenimiento_centros.php?editar=<?php echo e($row['id']); ?>">Editar</a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</div>

<script>
</script>
</body>
</html>
