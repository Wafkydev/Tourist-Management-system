<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'] ?? '';
    if ($role === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: booking.php');
    }
    exit;
}

header('Location: login.php');
exit;
