<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();
require_post();
verify_csrf();

$user = $_SESSION['user'];
$id = (int) sanitize_input($_POST['id'] ?? '0');

if ($id <= 0) {
    $_SESSION['flash_success'] = 'Invalid booking id.';
    header('Location: booking_history.php');
    exit;
}

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT status FROM bookings WHERE id = :id AND user_id = :user_id LIMIT 1');
$stmt->execute([
    'id' => $id,
    'user_id' => $user['id'],
]);

$booking = $stmt->fetch();

if (!$booking) {
    $_SESSION['flash_success'] = 'Booking not found.';
    header('Location: booking_history.php');
    exit;
}

$currentStatus = strtolower((string) ($booking['status'] ?? 'pending'));

if (!can_transition_status($currentStatus, 'cancelled')) {
    $_SESSION['flash_success'] = 'This booking cannot be cancelled.';
    header('Location: booking_history.php');
    exit;
}

$update = $pdo->prepare('UPDATE bookings SET status = :status WHERE id = :id AND user_id = :user_id');
$update->execute([
    'status' => 'cancelled',
    'id' => $id,
    'user_id' => $user['id'],
]);

$_SESSION['flash_success'] = $update->rowCount() > 0
    ? 'Booking cancelled successfully.'
    : 'Unable to cancel booking.';

header('Location: booking_history.php');
exit;
