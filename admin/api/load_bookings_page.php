<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/helpers.php';

require_admin_role();

header('Content-Type: application/json');

$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build filters from GET params
$filters = [
    'search_name' => $_GET['search_name'] ?? '',
    'ticket_category' => $_GET['ticket_category'] ?? '',
    'status' => $_GET['status'] ?? 'all',
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
];

$queryBuild = build_booking_query($filters);
$whereClause = $queryBuild['where'];
$params = $queryBuild['params'];

try {
    $pdo = getPDO();

    // Get total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings b JOIN users u ON b.user_id = u.id WHERE {$whereClause}");
    $countStmt->execute($params);
    $totalBookings = $countStmt->fetch()['total'] ?? 0;
    $totalPages = ceil($totalBookings / $limit);

    // Fetch bookings
    $stmt = $pdo->prepare("
        SELECT b.id, u.fullname, b.booking_date, b.destination, b.ticket_category, b.quantity, 
               b.total_price, b.status, b.payment_receipt_path
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        WHERE {$whereClause}
        ORDER BY b.created_at DESC
        LIMIT :limit OFFSET :offset
    ");

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $bookings = $stmt->fetchAll();

    // Generate HTML rows
    $html = '';
    if (!empty($bookings)) {
        foreach ($bookings as $booking) {
            $statusHtml = '';
            $status = strtolower($booking['status'] ?? 'pending');
            $displayCategory = format_ticket_categories_with_quantity($booking['ticket_category']);
            $displayQty = (int) $booking['quantity'];
            if ($displayQty <= 0) {
                $displayQty = quantity_from_ticket_category_storage($booking['ticket_category']);
            }
            $badges = [
                'pending' => '<span class="badge bg-warning">Pending</span>',
                'paid' => '<span class="badge bg-info">Paid</span>',
                'confirmed' => '<span class="badge bg-success">Confirmed</span>',
                'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
            ];
            $statusHtml = $badges[$status] ?? '<span class="badge bg-secondary">Unknown</span>';

            $html .= '<tr>
                <td>#' . $booking['id'] . '</td>
                <td>' . e($booking['fullname']) . '</td>
                <td>' . e($booking['booking_date']) . '</td>
                <td>' . e($displayCategory) . '</td>
                <td>' . $displayQty . '</td>
                <td><strong>RM ' . number_format((float)$booking['total_price'], 2) . '</strong></td>
                <td>' . $statusHtml . '</td>
                <td>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#bookingModal' . $booking['id'] . '">
                            <i class="fas fa-eye"></i>
                        </button>';

            if ($booking['status'] === 'pending' || $booking['status'] === 'paid') {
                $html .= '<button type="button" class="btn btn-outline-success status-btn" data-booking-id="' . $booking['id'] . '" data-current-status="' . e($booking['status']) . '">
                            <i class="fas fa-arrow-right"></i>
                        </button>';
            }

            $html .= '</div>
                </td>
            </tr>';
        }
    }

    echo json_encode([
        'success' => true,
        'html' => $html,
        'page' => $page,
        'totalPages' => $totalPages,
        'hasMore' => $page < $totalPages
    ]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
}
