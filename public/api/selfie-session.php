<?php
// Production twin of src/app/api/selfie-session/** (which only runs under
// `next dev` / a Node server). The static export on shared hosting has no
// Node, so the QR phone hand-off is served by this script instead.
// .htaccess maps:
//   POST /api/selfie-session            -> create a session
//   GET|PUT /api/selfie-session/{token} -> poll / upload (token in ?token=)

declare(strict_types=1);

header('Content-Type: application/json');
header('Cache-Control: no-store');

const TTL = 600;          // 10 minutes
const MAX_LEN = 1500000;  // ~1.1MB of JPEG

$dir = sys_get_temp_dir() . '/ceylon-selfie-sessions';
if (!is_dir($dir)) {
    @mkdir($dir, 0700, true);
}

function respond(array $body, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($body);
    exit;
}

// Drop expired sessions.
foreach (glob($dir . '/*.json') ?: [] as $f) {
    if (time() - (int) @filemtime($f) > TTL) {
        @unlink($f);
    }
}

$method = $_SERVER['REQUEST_METHOD'];
$token = $_GET['token'] ?? null;

if ($token === null) {
    if ($method !== 'POST') {
        respond(['error' => 'Method not allowed'], 405);
    }
    $token = bin2hex(random_bytes(16));
    file_put_contents("$dir/$token.json", json_encode(['image' => null]), LOCK_EX);
    respond(['token' => $token]);
}

if (!preg_match('/^[a-f0-9]{32}$/', $token) || !is_file("$dir/$token.json")) {
    respond(['status' => 'expired'], 404);
}
$path = "$dir/$token.json";
$session = json_decode((string) file_get_contents($path), true) ?: ['image' => null];

if ($method === 'GET') {
    respond($session['image'] ? ['status' => 'done', 'image' => $session['image']] : ['status' => 'waiting']);
}

if ($method === 'PUT') {
    $body = json_decode((string) file_get_contents('php://input'), true);
    $image = is_array($body) ? ($body['image'] ?? null) : null;
    if (!is_string($image) || strlen($image) > MAX_LEN || !preg_match('#^data:image/jpeg;base64,[A-Za-z0-9+/=]+$#', $image)) {
        respond(['error' => 'Invalid image'], 400);
    }
    if ($session['image']) {
        respond(['error' => 'Session expired or already used'], 409);
    }
    file_put_contents($path, json_encode(['image' => $image]), LOCK_EX);
    respond(['ok' => true]);
}

respond(['error' => 'Method not allowed'], 405);
