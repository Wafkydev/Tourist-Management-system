<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

require_login();

$user = $_SESSION['user'];
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: booking_history.php');
    exit;
}

$pdo = getPDO();

$stmt = $pdo->prepare("
    SELECT id, booking_date, destination, ticket_category, quantity, price_per_ticket, total_price, created_at 
    FROM bookings 
    WHERE id = :id AND user_id = :user_id 
    LIMIT 1
");

$stmt->execute([
    'id' => $id,
    'user_id' => $user['id']
]);

$booking = $stmt->fetch();

if (!$booking) {
    header('Location: booking_history.php');
    exit;
}

// Decode categories safely
$categories = json_decode($booking['ticket_category'], true);

$displayQuantity = (int) ($booking['quantity'] ?? 0);
if (is_array($categories)) {
    $displayQuantity = array_sum(array_map('intval', $categories));
}

$displayPricePerTicket = (float) ($booking['price_per_ticket'] ?? 0);
if ($displayPricePerTicket <= 0 && $displayQuantity > 0) {
    $displayPricePerTicket = (float) $booking['total_price'] / $displayQuantity;
}

page_header('Print Ticket');
?>

<div class="card shadow-sm">
    <div class="card-body">

        <h2 class="h4 mb-3">🎫 Tourist Attraction Ticket</h2>

        <div class="border border-2 border-secondary-subtle rounded p-3 bg-white">

            <p><strong>Ticket ID:</strong>
                <?= htmlspecialchars((string)$booking['id'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p><strong>Customer Name:</strong>
                <?= htmlspecialchars($user['fullname'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p><strong>Phone Number:</strong>
                <?= htmlspecialchars($user['phone'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p><strong>Booking Date:</strong>
                <?= htmlspecialchars($booking['booking_date'], ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p><strong>Destination:</strong>
                <?= htmlspecialchars(
                    available_destinations()[$booking['destination']] ?? $booking['destination'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>

            <p><strong>Ticket Category:</strong><br>
                <?php
                if (is_array($categories)) {
                    foreach ($categories as $key => $qty) {
                        echo ucfirst($key) . " x" . $qty . "<br>";
                    }
                } else {
                    echo htmlspecialchars($booking['ticket_category'], ENT_QUOTES, 'UTF-8');
                }
                ?>
            </p>

            <p><strong>Quantity:</strong>
                <?php
                if ($displayQuantity > 0) {
                    echo $displayQuantity . " " . ($displayQuantity == 1 ? "ticket" : "tickets");
                } else {
                    echo htmlspecialchars((string)$booking['quantity'], ENT_QUOTES, 'UTF-8');
                }
                ?>
            </p>

            <p><strong>Price per Ticket:</strong>
                RM <?= number_format($displayPricePerTicket, 2) ?>
            </p>

            <p><strong>Total Price:</strong>
                <strong>RM <?= number_format((float)$booking['total_price'], 2) ?></strong>
            </p>

            <p><strong>Booked At:</strong>
                <?= htmlspecialchars($booking['created_at'], ENT_QUOTES, 'UTF-8') ?>
            </p>

        </div>

        <div class="mt-3 d-flex gap-2 flex-wrap no-print">
            <button onclick="window.print()" class="btn btn-primary">
                Print Now
            </button>

            <a href="booking_history.php" class="btn btn-secondary">
                Back to History
            </a>
        </div>

    </div>
</div>

<?php page_footer(); ?>