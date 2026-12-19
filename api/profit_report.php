<?php
date_default_timezone_set('Asia/Colombo');
session_start();
require '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Admin access only']);
    exit;
}

$from = $_GET['from'] ?? date('Y-m-d');
$to = $_GET['to'] ?? date('Y-m-d');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid date range']);
    exit;
}
if ((strtotime($to) - strtotime($from)) / 86400 > 366) {
    http_response_code(400);
    echo json_encode(['error' => 'Please choose a range of 1 year or less']);
    exit;
}

// Revenue (after discount), transactions, discounts
$stmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount),0) AS revenue, COALESCE(SUM(discount_amount),0) AS discounts
                       FROM sales WHERE DATE(created_at) BETWEEN ? AND ? AND status = 'completed'");
$stmt->execute([$from, $to]);
$sum = $stmt->fetch(PDO::FETCH_ASSOC);

// Cost of goods sold
$stmt = $pdo->prepare("SELECT COALESCE(SUM(si.quantity * si.cost_price),0)
                       FROM sale_items si JOIN sales s ON si.sale_id = s.id
                       WHERE DATE(s.created_at) BETWEEN ? AND ? AND s.status = 'completed'");
$stmt->execute([$from, $to]);
$cost = (float)$stmt->fetchColumn();

$revenue = (float)$sum['revenue'];
$profit = $revenue - $cost;
$margin = $revenue > 0 ? round($profit / $revenue * 100, 1) : 0;

// Products sold with no cost price entered (profit would look too high)
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT si.product_id)
                       FROM sale_items si JOIN sales s ON si.sale_id = s.id
                       WHERE DATE(s.created_at) BETWEEN ? AND ? AND s.status = 'completed' AND si.cost_price = 0");
$stmt->execute([$from, $to]);
$missingCost = (int)$stmt->fetchColumn();

// Per day
$stmt = $pdo->prepare("SELECT DATE(created_at) AS day, SUM(total_amount) AS revenue
                       FROM sales WHERE DATE(created_at) BETWEEN ? AND ? AND status = 'completed'
                       GROUP BY DATE(created_at)");
$stmt->execute([$from, $to]);
$revByDay = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$stmt = $pdo->prepare("SELECT DATE(s.created_at) AS day, SUM(si.quantity * si.cost_price) AS cost
                       FROM sale_items si JOIN sales s ON si.sale_id = s.id
                       WHERE DATE(s.created_at) BETWEEN ? AND ? AND s.status = 'completed'
                       GROUP BY DATE(s.created_at)");
$stmt->execute([$from, $to]);
$costByDay = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$days = [];
$d = new DateTime($from);
$end = new DateTime($to);
while ($d <= $end) {
    $k = $d->format('Y-m-d');
    $r = (float)($revByDay[$k] ?? 0);
    $c = (float)($costByDay[$k] ?? 0);
    $days[] = ['day' => $k, 'revenue' => $r, 'cost' => $c, 'profit' => $r - $c];
    $d->modify('+1 day');
}

// Top products by profit (before bill-level discounts)
$stmt = $pdo->prepare("SELECT p.name, SUM(si.quantity) AS qty, SUM(si.subtotal) AS sales,
                              SUM(si.quantity * si.cost_price) AS cost,
                              SUM(si.subtotal - si.quantity * si.cost_price) AS profit
                       FROM sale_items si
                       JOIN sales s ON si.sale_id = s.id
                       JOIN products p ON si.product_id = p.id
                       WHERE DATE(s.created_at) BETWEEN ? AND ? AND s.status = 'completed'
                       GROUP BY p.id, p.name
                       ORDER BY profit DESC
                       LIMIT 10");
$stmt->execute([$from, $to]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'transactions' => (int)$sum['cnt'],
    'revenue' => $revenue,
    'discounts' => (float)$sum['discounts'],
    'cost' => $cost,
    'profit' => $profit,
    'margin' => $margin,
    'missing_cost' => $missingCost,
    'days' => $days,
    'products' => $products
]);
?>