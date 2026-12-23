<?php

declare(strict_types=1);
require __DIR__.'/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

try {
    $stmt = db()->query('SELECT code FROM codes ORDER BY code ASC');
    $codes = array_map(static fn ($row) => $row['code'], $stmt->fetchAll());
    echo json_encode(['codes' => $codes], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['codes' => [], 'error' => 'Database unavailable']);
}
