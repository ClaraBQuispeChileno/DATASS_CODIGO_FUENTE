<?php
$production = getenv('DATASS_ENV') === 'production';
$host = getenv('DATASS_DB_HOST');
$usuario = getenv('DATASS_DB_USER');
$password = getenv('DATASS_DB_PASSWORD');
$base_de_datos = getenv('DATASS_DB_NAME');
$port = getenv('DATASS_DB_PORT');

try {
    if ($production && (!$host || !$usuario || !$base_de_datos || !$password || strtolower($usuario) === 'root')) {
        throw new RuntimeException('Configuracion de base de datos de produccion incompleta.');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli($host ?: 'localhost', $usuario ?: 'root', $password !== false ? $password : '',
        $base_de_datos ?: 'sgmcr', $port ? (int) $port : (int) ini_get('mysqli.default_port'));
    $conn->set_charset('utf8mb4');
} catch (RuntimeException $error) {
    error_log('DATASS: no se pudo conectar a MySQL (' . $error->getCode() . ').');
    if (PHP_SAPI !== 'cli') { http_response_code(503); }
    echo 'Base de datos no disponible.';
    exit(1);
}
