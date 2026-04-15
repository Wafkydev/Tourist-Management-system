<?php
session_start();
require_once '../config/database.php';
require_once '../includes/helpers.php';

require_admin_role();

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$bookingId = isset($data['booking_id']) ? (int)$data['booking_id'] : 0;
$newStatus = isset($data['status']) ? strtolower($data['status']) : '';

if ($bookingId <= 0 || empty($newStatus)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID or status']);
    exit;
}

try {
    $pdo = getPDO();

    // Get current status
    $stmt = $pdo->prepare('SELECT status FROM bookings WHERE id = :id');
    $stmt->execute([':id' => $bookingId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
        exit;
    }

    // Check if transition is valid
    if (!can_transition_status($booking['status'], $newStatus)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid status transition']);
        exit;
    }

    // Update status
    $updateStmt = $pdo->prepare('UPDATE bookings SET status = :status WHERE id = :id');
    $updateStmt->execute([':status' => $newStatus, ':id' => $bookingId]);

    echo json_encode(['success' => true, 'message' => 'Status updated']);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}
