<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

require_login();
$user = $_SESSION['user'];

$errors = [];
$bookingDate = date('Y-m-d');
$destination = 'pulau_perhentian';
$prices = ticket_prices();
$destinations = available_destinations();
$totalPreview = 0;
$categories = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    verify_csrf();

    $bookingDate  = sanitize_input($_POST['booking_date'] ?? '');
    $destination  = sanitize_input($_POST['destination'] ?? '');
    $submittedQuantities = $_POST['quantities'] ?? [];


    if (!is_array($submittedQuantities)) {
        $submittedQuantities = [];
    }

    // BUILD CATEGORIES
    foreach ($prices as $key => $price) {
        $qty = isset($submittedQuantities[$key]) ? (int)$submittedQuantities[$key] : 0;

        if ($qty > 0) {
            $categories[$key] = $qty;
            $totalPreview += $price * $qty;
        }
    }

    // VALIDATION
    if (!validate_future_or_today($bookingDate)) {
        $errors[] = 'Booking date cannot be in the past.';
    }

    if (!array_key_exists($destination, $destinations)) {
        $errors[] = 'Invalid destination selected.';
    }

    if (empty($categories)) {
        $errors[] = 'Please enter at least one ticket quantity.';
    }

    // SAVE SESSION
    if (!$errors) {
        $_SESSION['pending_booking'] = [
            'booking_date' => $bookingDate,
            'destination'  => $destination,
            'categories'   => $categories,
            'total_price'  => $totalPreview,
        ];

        header('Location: confirm_booking.php');
        exit;
    }
}

page_header('Booking Ticket');
?>

<div class="mb-3">
    <h2 class="fw-bold mb-1 text-white" style="text-shadow: 0 2px 8px rgba(0,0,0,0.6);">Create Booking Ticket</h2>
    <p class="mb-0 text-white" style="text-shadow: 0 2px 6px rgba(0,0,0,0.6);">Fill in your booking details below</p>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <h3 class="h5 fw-bold mb-3">User Information</h3>
        <div class="row g-3">
            <div class="col-12 col-md-6"><strong>Fullname:</strong> <?= htmlspecialchars($user['fullname'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="col-12 col-md-6"><strong>Phone:</strong> <?= htmlspecialchars($user['phone'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="col-12 col-md-6"><strong>Role:</strong> <?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="col-12 col-md-6"><strong>Registration Date:</strong> <?= htmlspecialchars($user['regdate'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">

        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h3 class="h5 fw-bold mb-3">Booking Details</h3>

        <form method="POST" action="booking.php" class="vstack gap-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

            <!-- Booking Date -->
            <div>
                <label class="form-label fw-semibold">Booking Date</label>
                <input type="date" name="booking_date"
                    value="<?= htmlspecialchars($bookingDate, ENT_QUOTES, 'UTF-8') ?>"
                    class="form-control" required>
            </div>

            <!-- Destination -->
            <div>
                <label class="form-label fw-bold">Destination</label>
                <div class="vstack gap-2">
                    <?php foreach ($destinations as $key => $label): ?>
                        <label class="border rounded p-2 d-flex align-items-center gap-2 <?= $destination === $key ? 'border-primary bg-light' : '' ?>">
                            <input type="radio" name="destination"
                                value="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"
                                <?= $destination === $key ? 'checked' : '' ?> required>
                            <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- CATEGORY WITH QUANTITY -->
            <div>
                <label class="form-label fw-semibold">Ticket Categories</label>

                <?php foreach ($prices as $key => $price): ?>
                    <div class="d-flex justify-content-between align-items-center border rounded p-2 mb-2">

                        <div>
                            <strong><?= ucfirst($key) ?></strong>
                            <div class="text-muted">RM <?= number_format((float)$price, 2) ?></div>
                        </div>

                        <div style="width: 120px;">
                            <input type="number"
                                name="quantities[<?= $key ?>]"
                                min="0"
                                max="20"
                                step="1"
                                placeholder="0"
                                value="<?= isset($_POST['quantities'][$key]) ? (int)$_POST['quantities'][$key] : '' ?>"
                                class="form-control">
                        </div>

                    </div>
                <?php endforeach; ?>
            </div>

            <!-- TOTAL PREVIEW -->
            <?php if ($totalPreview > 0): ?>
                <div class="alert alert-success">
                    <strong>Total Price: RM <?= number_format((float)$totalPreview, 2) ?></strong>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary w-100">Proceed Booking</button>
        </form>

    </div>
</div>

<?php page_footer(); ?>