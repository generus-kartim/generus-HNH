<?php
/**
 * File: deploy-hook.php
 * Deskripsi: Endpoint webhook untuk auto-deploy dari GitHub Actions.
 * Menerima file zip hasil 'git archive' via HTTPS POST, lalu
 * mengekstraknya untuk menimpa file di folder ini.
 * Tidak menggunakan exec()/shell_exec() agar aman di shared hosting
 * yang membatasi fungsi shell.
 */

header('Content-Type: text/plain');

require __DIR__ . '/config/deploy_secret.php';

$receivedToken = $_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '';

if (!hash_equals(DEPLOY_SECRET_TOKEN, $receivedToken)) {
    http_response_code(403);
    echo "Forbidden: invalid token\n";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Method not allowed\n";
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo "No file uploaded or upload error (code: " . ($_FILES['file']['error'] ?? 'none') . ")\n";
    exit;
}

$zip = new ZipArchive();
if ($zip->open($_FILES['file']['tmp_name']) !== true) {
    http_response_code(500);
    echo "Failed to open uploaded archive\n";
    exit;
}

$extracted = $zip->extractTo(__DIR__);
$zip->close();

if (!$extracted) {
    http_response_code(500);
    echo "Failed to extract archive\n";
    exit;
}

echo "Deploy success: files extracted\n";
