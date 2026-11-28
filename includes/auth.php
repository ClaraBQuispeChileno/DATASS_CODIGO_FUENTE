<?php

const ROLES_ASIGNABLES = ['Administrador', 'Técnico', 'Usuario externo', 'Supervisor'];

function require_login() {
    if (!isset($_SESSION['id'])) {
        header("Location: login.php");
        exit();
    }
    global $conn;
    if (!isset($conn)) { require __DIR__ . '/../conexion.php'; }
    $id = (int) $_SESSION['id'];
    $stmt = $conn->prepare('SELECT u.nombre, u.municipalidad_id, r.nombre_rol FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.id = ? AND u.estado = 1');
    $stmt->execute([$id]);
    $user = $stmt->get_result()->fetch_assoc();
    if (!$user || !in_array($user['nombre_rol'], ROLES_ASIGNABLES, true) || !has_role($user['nombre_rol'])) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit;
    }
    $_SESSION['nombre'] = $user['nombre'];
    $_SESSION['municipalidad_id'] = $user['municipalidad_id'];
}

function datass_session_user(): array {
    return ['id' => (int) $_SESSION['id'], 'rol' => $_SESSION['rol'], 'municipalidad_id' => current_municipalidad_id()];
}

function require_admin() {
    require_login();

    if (($_SESSION['rol'] ?? '') !== 'Administrador') {
        access_denied();
    }
}

function has_role($role) {
    return ($_SESSION['rol'] ?? '') === $role;
}

function has_any_role($roles) {
    return in_array($_SESSION['rol'] ?? '', $roles, true);
}



function current_municipalidad_id() {
    $municipalidadId = (int) ($_SESSION['municipalidad_id'] ?? 0);
    return $municipalidadId > 0 ? $municipalidadId : null;
}



function require_any_role($roles) {
    require_login();

    if (!has_any_role($roles)) {
        access_denied();
    }
}

function datass_home_route(string $role): string {
    return match ($role) {
        'Supervisor' => 'alertas.php',
        'Técnico' => 'gestionar_asistencia.php',
        'Usuario externo' => 'solicitar_asistencia.php',
        'Administrador' => 'dashboard.php',
        default => 'login.php',
    };
}

function access_denied(): void {
    http_response_code(403);
    header('Cache-Control: no-store');
    $home = datass_home_route($_SESSION['rol'] ?? '');
    require __DIR__ . '/views/access_denied.php';
    exit;
}
