<?php
// index.php
header('Content-Type: application/json');
echo json_encode([
    'ok' => true,
    'service' => 'MAAZ Shop API',
    'endpoints' => [
        'GET  /api/categories.php',
        'POST /api/categories.php        (X-Admin-Token)',
        'GET  /api/products.php?category=&q=&page=&per_page=',
        'POST /api/product_create.php    (X-Admin-Token)',
        'POST /api/auth.php',
    ]
]);