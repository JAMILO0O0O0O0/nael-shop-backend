<?php
// backend/api/upload_image.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/response.php';
cors();

// ---------- CONFIG ----------
const TOKEN_SECRET         = 'MAAZ_SECRET_CHANGE_ME';
const IMAGEKIT_PRIVATE_KEY = 'private_tp8iU8LmpcZt7D2BWRFHoiPX3wA='; // put in env for production
const IMAGEKIT_UPLOAD_URL  = 'https://upload.imagekit.io/api/v1/files/upload';
const IMAGEKIT_FOLDER      = '/nael-shop';
// ----------------------------

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

// --- Auth: same token logic as categories.php ---
$token = $_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '';
if (!admin_token_valid($token)) json_error('Unauthorized', 401);

// --- Validate uploaded file ---
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $errCode = $_FILES['file']['error'] ?? 'missing';
    json_error('No file uploaded (error=' . $errCode . ')', 400);
}

$file = $_FILES['file'];

if ($file['size'] > 512 * 1024) {
    json_error('Image too large (max 512 KB)', 400);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($file['tmp_name']);
$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
if (!isset($allowed[$mime])) {
    json_error('Only JPG or PNG allowed', 400);
}

// --- Upload to ImageKit via cURL ---
$originalName = $file['name'] ?? ('upload.' . $allowed[$mime]);
$safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
$fileName = 'product_' . time() . '_' . $safeName;

$postFields = [
    'file'              => new CURLFile($file['tmp_name'], $mime, $fileName),
    'fileName'          => $fileName,
    'useUniqueFileName' => 'true',
    'folder'            => IMAGEKIT_FOLDER,
];

$ch = curl_init(IMAGEKIT_UPLOAD_URL);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $postFields,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 60,
    CURLOPT_HTTPHEADER     => [
        'Authorization: Basic ' . base64_encode(IMAGEKIT_PRIVATE_KEY . ':'),
    ],
]);

$raw = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($raw === false) {
    json_error('ImageKit request failed: ' . $curlErr, 502);
}
if ($httpCode < 200 || $httpCode >= 300) {
    json_error('ImageKit error (' . $httpCode . '): ' . $raw, 502);
}

$data = json_decode($raw, true);
if (!is_array($data) || empty($data['url'])) {
    json_error('Invalid ImageKit response', 502);
}

json_out([
    'url'    => $data['url'],
    'fileId' => $data['fileId'] ?? '',
], 201);

// --- Same helper as categories.php ---
function admin_token_valid(string $token): bool {
    if ($token === '') return false;
    $decoded = base64_decode($token, true);
    if ($decoded === false) return false;
    $parts = explode('|', $decoded);
    if (count($parts) !== 4) return false;

    [$username, $expires, $tokenVersion, $sig] = $parts;
    if ((int)$expires < time()) return false;

    $expected = hash_hmac('sha256', $username . '|' . $expires . '|' . $tokenVersion, TOKEN_SECRET);
    if (!hash_equals($expected, $sig)) return false;

    // Check token_version still matches the DB (so password reset revokes old tokens)
    $pdo = db();
    $stmt = $pdo->prepare('SELECT token_version FROM admin_users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $dbVersion = $stmt->fetchColumn();
    if ($dbVersion === false) return false;
    return (int)$dbVersion === (int)$tokenVersion;
}