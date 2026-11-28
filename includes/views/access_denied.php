<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso restringido | DATASS</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="access_denied.css">
</head>
<body class="access-denied">
    <header class="access-header">DATASS</header>
    <main class="access-content">
        <p class="access-code">Error 403</p>
        <h1>Acceso restringido</h1>
        <p>Tu perfil no tiene permiso para abrir esta sección.</p>
        <a class="access-return" href="<?= e($home) ?>">
            <?= $home === 'solicitar_asistencia.php' ? 'Volver a Solicitar Asistencia' : 'Volver al inicio' ?>
        </a>
    </main>
</body>
</html>
