<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/helpers.php';

require_admin_role();

header('Content-Type: application/json');

$searchTerm = isset($_GET['q']) ? sanitize_input($_GET['q']) : '';

if (empty($searchTerm) || strlen($searchTerm) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

try {
    $pdo = getPDO();

    // Search bookings by customer name
    $stmt = $pdo->prepare('
        SELECT b.id, u.fullname, b.booking_date, b.destination, b.total_price, b.status
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        WHERE u.fullname LIKE :search
        ORDER BY b.created_at DESC
        LIMIT 10
    ');

    $stmt->execute([':search' => '%' . $searchTerm . '%']);
    $results = $stmt->fetchAll();

    echo json_encode([
        'results' => array_map(function ($row) {
            return [
                'id' => $row['id'],
                'customer' => $row['fullname'],
                'date' => $row['booking_date'],
                'destination' => $row['destination'],
                'price' => 'RM ' . number_format((float)$row['total_price'], 2),
                'status' => $row['status']
            ];
        }, $results)
    ]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['results' => [], 'error' => $e->getMessage()]);
    exit;
}
