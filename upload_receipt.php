<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

require_login();
require_post();
verify_csrf();

$bookingId = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
$error = '';
$success = '';

if ($bookingId <= 0) {
    $error = 'Invalid booking ID';
} elseif (!isset($_FILES['receipt'])) {
    $error = 'No file uploaded';
} else {
    $file = $_FILES['receipt'];

    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload error: ' . $file['error'];
    } elseif ($file['size'] > MAX_UPLOAD_SIZE) {
        $error = 'File size exceeds 5MB limit';
    } else {
        // Check MIME type
        $mimeType = mime_content_type($file['tmp_name']);
        if (!in_array($mimeType, ALLOWED_MIME_TYPES, true)) {
            $error = 'Invalid file type. Only JPG, PNG, PDF allowed';
        } else {
            // Check extension
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
                $error = 'Invalid file extension. Only jpg, jpeg, png, pdf allowed';
            } else {
                // Verify booking ownership and status
                try {
                    $pdo = getPDO();
                    $stmt = $pdo->prepare('SELECT user_id, status FROM bookings WHERE id = :id');
                    $stmt->execute([':id' => $bookingId]);
                    $booking = $stmt->fetch();

                    if (!$booking) {
                        $error = 'Booking not found';
                    } elseif ($booking['user_id'] != $_SESSION['user']['id']) {
                        $error = 'Unauthorized';
                    } elseif ($booking['status'] !== 'pending') {
                        $error = 'Only pending bookings can have receipts uploaded';
                    } else {
                        // Create directory if not exists
                        $uploadDir = UPLOAD_DIR . 'booking_' . $bookingId . '/';
                        if (!file_exists($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }

                        // Generate unique filename
                        $filename = 'receipt_' . time() . '.' . $ext;
                        $filepath = $uploadDir . $filename;
                        $relativePath = 'booking_' . $bookingId . '/' . $filename;

                        // Move uploaded file
                        if (move_uploaded_file($file['tmp_name'], $filepath)) {
                            // Update database
                            $updateStmt = $pdo->prepare('
                                UPDATE bookings 
                                SET status = :status, payment_receipt_path = :path
                                WHERE id = :id
                            ');

                            $success = $updateStmt->execute([
                                ':status' => 'paid',
                                ':path' => $relativePath,
                                ':id' => $bookingId
                            ]);

                            if ($success) {
                                $_SESSION['flash_success'] = 'Receipt uploaded successfully! Awaiting admin confirmation.';
                                header('Location: booking_history.php');
                                exit;
                            } else {
                                $error = 'Failed to update booking status';
                                @unlink($filepath);
                            }
                        } else {
                            $error = 'Failed to save file';
                        }
                    }
                } catch (Exception $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }
}

// If error, redirect back with message
if ($error) {
    $_SESSION['flash_error'] = $error;
    header('Location: booking_history.php');
    exit;
}
