<?php
// api/product_update.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/response.php';
cors();

const TOKEN_SECRET = 'MAAZ_SECRET_CHANGE_ME'; // <-- Moved here

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PUT') json_error('Method not allowed', 405);

//$headers = getallheaders();
//$token = $headers['X-Admin-Token'] ?? ($_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '');
$token = $_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '';
if (!admin_token_valid($token)) json_error('Unauthorized', 401);

$body = read_json_body();

$id          = trim($body['id'] ?? '');
$name        = trim($body['name'] ?? '');
$categoryId  = trim($body['category'] ?? '');
$price       = isset($body['price']) ? (float)$body['price'] : null;
$sypPrice    = isset($body['sypPrice']) ? (float)$body['sypPrice'] : null;
$stock       = isset($body['stock']) ? (int)$body['stock'] : null;
$properties  = $body['properties'] ?? [];
$description = trim($body['description'] ?? '');
$imageUrl    = trim($body['imageUrl'] ?? '');
$colors      = $body['colors'] ?? [];

$deleteOldImage   = !empty($body['deleteOldImage']);
$newImageFileId   = trim($body['newImageFileId'] ?? '');

if ($id === '' || $name === '' || $categoryId === '' || $price === null || $sypPrice === null || $stock === null) {
    json_error('id, name, category, price, sypPrice and stock are required');
}
if (!is_array($properties)) $properties = [];
if (!is_array($colors)) $colors = [];

$pdo = db();

$stmt = $pdo->prepare('SELECT id, image_url FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$existing = $stmt->fetch();
if (!$existing) json_error('Product not found', 404);

$oldImageUrl = $existing['image_url'];

$stmt = $pdo->prepare(
    'UPDATE products
     SET name = ?, category_id = ?, price = ?, syp_price = ?, stock = ?,
         properties = ?, description = ?, image_url = ?, colors = ?
     WHERE id = ?'
);
$stmt->execute([
    $name,
    $categoryId,
    $price,
    $sypPrice,
    $stock,
    implode(',', array_map('trim', $properties)),
    $description,
    $imageUrl,
    implode(',', array_map('trim', $colors)),
    $id
]);

if ($deleteOldImage && $newImageFileId !== '' && $oldImageUrl !== '' && $oldImageUrl !== $imageUrl) {
    $oldFileId = extract_file_id_from_url($oldImageUrl);
    if ($oldFileId !== '') {
        imagekit_delete_file($oldFileId);
    }
}

json_out([
    'id'          => $id,
    'name'        => $name,
    'category'    => $categoryId,
    'price'       => $price,
    'sypPrice'    => $sypPrice,
    'stock'       => $stock,
    'properties'  => $properties,
    'description' => $description,
    'image'       => $imageUrl,
    'icon'        => 'fa-box',
    'colors'      => $colors,
    'date'        => date('Y-m-d H:i:s'),
], 200);

// --- helpers ---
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

function extract_file_id_from_url(string $url): string {
    // ImageKit URLs look like:
    // https://ik.imagekit.io/<endpoint>/<folder>/<filename>_<fileId>.<ext>
    // fileId is the trailing token before the extension, after the last underscore.
    $path = parse_url($url, PHP_URL_PATH);
    if (!$path) return '';
    $base = basename($path);
    if ($base === '') return '';
    $nameWithoutExt = preg_replace('/\.[a-zA-Z0-9]+$/', '', $base);
    $underscorePos = strrpos($nameWithoutExt, '_');
    if ($underscorePos === false) return '';
    return substr($nameWithoutExt, $underscorePos + 1);
}

function imagekit_delete_file(string $fileId): void {
    $privateKey = 'private_tp8iU8LmpcZt7D2BWRFHoiPX3wA=';
    $url = 'https://api.imagekit.io/v1/files/' . rawurlencode($fileId);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, $privateKey . ':');
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_exec($ch);
    curl_close($ch);
}