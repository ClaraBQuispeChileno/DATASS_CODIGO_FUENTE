<?php
session_start();
require 'conexion.php';
require 'includes/helpers.php';
require_login();
$path = datass_find_evidence($conn, datass_session_user(), (int) ($_GET['ficha'] ?? 0), (string) ($_GET['archivo'] ?? ''));
if (!$path) {
    http_response_code(404);
    exit('Evidencia no disponible.');
}
datass_send_evidence($path);
