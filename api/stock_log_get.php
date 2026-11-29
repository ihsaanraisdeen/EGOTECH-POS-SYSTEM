<?php
session_start();
require '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Admin access only']);
    exit;
}

$stmt = $pdo->query("
    SELECT a.*, p.name AS product_name, u.name AS user_name
    FROM stock_adjustments a
    JOIN products p ON a.product_id = p.id
    JOIN users u ON a.adjusted_by = u.id
    ORDER BY a.created_at DESC, a.id DESC
    LIMIT 100
");

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>