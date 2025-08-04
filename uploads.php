<?php
// File: uploads.php

require_once(__DIR__ . "/includes/inc-db-connection.php");
require_once(__DIR__ . "/includes/inc-functions.php");
session_start();

// Only allow uploads for logged-in users
if (!isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authenticated.']);
    exit;
}

// Must be a POST with a file
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No file uploaded.']);
    exit;
}

$file    = $_FILES['file'];
$ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['jpg','jpeg','png','gif','webp'];

if ($file['error'] !== UPLOAD_ERR_OK || !in_array($ext, $allowed)) {
    http_response_code(400);
    echo json_encode(['error' => 'Upload failed or file type not allowed.']);
    exit;
}

// Create date-based subdirectory: /uploads/YYYY/MM
$subdir    = date('Y/m');
$uploadDir = __DIR__ . '/uploads/' . $subdir;
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not create upload directory.']);
    exit;
}

$filename = uniqid() . '.' . $ext;
$dest     = $uploadDir . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest)) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not save file.']);
    exit;
}

// fullUrl() must include trailing slash, e.g. "https://your-domain.com/"
$url = fullUrl() . "uploads/{$subdir}/{$filename}";

header('Content-Type: application/json');
echo json_encode(['location' => $url]);