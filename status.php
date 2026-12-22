<?php
header('Content-Type: application/json');

$token = $_GET['s'] ?? '';
if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $token)) {
    echo json_encode(['ts' => null]);
    exit;
}

$tsFile = __DIR__ . '/store/' . $token . '.ts';
echo json_encode([
    'ts' => is_file($tsFile) ? (int) file_get_contents($tsFile) : null,
]);
