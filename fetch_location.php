<?php
/**
 * TripWise API - Fetch All Member Locations
 * Returns JSON array of all member locations for a trip
 */
require_once '../config.php';
require_once '../includes/auth.php';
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

// Fetch all locations for this trip
$stmt = $pdo->prepare("SELECT member_name, latitude, longitude, updated_at FROM location_tracking WHERE trip_id = ? ORDER BY updated_at DESC");
$stmt->execute([$trip_id]);
$locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success' => true, 'locations' => $locations]);

