<?php
date_default_timezone_set('Asia/Colombo');
session_start();
require '../config/db.php';

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    exit;
}

$date = $_GET['date'] ?? date('Y-m-d');

$stmt = $pdo->prepare("
    SELECT sales.*, users.name AS cashier_name
    FROM sales
    JOIN users ON sales.cashier_id = users.id
    WHERE DATE(sales.created_at) = ?
    ORDER BY sales.created_at DESC
");
$stmt->execute([$date]);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalStmt = $pdo->prepare("
    SELECT COALESCE(SUM(total_amount), 0) AS total, COUNT(*) AS count
    FROM sales
    WHERE DATE(created_at) = ? AND status = 'completed'
");
$totalStmt->execute([$date]);
$totals = $totalStmt->fetch(PDO::FETCH_ASSOC);

$voidStmt = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE DATE(created_at) = ? AND status = 'voided'");
$voidStmt->execute([$date]);
$voidedCount = $voidStmt->fetchColumn();

$bestStmt = $pdo->prepare("
    SELECT products.name, SUM(sale_items.quantity) AS total_qty, SUM(sale_items.subtotal) AS total_revenue
    FROM sale_items
    JOIN sales ON sale_items.sale_id = sales.id
    JOIN products ON sale_items.product_id = products.id
    WHERE DATE(sales.created_at) = ? AND sales.status = 'completed'
    GROUP BY products.id, products.name
    ORDER BY total_qty DESC
    LIMIT 5
");
$bestStmt->execute([$date]);
$bestSellers = $bestStmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode([
    'sales' => $sales,
    'total_revenue' => $totals['total'],
    'total_transactions' => $totals['count'],
    'voided_count' => $voidedCount,
    'best_sellers' => $bestSellers
]);
?>