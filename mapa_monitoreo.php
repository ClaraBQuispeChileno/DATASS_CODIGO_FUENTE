<?php
session_start();
require 'conexion.php';
require 'includes/api.php';

require_any_role(['Administrador', 'Supervisor']);

$user = [
    'id' => $_SESSION['id'] ?? 0,
    'nombre' => $_SESSION['nombre'] ?? '',
    'rol' => $_SESSION['rol'] ?? '',
    'municipalidad_id' => $_SESSION['municipalidad_id'] ?? null,
];
$centrosFiltro = api_list_centros($conn, $user);
$estadosFiltro = ['Bajo', 'Normal', 'Alto', 'Sin dato'];
$filtros = [
    'centro' => filter_input(INPUT_GET, 'centro', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0,
    'estado' => in_array($_GET['estado'] ?? '', $estadosFiltro, true) ? $_GET['estado'] : '',
];
$errorFiltro = '';
foreach (['desde', 'hasta'] as $campo) {
    $fecha = $_GET[$campo] ?? '';
    $filtros[$campo] = is_string($fecha) ? $fecha : '';
    if ($fecha !== '' && (!is_string($fecha) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fecha)
        || !checkdate((int) substr($fecha, 5, 2), (int) substr($fecha, 8, 2), (int) substr($fecha, 0, 4)))) {
        $errorFiltro = 'Ingresa fechas válidas.';
    }
}
if (!$errorFiltro && $filtros['desde'] && $filtros['hasta'] && $filtros['desde'] > $filtros['hasta']) {
    $errorFiltro = 'La fecha inicial no puede ser posterior a la final.';
}
$total = 0;
$puntos = $errorFiltro ? [] : api_mapa_puntos($conn, $user, $filtros, $total);
$criticos = has_role('Supervisor') ? api_puntos_criticos($conn, $user) : [];

$latitudes = array_map(fn($p) => (float) $p['latitud'], $puntos);
$longitudes = array_map(fn($p) => (float) $p['longitud'], $puntos);
$minLat = min($latitudes ?: [0]);
$maxLat = max($latitudes ?: [0]);
$minLon = min($longitudes ?: [0]);
$maxLon = max($longitudes ?: [0]);
$centerLat = ($minLat + $maxLat) / 2;
$centerLon = ($minLon + $maxLon) / 2;
$longitudeScale = cos(deg2rad($centerLat));
$stageRatio = 1.6;
// Fit the local GPS extent inside the stage, leaving a margin on all sides.
$latitudeSpan = max($maxLat - $minLat, ($maxLon - $minLon) * $longitudeScale / $stageRatio, 0.0001) / 0.8;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mapa de Monitoreo SGMCR</title>
<link rel="stylesheet" href="dashboard.css">
<style>
.page-head { display:flex; justify-content:space-between; align-items:flex-start; gap:14px; margin:12px 0 18px; }
.page-head h1 { margin:0; color:#102a43; font-size:28px; }
.page-head p { margin:6px 0 0; color:#6b7c93; }
.button { border:0; border-radius:7px; padding:9px 12px; background:#e0f4f2; color:#006875; text-decoration:none; font-weight:700; }
.map-grid { display:grid; grid-template-columns:minmax(0,1fr); gap:14px; align-items:start; }
.map-grid.has-summary { grid-template-columns:minmax(0,3fr) minmax(220px,1fr); }
.map-card,.side-card { background:#fff; border:1px solid #e3ebf3; border-radius:8px; padding:14px; }
.map-stage { position:relative; width:100%; aspect-ratio:8 / 5; border:1px solid #d7e3ec; border-radius:8px; background:#f4fafb; }
.map-stage::before { content:""; position:absolute; inset:0; background-image:linear-gradient(#dbe6ee 1px,transparent 1px),linear-gradient(90deg,#dbe6ee 1px,transparent 1px); background-size:44px 44px; opacity:.65; }
.pin { position:absolute; width:18px; height:18px; padding:0; transform:translate(-50%,-50%); border-radius:50%; border:3px solid #fff; box-shadow:0 4px 10px rgba(0,0,0,.22); cursor:pointer; }
.pin.Normal { background:#16794c; }
.pin.Bajo { background:#d95642; }
.pin.Alto { background:#dd8a12; }
.pin.Sin-dato { background:#66788a; }
.pin:focus-visible { outline:2px solid #102a43; outline-offset:2px; }
.map-empty { position:absolute; inset:0; display:grid; place-items:center; margin:0; padding:16px; text-align:center; }
.point-detail { margin:12px 0 0; overflow-wrap:anywhere; }
.map-table { overflow-x:auto; }
.map-filters { display:flex; flex-wrap:wrap; gap:12px; align-items:end; margin-bottom:12px; }
.map-filters label { display:grid; gap:4px; min-width:0; max-width:100%; }
.map-filters input,.map-filters select { padding:8px; min-height:38px; max-width:100%; border:1px solid #d7e3ec; border-radius:6px; background:#fff; }
.map-filters button { cursor:pointer; }
.legend { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; color:#52606d; font-size:13px; }
.legend b { display:inline-block; width:10px; height:10px; border-radius:50%; margin-right:5px; }
.summary-list { display:grid; gap:8px; margin-top:10px; }
.summary-item { border:1px solid #e3ebf3; border-radius:8px; padding:10px; }
.summary-item strong { display:block; font-size:14px; }
.summary-item span { display:block; margin-top:5px; color:#6b7c93; font-size:12px; }
table { width:100%; border-collapse:collapse; background:#fff; border:1px solid #e3ebf3; margin-top:14px; }
th,td { padding:9px; border-bottom:1px solid #edf1f5; text-align:left; font-size:13px; }
th { background:#f7fafc; color:#627d98; font-size:11px; text-transform:uppercase; }
@media (max-width:1100px){ .map-grid.has-summary{grid-template-columns:minmax(0,1fr);} }
</style>
</head>
<body>
<?php require __DIR__ . '/includes/views/sidebar.php'; ?>
<div class="main">
    <section class="content">
        <div class="page-head">
            <div>
                <h1>Mapa operativo de monitoreo</h1>
                <p>Ubicaciones GPS sincronizadas desde la PWA móvil.</p>
            </div>
            <a class="button" href="<?= e(datass_home_route($user['rol'])) ?>">Volver</a>
        </div>

        <form class="map-filters" method="get">
            <label>Centro poblado
                <select name="centro">
                    <option value="">Todos</option>
                    <?php foreach ($centrosFiltro as $centro): ?>
                        <option value="<?= e($centro['id']) ?>"<?= (int) $centro['id'] === $filtros['centro'] ? ' selected' : '' ?>><?= e($centro['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Desde<input type="date" name="desde" value="<?= e($filtros['desde']) ?>"></label>
            <label>Hasta<input type="date" name="hasta" value="<?= e($filtros['hasta']) ?>"></label>
            <label>Estado de cloro
                <select name="estado">
                    <option value="">Todos</option>
                    <?php foreach ($estadosFiltro as $estado): ?>
                        <option<?= $estado === $filtros['estado'] ? ' selected' : '' ?>><?= e($estado) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="button" type="submit">Aplicar filtros</button>
            <a class="button" href="mapa_monitoreo.php">Limpiar</a>
        </form>
        <?php if ($errorFiltro): ?>
            <p role="alert"><?= e($errorFiltro) ?></p>
        <?php else: ?>
            <p><?= count($puntos) ?> de <?= $total ?> mediciones con GPS<?= $total > count($puntos) ? ' · Se muestran las 300 más recientes' : '' ?>.</p>
        <?php endif; ?>
        <div class="map-grid<?= $criticos ? ' has-summary' : '' ?>">
            <div class="map-card">
                <div class="map-stage">
                    <?php if (!$puntos): ?>
                        <p class="map-empty"><?= $errorFiltro ? 'Revisa el intervalo de fechas.' : 'No hay mediciones con GPS para estos filtros.' ?></p>
                    <?php endif; ?>
                    <?php foreach ($puntos as $p): ?>
                        <?php
                            $estadoClase = str_replace(' ', '-', $p['estado_cloro']);
                            $x = 50 + 100 * ((float) $p['longitud'] - $centerLon) * $longitudeScale / ($latitudeSpan * $stageRatio);
                            $y = 50 - 100 * ((float) $p['latitud'] - $centerLat) / $latitudeSpan;
                            $label = $p['centro_poblado'] . ' · ' . $p['ubicacion_punto'];
                            $cloro = $p['cloro_residual_mgL'] === null ? 'Sin dato' : $p['cloro_residual_mgL'] . ' mg/L';
                            $detail = $label . ' · ' . $cloro . ' · ' . $p['estado_cloro'] . ' · GPS: ' . $p['latitud'] . ', ' . $p['longitud'];
                        ?>
                        <button type="button" class="pin <?= e($estadoClase) ?>" aria-label="<?= e($label) ?>"
                            title="<?= e($detail) ?>" data-detail="<?= e($detail) ?>"
                            data-lat="<?= e($p['latitud']) ?>" data-lon="<?= e($p['longitud']) ?>"
                            style="left:<?= number_format($x, 2, '.', '') ?>%;top:<?= number_format($y, 2, '.', '') ?>%"></button>
                    <?php endforeach; ?>
                </div>
                <?php if ($puntos): ?><p class="point-detail" id="point-detail" aria-live="polite"></p><?php endif; ?>
                <div class="legend">
                    <span><b style="background:#16794c"></b>Normal</span>
                    <span><b style="background:#d95642"></b>Bajo</span>
                    <span><b style="background:#dd8a12"></b>Alto</span>
                    <span><b style="background:#66788a"></b>Sin dato</span>
                </div>
            </div>

            <?php if ($criticos): ?><aside class="side-card">
                <h2>Puntos críticos del ámbito</h2>
                <div class="summary-list">
                    <?php foreach (array_slice($criticos, 0, 8) as $item): ?>
                        <article class="summary-item">
                            <strong><?php echo e($item['centro_poblado']); ?></strong>
                            <span><?php echo e($item['alertas_pendientes']); ?> alertas pendientes · bajo: <?php echo e($item['cloro_bajo']); ?> · alto: <?php echo e($item['cloro_alto']); ?></span>
                            <span>Última ficha: <?php echo e($item['ultima_fecha']); ?> · promedio: <?php echo e(number_format((float) $item['promedio_cloro'], 2)); ?> mg/L</span>
                        </article>
                    <?php endforeach; ?>
                </div>
            </aside><?php endif; ?>
        </div>

        <div class="map-table"><table>
            <thead><tr><th>Centro</th><th>Punto</th><th>Fecha</th><th>Cloro</th><th>Estado</th><th>GPS</th><th>Precisión</th></tr></thead>
            <tbody>
            <?php if (!$puntos): ?><tr><td colspan="7">No hay mediciones con GPS sincronizadas.</td></tr><?php endif; ?>
            <?php foreach ($puntos as $p): ?>
                <tr>
                    <td><?php echo e($p['centro_poblado']); ?></td>
                    <td><?php echo e($p['ubicacion_punto']); ?></td>
                    <td><?php echo e($p['fecha_muestreo']); ?> <?php echo e($p['hora_muestreo']); ?></td>
                    <td><?php echo e($p['cloro_residual_mgL']); ?></td>
                    <td><?php echo e($p['estado_cloro']); ?></td>
                    <td><?php echo e($p['latitud']); ?>, <?php echo e($p['longitud']); ?></td>
                    <td><?php echo e($p['precision_gps']); ?> m</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
</div>
<script src="assets/proj4/proj4.js"></script>
<script src="assets/utm.js"></script>
<script>
const pointDetail = document.getElementById('point-detail');
document.querySelectorAll('.pin').forEach(pin => {
    pin.addEventListener('click', () => {
        const utm = locationUtm(Number(pin.dataset.lat), Number(pin.dataset.lon));
        pointDetail.textContent = pin.dataset.detail + ' · ' + (utm
            ? `UTM WGS 84: zona ${utm.zone}, hemisferio ${utm.south ? 'sur' : 'norte'}, Este ${Math.round(utm.east)} m, Norte ${Math.round(utm.north)} m`
            : 'UTM no disponible');
    });
});
</script>
</body>
</html>
