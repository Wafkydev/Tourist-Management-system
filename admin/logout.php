<?php
session_start();
require_once '../includes/helpers.php';

// Destroy session
session_unset();
session_destroy();

// Clear session cookie
setcookie(session_name(), '', [
    'expires' => time() - 86400,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);

header('Location: ../index.php?message=logged_out');
exit;
