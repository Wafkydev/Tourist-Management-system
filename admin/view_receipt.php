<?php
session_start();
require_once '../config/database.php';
require_once '../includes/helpers.php';

require_admin_role();

$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if ($bookingId <= 0) {
    http_response_code(400);
    exit('Invalid booking ID');
}

try {
    $pdo = getPDO();

    // Get receipt path
    $stmt = $pdo->prepare('SELECT payment_receipt_path FROM bookings WHERE id = :id');
    $stmt->execute([':id' => $bookingId]);
    $booking = $stmt->fetch();

    if (!$booking || empty($booking['payment_receipt_path'])) {
        http_response_code(404);
        exit('Receipt not found');
    }

    $filePath = UPLOAD_DIR . $booking['payment_receipt_path'];

    // Security: prevent directory traversal
    $realPath = realpath($filePath);
    if ($realPath === false || strpos($realPath, realpath(UPLOAD_DIR)) !== 0) {
        http_response_code(403);
        exit('Access denied');
    }

    if (!file_exists($filePath)) {
        http_response_code(404);
        exit('File not found');
    }

    // Determine MIME type
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    $mimeTypes = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    $mimeType = $mimeTypes[$ext] ?? 'application/octet-stream';

    // Send file
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($filePath));
    header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
    readfile($filePath);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    exit('Error: ' . $e->getMessage());
}
