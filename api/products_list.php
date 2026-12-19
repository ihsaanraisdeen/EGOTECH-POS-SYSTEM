<?php
session_start();
require '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    exit;
}

$q = trim($_GET['q'] ?? '');
$category = $_GET['category_id'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where = [];
$params = [];

if ($q !== '') {
    $where[] = "(p.name LIKE ? OR p.barcode LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($category === 'none') {
    $where[] = "p.category_id IS NULL";
} elseif ($category !== '') {
    $where[] = "p.category_id = ?";
    $params[] = (int)$category;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// How many products match? (needed to know the number of pages)
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

// $perPage and $offset are plain integers we calculated ourselves, so they are safe to put in the SQL
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    $whereSql
    ORDER BY p.name
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);

echo json_encode([
    'products' => $stmt->fetchAll(PDO::FETCH_ASSOC),
    'total' => $total,
    'page' => $page,
    'pages' => $pages
]);
?>