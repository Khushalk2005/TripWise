<?php
/**
 * TripWise API - Update Member Location
 * Receives lat/lng via POST AJAX and stores in database
 */
require_once '../config.php';
require_once '../includes/auth.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST allowed']);
    exit;
}

$trip_id = intval($_POST['trip_id'] ?? 0);
$member_name = trim($_POST['member_name'] ?? '');
$latitude = floatval($_POST['latitude'] ?? 0);
$longitude = floatval($_POST['longitude'] ?? 0);

if (!$trip_id || empty($member_name) || !$latitude || !$longitude) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Verify trip belongs to current user
$stmt = $pdo->prepare("SELECT id FROM trips WHERE id = ? AND user_id = ?");
$stmt->execute([$trip_id, $_SESSION['user_id']]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Trip not found']);
    exit;
}

// Insert or update location
$stmt = $pdo->prepare("INSERT INTO location_tracking (trip_id, member_name, latitude, longitude) 
    VALUES (?, ?, ?, ?) 
    ON DUPLICATE KEY UPDATE latitude = VALUES(latitude), longitude = VALUES(longitude), updated_at = CURRENT_TIMESTAMP");
$success = $stmt->execute([$trip_id, $member_name, $latitude, $longitude]);

echo json_encode(['success' => $success]);

