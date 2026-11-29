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
$id = (int)$data['id'];

if ($id === (int)$_SESSION['user']['id']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'You cannot delete your own account']);
    exit;
}

$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'User not found']);
    exit;
}

if ($user['role'] === 'admin') {
    $admins = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($admins <= 1) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Cannot delete the last admin']);
        exit;
    }
}

$check = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE cashier_id = ?");
$check->execute([$id]);
if ($check->fetchColumn() > 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Cannot delete: this user has sales history.']);
    exit;
}
$check = $pdo->prepare("SELECT COUNT(*) FROM stock_adjustments WHERE adjusted_by = ?");
$check->execute([$id]);
if ($check->fetchColumn() > 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Cannot delete: this user has stock adjustment history.']);
    exit;
}

$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$id]);

echo json_encode(['success' => true]);
?>