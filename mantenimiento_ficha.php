<?php
session_start();
require 'conexion.php';
require 'includes/helpers.php';

require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    access_denied();
}

$fichaParams = [];
$fichaScope = datass_ficha_scope_sql(datass_session_user(), $fichaParams);
$fichasSql = "
    SELECT f.id, f.localidad_anexo, f.distrito, f.provincia, f.departamento, f.fecha_registro,
           f.municipalidad, f.jass, f.cloro_residual_mgL, f.usuario_nombre, f.pdf_archivo,
           c.nombre AS centro_poblado,
           (SELECT GROUP_CONCAT(CONCAT(m.numero, ': ', COALESCE(m.cloro_residual_mgL, '-'))
                   ORDER BY m.numero SEPARATOR ' | ')
            FROM ficha_red_distribucion m WHERE m.ficha_id = f.id) AS mediciones,
           COUNT(a.id) AS total_adjuntos,
           GROUP_CONCAT(CONCAT(a.archivo, '|||', a.nombre_original, '|||', COALESCE(a.categoria, 'Adjunto')) SEPARATOR '###') AS adjuntos_lista
    FROM ficha_tecnica f
    LEFT JOIN centros_poblados c ON f.centro_poblado_id = c.id
    LEFT JOIN ficha_adjuntos a ON a.ficha_id = f.id
    WHERE $fichaScope
    GROUP BY f.id, f.localidad_anexo, f.distrito, f.provincia, f.departamento, f.fecha_registro,
             f.municipalidad, f.jass, f.cloro_residual_mgL, f.usuario_nombre, f.pdf_archivo,
             c.nombre
    ORDER BY f.fecha_registro DESC, f.id DESC
";
$stmtFichas = $conn->prepare($fichasSql);
$stmtFichas->execute($fichaParams);
$fichas = $stmtFichas->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mantenimiento de Ficha Técnica</title>
<link rel="stylesheet" href="dashboard.css">
<style>
.page-title { display: flex; justify-content: space-between; gap: 12px; align-items: center; margin-bottom: 18px; }
.ficha-table { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 14px; }
th, td { padding: 10px; border-bottom: 1px solid #eee; text-align: left; vertical-align: top; }
th { color: #607889; font-size: 13px; text-transform: uppercase; }
.attachment-list { margin: 10px 0 0; padding-left: 18px; }
.attachment-list li { margin-bottom: 5px; }
.attachment-list small { color: #777; display: block; }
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
        <div class="page-title">
            <h2>Historial de fichas de cloración</h2>
        </div>

        <div class="ficha-table"><table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Localidad</th>
                    <th>Centro poblado</th>
                    <th>Distrito</th>
                    <th>Municipalidad</th>
                    <th>JASS</th>
                    <th>Mediciones (mg/L)</th>
                    <th>Usuario</th>
                    <th>Adjuntos</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($fichas->num_rows === 0): ?>
                    <tr><td colspan="10">No hay fichas técnicas registradas.</td></tr>
                <?php endif; ?>
                <?php while ($row = $fichas->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo e($row['id']); ?></td>
                        <td><?php echo e($row['fecha_registro']); ?></td>
                        <td><?php echo e($row['localidad_anexo']); ?></td>
                        <td><?php echo e($row['centro_poblado']); ?></td>
                        <td><?php echo e($row['distrito']); ?></td>
                        <td><?php echo e($row['municipalidad']); ?></td>
                        <td><?php echo e($row['jass']); ?></td>
                        <td><?php echo e($row['mediciones'] ?? $row['cloro_residual_mgL']); ?></td>
                        <td><?php echo e($row['usuario_nombre']); ?></td>
                        <td>
                            <?php if ((int) $row['total_adjuntos'] > 0): ?>
                                <strong><?php echo e($row['total_adjuntos']); ?> archivo(s)</strong>
                                <ul class="attachment-list">
                                    <?php foreach (explode('###', $row['adjuntos_lista'] ?? '') as $adjunto): ?>
                                        <?php
                                        if ($adjunto === '') {
                                            continue;
                                        }
                                        [$archivoAdjunto, $nombreAdjunto, $categoriaAdjunto] = array_pad(explode('|||', $adjunto), 3, '');
                                        ?>
                                        <li>
                                            <a href="<?php echo e(datass_evidence_url((int) $row['id'], $archivoAdjunto)); ?>" target="_blank"><?php echo e($nombreAdjunto); ?></a>
                                            <small><?php echo e($categoriaAdjunto); ?></small>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <?php if (!empty($row['pdf_archivo'])): ?>
                                    <a href="<?= e(datass_evidence_url((int) $row['id'], $row['pdf_archivo'])) ?>">Ver PDF</a>
                                <?php else: ?>
                                    Sin adjuntos
                                <?php endif; ?>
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
