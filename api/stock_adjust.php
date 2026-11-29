<?php
session_start();
require '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Admin access only']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$product_id = (int)($data['product_id'] ?? 0);
$direction = $data['direction'] ?? '';
$qty = (int)($data['quantity'] ?? 0);
$reason = $data['reason'] ?? '';
$note = trim($data['note'] ?? '');

$allowedReasons = ['New delivery', 'Damaged', 'Expired', 'Stock count correction', 'Returned to supplier', 'Other'];

if ($product_id <= 0 || !in_array($direction, ['add', 'remove']) || $qty <= 0 || !in_array($reason, $allowedReasons)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Please choose a product, direction, a quantity above 0, and a reason']);
    exit;
}

if ($reason === 'Other' && $note === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Please add a note when the reason is "Other"']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Lock the product row so two adjustments can't clash
    $stmt = $pdo->prepare("SELECT name, stock_qty FROM products WHERE id = ? FOR UPDATE");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Product not found']);
        exit;
    }

    $before = (int)$product['stock_qty'];
    $change = ($direction === 'add') ? $qty : -$qty;
    $after = $before + $change;

    if ($after < 0) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Cannot remove ' . $qty . ': only ' . $before . ' in stock']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE products SET stock_qty = ? WHERE id = ?");
    $stmt->execute([$after, $product_id]);

    $stmt = $pdo->prepare("INSERT INTO stock_adjustments (product_id, change_qty, qty_before, qty_after, reason, note, adjusted_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$product_id, $change, $before, $after, $reason, $note ?: null, $_SESSION['user']['id']]);

    $pdo->commit();
    echo json_encode(['success' => true, 'qty_after' => $after]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>