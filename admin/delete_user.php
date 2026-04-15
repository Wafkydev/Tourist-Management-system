<?php
session_start();
require_once '../config/database.php';
require_once '../includes/helpers.php';

require_admin_role();
require_post();
verify_csrf();

$userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;

if ($userId <= 0) {
    http_response_code(400);
    exit('Invalid user ID');
}

try {
    $pdo = getPDO();

    // Verify user exists and is not admin
    $checkStmt = $pdo->prepare('SELECT role FROM users WHERE id = :id');
    $checkStmt->execute([':id' => $userId]);
    $user = $checkStmt->fetch();

    if (!$user) {
        http_response_code(404);
        exit('User not found');
    }

    if ($user['role'] === 'admin') {
        http_response_code(403);
        exit('Cannot delete admin users');
    }

    // Delete user (cascade will delete bookings and payment_receipts)
    $deleteStmt = $pdo->prepare('DELETE FROM users WHERE id = :id AND role != :admin_role');
    $deleteStmt->execute([':id' => $userId, ':admin_role' => 'admin']);

    header('Location: users.php?success=User+deleted');
    exit;
} catch (Exception $e) {
    http_response_code(500);
    exit('Database error: ' . $e->getMessage());
}
