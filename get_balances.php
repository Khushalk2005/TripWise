<?php
/**
 * TripWise API - Get Balances (AJAX endpoint)
 * Returns balance calculation for all members of a trip
 */
require_once 'config.php';
require_once 'includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$trip_id = intval($_GET['trip_id'] ?? 0);
if (!$trip_id) {
    echo json_encode(['success' => false, 'message' => 'Trip ID required']);
    exit;
}

// Verify trip belongs to current user
$stmt = $pdo->prepare("SELECT id FROM trips WHERE id = ? AND user_id = ?");
$stmt->execute([$trip_id, $_SESSION['user_id']]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Trip not found']);
    exit;
}

// Get all members
$stmt = $pdo->prepare("SELECT id, member_name FROM trip_members WHERE trip_id = ? ORDER BY id");
$stmt->execute([$trip_id]);
$members = $stmt->fetchAll();

// Get total expenses
$stmt = $pdo->prepare("SELECT SUM(amount) as total FROM expenses WHERE trip_id = ?");
$stmt->execute([$trip_id]);
$total = floatval($stmt->fetch()['total'] ?? 0);
$share = count($members) > 0 ? $total / count($members) : 0;

// Get amount paid by each member
$balances = [];
foreach ($members as $member) {
    $stmt = $pdo->prepare("SELECT SUM(amount) as paid FROM expenses WHERE trip_id = ? AND paid_by = ?");
    $stmt->execute([$trip_id, $member['id']]);
    $paid = floatval($stmt->fetch()['paid'] ?? 0);
    $balances[] = [
        'member' => $member['member_name'],
        'amount' => $paid - $share,
        'paid' => $paid,
        'share' => $share
    ];
}

echo json_encode(['success' => true, 'balances' => $balances]);

