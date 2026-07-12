<?php
require_once __DIR__ . '/../src/bootstrap.php';

header('Content-Type: application/json');

try {
    db()->query('SELECT 1');
    echo json_encode(['status' => 'ok', 'database' => 'ok', 'app' => 'DevOps Helpdesk']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'database' => 'down']);
}
