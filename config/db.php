<?php
// config/db.php
// Update these credentials with the ones InfinityFree gives you.

// define('DB_HOST', 'sqlXXX.infinityfree.com'); // e.g. sql123.infinityfree.com
// define('DB_NAME', 'if0_XXXXXXX_maaz');        // e.g. if0_12345678_maaz
// define('DB_USER', 'if0_XXXXXXX');             // e.g. if0_12345678
// define('DB_PASS', 'YOUR_MYSQL_PASSWORD');     // the password you set


//------------------------------------------------------------------------------
//------------------------------------------------------------------------------
//This connections is working successfully for infinity_free
//------------------------------------------------------------------------------
//------------------------------------------------------------------------------
define('DB_HOST', 'sql307.infinityfree.com'); // e.g. sql123.infinityfree.com
define('DB_NAME', 'if0_43259885_nael_store_db');        // e.g. if0_12345678_maaz
define('DB_USER', 'if0_43259885');             // e.g. if0_12345678
define('DB_PASS', 'xP3xdGFRW8FT');     // the password you set
//------------------------------------------------------------------------------
//------------------------------------------------------------------------------

// define('DB_HOST', 'localhost'); // note: without port wamp
// define('DB_NAME', 'if0_43259885_nael_store_db');
// define('DB_USER', 'root');
// define('DB_PASS', '');

function db() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'DB connection failed']);
            exit;
        }
    }
    return $pdo;
}
