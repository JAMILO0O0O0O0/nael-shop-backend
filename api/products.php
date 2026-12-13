<?php
// api/products.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/response.php';
cors();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'GET') json_error('Method not allowed', 405);

$pdo = db();

$category = $_GET['category'] ?? '';
$search   = trim($_GET['q'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = min(100, max(1, (int)($_GET['per_page'] ?? 1000)));

$where = [];
$args  = [];

if ($category !== '' && $category !== 'all') {
    $where[] = 'p.category_id = ?';
    $args[]  = $category;
}

if ($search !== '') {
    // Match against name / description / properties / colors / price / stock
    $like = '%' . $search . '%';
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR p.properties LIKE ? OR p.colors LIKE ? OR CAST(p.price AS CHAR) LIKE ? OR CAST(p.syp_price AS CHAR) LIKE ? OR CAST(p.stock AS CHAR) LIKE ?)';
    array_push($args, $like, $like, $like, $like, $like, $like, $like);
}

$sql = 'SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY p.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$rows = $stmt->fetchAll();

// Transform DB row → frontend-friendly shape
$out = array_map(function ($r) {
    return [
        'id'          => $r['id'],
        'name'        => $r['name'],
        'category'    => $r['category_id'],
        'categoryName'=> $r['category_name'],
        'price'       => (float)$r['price'],
        'sypPrice'    => (float)$r['syp_price'],
        'stock'       => (int)$r['stock'],
        'properties'  => $r['properties'] === '' ? [] : explode(',', $r['properties']),
        'description' => $r['description'],
        'image'       => $r['image_url'],
        'icon'        => $r['icon'],
        'colors'      => $r['colors'] === '' ? [] : explode(',', $r['colors']),
        'date'        => $r['created_at'],
    ];
}, $rows);

json_out($out);