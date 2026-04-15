<?php
session_start();
require_once '../config/database.php';
require_once '../includes/helpers.php';
require_once '../includes/admin_layout.php';

require_admin_role();

try {
    $pdo = getPDO();

    // Total Users
    $usersStmt = $pdo->query('SELECT COUNT(*) as count FROM users WHERE role = "customer"');
    $totalUsers = $usersStmt->fetch()['count'] ?? 0;

    // Total Bookings
    $bookingsStmt = $pdo->query('SELECT COUNT(*) as count FROM bookings');
    $totalBookings = $bookingsStmt->fetch()['count'] ?? 0;

    // Total Revenue
    $revenueStmt = $pdo->query('SELECT SUM(total_price) as total FROM bookings WHERE status IN ("paid", "confirmed")');
    $totalRevenue = $revenueStmt->fetch()['total'] ?? 0;

    // Pending Bookings
    $pendingStmt = $pdo->query('SELECT COUNT(*) as count FROM bookings WHERE status = "pending"');
    $pendingBookings = $pendingStmt->fetch()['count'] ?? 0;

    // Recent Bookings
    $recentStmt = $pdo->prepare('
        SELECT b.id, u.fullname, b.booking_date, b.destination, b.total_price, b.status
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        ORDER BY b.created_at DESC
        LIMIT 5
    ');
    $recentStmt->execute();
    $recentBookings = $recentStmt->fetchAll();
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}

admin_page_header('Dashboard', 'Dashboard');
?>

<div class="row mb-4">
    <div class="col-md-6 col-lg-3 mb-3">
        <div class="card bg-white border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-0">Total Users</h6>
                        <h2 class="mb-0"><?= number_format((int)$totalUsers) ?></h2>
                    </div>
                    <div class="fs-1 text-primary">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-3 mb-3">
        <div class="card bg-white border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-0">Total Bookings</h6>
                        <h2 class="mb-0"><?= number_format((int)$totalBookings) ?></h2>
                    </div>
                    <div class="fs-1 text-success">
                        <i class="fas fa-bookmark"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-3 mb-3">
        <div class="card bg-white border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-0">Total Revenue</h6>
                        <h2 class="mb-0">RM <?= number_format((float)$totalRevenue, 2) ?></h2>
                    </div>
                    <div class="fs-1 text-warning">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-3 mb-3">
        <div class="card bg-white border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-0">Pending Bookings</h6>
                        <h2 class="mb-0"><?= number_format((int)$pendingBookings) ?></h2>
                    </div>
                    <div class="fs-1 text-danger">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card bg-white border-0 shadow-sm">
    <div class="card-header bg-light border-0 py-3">
        <h5 class="mb-0">
            <i class="fas fa-clock"></i> Recent Bookings
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Booking ID</th>
                        <th>Customer</th>
                        <th>Destination</th>
                        <th>Booking Date</th>
                        <th>Total Price</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentBookings)): ?>
                        <?php foreach ($recentBookings as $booking): ?>
                            <tr>
                                <td>
                                    <a href="bookings.php?id=<?= $booking['id'] ?>" class="text-decoration-none">
                                        #<?= $booking['id'] ?>
                                    </a>
                                </td>
                                <td><?= e($booking['fullname']) ?></td>
                                <td><?= e($booking['destination']) ?></td>
                                <td><?= e($booking['booking_date']) ?></td>
                                <td><strong>RM <?= number_format((float)$booking['total_price'], 2) ?></strong></td>
                                <td>
                                    <?= get_booking_status_badge($booking['status']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="fas fa-inbox"></i> No bookings yet
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <a href="users.php" class="btn btn-outline-primary btn-lg w-100">
            <i class="fas fa-users"></i> Manage Users
        </a>
    </div>
    <div class="col-md-6">
        <a href="bookings.php" class="btn btn-outline-primary btn-lg w-100">
            <i class="fas fa-bookmark"></i> Manage Bookings
        </a>
    </div>
</div>

<?php admin_page_footer(); ?>