<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();
require_post();
verify_csrf();

$user = $_SESSION['user'];
$id = (int) sanitize_input($_POST['id'] ?? '0');

if ($id > 0) {
    $pdo = getPDO();
    $stmt = $pdo->prepare('DELETE FROM bookings WHERE id = :id AND user_id = :user_id');
    $stmt->execute([
        'id' => $id,
        'user_id' => $user['id'],
    ]);

    $_SESSION['flash_success'] = $stmt->rowCount() > 0
        ? 'Booking deleted successfully.'
        : 'Booking not found or already deleted.';
} else {
    $_SESSION['flash_success'] = 'Invalid booking id.';
}

header('Location: booking_history.php');
exit;
