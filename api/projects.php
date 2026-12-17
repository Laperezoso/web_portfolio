<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed. Use GET.']);
    exit;
}

require_once __DIR__ . '/../cms/helpers.php';

$data = load_portfolio();
$projects = $data['projects'] ?? [];

echo json_encode([
    'ok' => true,
    'count' => count($projects),
    'projects' => $projects,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
