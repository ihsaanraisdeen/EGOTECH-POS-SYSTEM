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
$sale_id = (int)($data['sale_id'] ?? 0);
$reason = trim($data['reason'] ?? '');

if ($sale_id <= 0 || $reason === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Sale and a reason are required']);
    exit;
}

try {
    $pdo->beginTransaction();

    // FOR UPDATE locks this row so the same sale can't be voided twice at once
    $stmt = $pdo->prepare("SELECT status FROM sales WHERE id = ? FOR UPDATE");
    $stmt->execute([$sale_id]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sale) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Sale not found']);
        exit;
    }

    if ($sale['status'] === 'voided') {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'This sale is already voided']);
        exit;
    }

    // Put the stock back
    $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM sale_items WHERE sale_id = ?");
    $itemsStmt->execute([$sale_id]);

    foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $upd = $pdo->prepare("UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?");
        $upd->execute([$item['quantity'], $item['product_id']]);
    }

    // Mark the sale as voided
    $stmt = $pdo->prepare("UPDATE sales SET status = 'voided', voided_at = NOW(), voided_by = ?, void_reason = ? WHERE id = ?");
    $stmt->execute([$_SESSION['user']['id'], $reason, $sale_id]);

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>