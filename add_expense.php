<?php
/**
 * TripWise API - Add Expense (AJAX endpoint)
 */
require_once 'config.php';
require_once 'includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST required']);
    exit;
}

$trip_id = intval($_POST['trip_id'] ?? 0);
$description = trim($_POST['title'] ?? '');
$amount = floatval($_POST['amount'] ?? 0);
$paid_by = intval($_POST['paid_by-member_id'] ?? 0);

if (!$trip_id || empty($description) || $amount <= 0 || !$paid_by) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

// Verify trip belongs to current user
$stmt = $pdo->prepare("SELECT id FROM trips WHERE id = ? AND user_id = ?");
$stmt->execute([$trip_id, $_SESSION['user_id']]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Trip not found']);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO expenses (trip_id, title, amount, paid_by_member_id) VALUES (?, ?, ?, ?)");
$success = $stmt->execute([$trip_id, $description, $amount, $paid_by]);

echo json_encode(['success' => $success]);

