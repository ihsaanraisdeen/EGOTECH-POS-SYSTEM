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
$name = trim($data['name'] ?? '');
$role = $data['role'] ?? '';
$password = $data['password'] ?? '';

if ($name === '' || !in_array($role, ['admin', 'cashier'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Name and a valid role are required']);
    exit;
}

if ($password !== '' && strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Password must be at least 6 characters']);
    exit;
}

$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$id]);
$current = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$current) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'User not found']);
    exit;
}

if ($current['role'] === 'admin' && $role !== 'admin') {
    $admins = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($admins <= 1) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Cannot remove the last admin']);
        exit;
    }
}

if ($password !== '') {
    $stmt = $pdo->prepare("UPDATE users SET name = ?, role = ?, password_hash = ? WHERE id = ?");
    $stmt->execute([$name, $role, password_hash($password, PASSWORD_DEFAULT), $id]);
} else {
    $stmt = $pdo->prepare("UPDATE users SET name = ?, role = ? WHERE id = ?");
    $stmt->execute([$name, $role, $id]);
}

if ($id === (int)$_SESSION['user']['id']) {
    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['role'] = $role;
}

echo json_encode(['success' => true]);
?>