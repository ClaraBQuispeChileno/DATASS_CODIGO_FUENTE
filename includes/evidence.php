<?php

function datass_evidence_url(int $ficha, string $archivo): string {
    return 'evidencia.php?' . http_build_query(['ficha' => $ficha, 'archivo' => $archivo]);
}

function datass_find_evidence(mysqli $conn, array $user, int $id, string $archivo): ?string {
    if (!preg_match('/^[a-zA-Z0-9_.-]+$/D', $archivo) || in_array($archivo, ['.', '..'], true)) { return null; }
    $params = [$archivo, $id, $archivo];
    $scope = datass_ficha_scope_sql($user, $params);
    $stmt = $conn->prepare("SELECT a.id AS adjunto FROM ficha_tecnica f
        LEFT JOIN ficha_adjuntos a ON a.ficha_id = f.id AND a.archivo = ?
        WHERE f.id = ? AND (a.id IS NOT NULL OR f.pdf_archivo = ?) AND $scope LIMIT 1");
    $stmt->execute($params);
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) { return null; }
    $root = dirname(__DIR__) . '/uploads/fichas/';
    foreach ([$root . 'adjuntos/', $root] as $folder) {
        if ($row['adjunto'] !== null && $folder === $root) { break; }
        $path = realpath($folder . $archivo);
        if ($path && dirname($path) === realpath($folder) && is_file($path)) { return $path; }
    }
    return null;
}

function datass_send_evidence(string $path): void {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($path) . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}
