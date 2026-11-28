<?php

const API_TOKEN_HOURS = 8;
const API_MAX_EVIDENCE_BYTES = 10485760;

class ApiException extends RuntimeException {
    public int $status;

    public function __construct(string $message, int $status = 400) {
        parent::__construct($message);
        $this->status = $status;
    }
}

function api_json($payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_error(string $message, int $status = 400, array $extra = []): void {
    api_json(array_merge([
        'ok' => false,
        'error' => $message,
    ], $extra), $status);
}

function api_input(): array {
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $data = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            return $data;
        }
        api_error('JSON inválido.', 400);
    }

    return $_POST ?: [];
}

function api_payload_hash(array $payload): string {
    foreach ($payload as &$value) {
        if (is_array($value)) {
            $value = api_canonical_array($value);
        }
    }
    unset($value);
    ksort($payload);
    return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function api_canonical_array(array $value): array {
    foreach ($value as &$item) {
        if (is_array($item)) { $item = api_canonical_array($item); }
    }
    unset($item);
    if (!array_is_list($value)) { ksort($value); }
    return $value;
}

function api_null_string($value): ?string {
    $value = trim((string) ($value ?? ''));
    return $value === '' ? null : $value;
}

function api_decimal_or_null($value): ?string {
    if ($value === null || $value === '') {
        return null;
    }

    if (!is_scalar($value) || !is_numeric($value) || !is_finite((float) $value)) {
        throw new InvalidArgumentException('Valor numerico invalido.');
    }

    return (string) $value;
}

function api_valid_gps(?string $latitud, ?string $longitud): bool {
    if ($latitud === null && $longitud === null) {
        return true;
    }

    if ($latitud === null || $longitud === null) {
        return false;
    }

    $lat = (float) $latitud;
    $lon = (float) $longitud;
    return $lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180;
}

function api_route(): string {
    $route = $_SERVER['PATH_INFO'] ?? ($_GET['route'] ?? '');
    $route = trim((string) $route);
    if ($route === '') {
        return '/';
    }
    return '/' . trim($route, '/');
}

function api_bind(mysqli_stmt $stmt, string $types, array &$params): void {
    if ($types === '') {
        return;
    }

    $refs = [$types];
    foreach ($params as $key => &$value) {
        $refs[] = &$value;
    }
    call_user_func_array([$stmt, 'bind_param'], $refs);
}
