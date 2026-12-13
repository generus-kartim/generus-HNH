<?php
/**
 * File: deploy-hook.php
 * Deskripsi: Endpoint webhook untuk auto-deploy dari GitHub Actions.
 * Dipanggil via HTTPS POST dengan header X-Deploy-Token yang cocok,
 * lalu menjalankan 'git pull' di folder ini.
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

chdir(__DIR__);

$output = [];
$returnCode = 0;

exec('git pull origin master 2>&1', $output, $returnCode);

if ($returnCode !== 0) {
    http_response_code(500);
    echo "Deploy failed:\n" . implode("\n", $output);
    exit;
}

echo "Deploy success:\n" . implode("\n", $output);
