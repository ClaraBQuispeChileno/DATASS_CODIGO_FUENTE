<?php
$sidebarRole = $_SESSION['rol'] ?? '';
$sidebarLinks = match ($sidebarRole) {
    'Administrador' => [
        'dashboard.php' => 'Inicio',
        'crear_usuario.php' => 'Usuarios',
        'mantenimiento_centros.php' => 'Centros poblados',
        'mantenimiento_municipalidades.php' => 'Municipalidades',
        'mantenimiento_jass.php' => 'JASS',
        'mantenimiento_sistemas_agua.php' => 'Sistemas de agua',
        'mantenimiento_ficha.php' => 'Fichas de cloración',
        'gestionar_asistencia.php' => 'Gestionar asistencia',
        'Reportes.php' => 'Reportes',
        'mapa_monitoreo.php' => 'Mapa de monitoreo',
    ],
    'Técnico' => [
        'gestionar_asistencia.php' => 'Mis visitas',
        'mantenimiento_ficha.php' => 'Mis fichas',
        'mantenimiento_jass.php' => 'JASS',
        'mantenimiento_sistemas_agua.php' => 'Sistemas de agua',
        'mobile/index.html' => 'App móvil',
    ],
    'Usuario externo' => [
        'solicitar_asistencia.php' => 'Solicitar asistencia',
        'mantenimiento_ficha.php' => 'Mis fichas',
        'mantenimiento_jass.php' => 'JASS',
        'mantenimiento_sistemas_agua.php' => 'Sistemas de agua',
        'mobile/index.html' => 'App móvil',
    ],
    'Supervisor' => [
        'alertas.php' => 'Alertas',
        'mantenimiento_ficha.php' => 'Fichas de cloración',
        'mantenimiento_jass.php' => 'JASS',
        'mantenimiento_sistemas_agua.php' => 'Sistemas de agua',
        'Reportes.php' => 'Reportes',
        'mapa_monitoreo.php' => 'Mapa de monitoreo',
    ],
    default => [],
};
$sidebarCurrent = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<nav class="sidebar" aria-label="Menú principal">
    <div class="logo"><h2>DATASS</h2></div>
    <ul class="menu">
        <?php foreach ($sidebarLinks as $sidebarHref => $sidebarLabel): ?>
            <li><a href="<?= e($sidebarHref) ?>"<?= $sidebarCurrent === $sidebarHref ? ' class="active" aria-current="page"' : '' ?>><?= e($sidebarLabel) ?></a></li>
        <?php endforeach; ?>
        <li><a href="logout.php">Cerrar sesión</a></li>
    </ul>
</nav>
