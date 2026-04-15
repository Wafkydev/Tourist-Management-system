<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

require_login();

$user = $_SESSION['user'];
$pending = $_SESSION['pending_booking'] ?? null;

if (!$pending) {
    header('Location: booking.php');
    exit;
}

$categories = $pending['categories'] ?? [];
$prices = ticket_prices();
$total = $pending['total_price'] ?? 0;

if (empty($categories)) {
    header('Location: booking.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    verify_csrf();

    if (isset($_POST['confirm'])) {
        $pdo = getPDO();

        // Convert categories to string for storage
        $categoryString = json_encode($categories);
        $quantity = array_sum(array_map('intval', $categories));
        $pricePerTicket = $quantity > 0 ? ((float) $total / (float) $quantity) : 0.0;

        $stmt = $pdo->prepare('
            INSERT INTO bookings 
            (user_id, booking_date, destination, ticket_category, quantity, price_per_ticket, total_price, created_at) 
            VALUES (:user_id, :booking_date, :destination, :ticket_category, :quantity, :price_per_ticket, :total_price, NOW())
        ');

        $stmt->execute([
            'user_id'         => $user['id'],
            'booking_date'    => $pending['booking_date'],
            'destination'     => $pending['destination'],
            'ticket_category' => $categoryString,
            'quantity'        => $quantity,
            'price_per_ticket' => $pricePerTicket,
            'total_price'     => $total,
        ]);

        unset($_SESSION['pending_booking']);
        $_SESSION['flash_success'] = 'Booking created successfully.';

        header('Location: booking_history.php');
        exit;
    }

    if (isset($_POST['cancel'])) {
        unset($_SESSION['pending_booking']);
        header('Location: booking.php');
        exit;
    }
}

page_header('Confirm Booking');
?>

<div class="card shadow-sm mx-auto" style="max-width: 720px;">
    <div class="card-body">
        <h2 class="h4">Confirm Booking Details</h2>

        <div class="row g-2">
            <div class="col-12 col-md-6"><strong>Customer:</strong> <?= htmlspecialchars($user['fullname']) ?></div>
            <div class="col-12 col-md-6"><strong>Phone:</strong> <?= htmlspecialchars($user['phone']) ?></div>
            <div class="col-12 col-md-6"><strong>Booking Date:</strong> <?= htmlspecialchars($pending['booking_date']) ?></div>
            <div class="col-12 col-md-6"><strong>Destination:</strong> <?= htmlspecialchars(available_destinations()[$pending['destination']] ?? $pending['destination']) ?></div>
        </div>

        <hr>

        <!-- 🔥 CATEGORY BREAKDOWN -->
        <h5>Ticket Breakdown</h5>

        <?php foreach ($categories as $key => $qty): ?>
            <div class="d-flex justify-content-between">
                <span><?= ucfirst($key) ?> x <?= $qty ?></span>
                <span>RM <?= number_format($prices[$key] * $qty, 2) ?></span>
            </div>
        <?php endforeach; ?>

        <hr>

        <h4>Total: RM <?= number_format($total, 2) ?></h4>

        <form method="POST" class="d-flex gap-2 flex-wrap mt-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

            <button type="submit" name="confirm" class="btn btn-primary">Confirm Booking</button>
            <button type="submit" name="cancel" class="btn btn-secondary">Cancel</button>
        </form>

    </div>
</div>

<?php page_footer(); ?>