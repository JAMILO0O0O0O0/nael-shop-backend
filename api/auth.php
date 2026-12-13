<?php
// backend/api/auth.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/response.php';
cors();

const TOKEN_SECRET = 'MAAZ_SECRET_CHANGE_ME'; // keep in sync with categories.php / upload_image.php
const TOKEN_TTL    = 60 * 60 * 8;              // 8 hours

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = db();

if ($method !== 'POST') {
    json_error('Method not allowed', 405);
}

$body   = read_json_body();
$action = trim($body['action'] ?? 'login');

// ============================================================
// LOGIN
// ============================================================
if ($action === '' || $action === 'login') {
    $username = trim($body['username'] ?? '');
    $password = (string)($body['password'] ?? '');

    if ($username === '' || $password === '') {
        json_error('Username and password are required', 400);
    }

    $stmt = $pdo->prepare(
        'SELECT id, username, password_hash, token_version
           FROM admin_users
          WHERE username = ?
          LIMIT 1'
    );
    $stmt->execute([$username]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($password, $row['password_hash'])) {
        json_error('Invalid credentials', 401);
    }

    $token = issue_admin_token($row['username'], (int)$row['token_version']);

    json_out([
        'token'    => $token,
        'username' => $row['username'],
        'expires'  => time() + TOKEN_TTL,
    ]);
}

// ============================================================
// RESET CREDENTIALS (change username and/or password)
// ============================================================
if ($action === 'reset-credentials') {
    $token = $_SERVER['HTTP_X_ADMIN_TOKEN'] ?? '';
    $claims = verify_admin_token($token);
    if ($claims === null) {
        json_error('Unauthorized', 401);
    }

    $currentPassword = (string)($body['currentPassword'] ?? '');
    $newUsername     = trim($body['newUsername'] ?? '');
    $newPassword     = (string)($body['newPassword'] ?? '');

    if ($currentPassword === '') {
        json_error('Current password is required', 400);
    }
    if ($newUsername === '' || $newPassword === '') {
        json_error('New username and new password are required', 400);
    }
    if (mb_strlen($newUsername) < 3 || mb_strlen($newUsername) > 50) {
        json_error('Username must be between 3 and 50 characters', 400);
    }
    if (!preg_match('/^[A-Za-z0-9_.-]+$/', $newUsername)) {
        json_error('Username may only contain letters, digits, _ . -', 400);
    }
    if (mb_strlen($newPassword) < 8) {
        json_error('Password must be at least 8 characters', 400);
    }

    $stmt = $pdo->prepare(
        'SELECT id, username, password_hash, token_version
           FROM admin_users
          WHERE username = ?
          LIMIT 1'
    );
    $stmt->execute([$claims['username']]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
        json_error('Current password is incorrect', 401);
    }

    // Ensure new username isn't taken by another row
    if ($newUsername !== $row['username']) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE username = ? AND id <> ?');
        $chk->execute([$newUsername, $row['id']]);
        if ((int)$chk->fetchColumn() > 0) {
            json_error('That username is already taken', 409);
        }
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $newVersion = (int)$row['token_version'] + 1; // invalidates all old tokens

    $upd = $pdo->prepare(
        'UPDATE admin_users
            SET username = ?, password_hash = ?, token_version = ?
          WHERE id = ?'
    );
    $upd->execute([$newUsername, $newHash, $newVersion, $row['id']]);

    // Issue a fresh token for the new identity so the caller can continue
    $freshToken = issue_admin_token($newUsername, $newVersion);

    json_out([
        'reset'    => true,
        'token'    => $freshToken,
        'username' => $newUsername,
        'expires'  => time() + TOKEN_TTL,
    ]);
}

json_error('Unknown action', 400);

// ------------------------------------------------------------
// Token helpers
// ------------------------------------------------------------

function issue_admin_token(string $username, int $tokenVersion): string {
    $expires = time() + TOKEN_TTL;
    $payload = $username . '|' . $expires . '|' . $tokenVersion;
    $sig     = hash_hmac('sha256', $payload, TOKEN_SECRET);
    return base64_encode($payload . '|' . $sig);
}

/**
 * @return array{username:string,expires:int,tokenVersion:int}|null
 */
function verify_admin_token(string $token): ?array {
    if ($token === '') return null;
    $decoded = base64_decode($token, true);
    if ($decoded === false) return null;
    $parts = explode('|', $decoded);
    if (count($parts) !== 4) return null;

    [$username, $expires, $tokenVersion, $sig] = $parts;
    if ((int)$expires < time()) return null;

    $expected = hash_hmac('sha256', $username . '|' . $expires . '|' . $tokenVersion, TOKEN_SECRET);
    if (!hash_equals($expected, $sig)) return null;

    return [
        'username'     => $username,
        'expires'      => (int)$expires,
        'tokenVersion' => (int)$tokenVersion,
    ];
}