<?php
// Receives one screenshot per request and stores it under its session token.
// POST: token=<16-64 chars [A-Za-z0-9_-]>, image=<file>

$token = $_POST['token'] ?? '';
if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $token)) {
    http_response_code(400);
    exit('bad token');
}

if (empty($_FILES['image']['tmp_name']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    exit('no image');
}

if (getimagesize($_FILES['image']['tmp_name']) === false) {
    http_response_code(400);
    exit('not an image');
}

$dir = __DIR__ . '/store';
if (!is_dir($dir)) {
    mkdir($dir, 0770, true);
}

$dest = $dir . '/' . $token . '.jpg';
if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
    http_response_code(500);
    exit('save failed');
}
chmod($dest, 0660);

$tsFile = $dir . '/' . $token . '.ts';
file_put_contents($tsFile, (string) time());
chmod($tsFile, 0660);

echo 'ok';
