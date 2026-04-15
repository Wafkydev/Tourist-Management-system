<?php
declare(strict_types=1); // enforce strict type checking (elak bug)

require_once __DIR__ . '/includes/bootstrap.php'; // load config & DB
require_once __DIR__ . '/includes/layout.php'; // load UI (header/footer)

// pastikan user dah login
require_login();
$user = $_SESSION['user'];

// ambil harga ticket & init error array
$prices = ticket_prices();
$errors = [];

// ambil ID dari URL atau POST
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

// kalau ID tak valid, redirect
if ($id <= 0) {
    header('Location: booking_history.php');
    exit;
}

// connect database
$pdo = getPDO();

// ambil data booking ikut user
$stmt = $pdo->prepare('SELECT id, user_id, booking_date, destination, ticket_category, quantity 
FROM bookings WHERE id = :id AND user_id = :user_id LIMIT 1');

$stmt->execute([
    'id' => $id,
    'user_id' => $user['id']
]);

$booking = $stmt->fetch();

// kalau booking tak jumpa
if (!$booking) {
    $_SESSION['flash_success'] = 'Booking not found.';
    header('Location: booking_history.php');
    exit;
}

// check boleh edit atau tidak (min 1 hari sebelum)
if (!can_modify_booking($booking['booking_date'])) {
    $_SESSION['flash_success'] = 'Booking cannot be modified less than 1 day before booking date.';
    header('Location: booking_history.php');
    exit;
}

// assign data lama ke variable
$bookingDate  = $booking['booking_date'];
$destination  = $booking['destination'];
$categories   = categories_from_storage($booking['ticket_category']);
$quantity     = (int) $booking['quantity'];

// fallback category kalau kosong
if (!$categories) {
    $categories = ['adult'];
}

// ambil list destination
$destinations = available_destinations();


// kalau user submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    require_post(); // ensure POST request
    verify_csrf(); // security CSRF

    // sanitize input user
    $bookingDate = sanitize_input($_POST['booking_date'] ?? '');
    $destination = sanitize_input($_POST['destination'] ?? '');

    // ambil categories (array)
    $submittedCategories = $_POST['categories'] ?? [];
    if (!is_array($submittedCategories)) {
        $submittedCategories = [];
    }

    // normalize data
    $categories  = normalize_ticket_categories($submittedCategories);
    $quantity    = (int) sanitize_input($_POST['quantity'] ?? '0');

    // validation check
    if (!validate_future_or_today($bookingDate)) {
        $errors[] = 'Booking date cannot be in the past.';
    }

    if (!can_modify_booking($bookingDate)) {
        $errors[] = 'Updated booking date must be at least 1 day ahead.';
    }

    if (!array_key_exists($destination, $destinations)) {
        $errors[] = 'Invalid destination.';
    }

    if (!$categories) {
        $errors[] = 'Please select at least one valid ticket category.';
    }

    if ($quantity < 1 || $quantity > 20) {
        $errors[] = 'Quantity must be between 1 and 20.';
    }

    // kalau tiada error
    if (!$errors) {

        // convert data untuk simpan DB
        $categoryStorage = categories_to_storage($categories);

        // kira harga
        $pricePer = price_per_ticket_for_categories($categories);
        $total    = calculate_total_price($categories, $quantity);

        // update data dalam database
        $update = $pdo->prepare('UPDATE bookings SET 
            booking_date = :booking_date,
            destination = :destination,
            ticket_category = :ticket_category,
            quantity = :quantity,
            price_per_ticket = :price_per_ticket,
            total_price = :total_price
            WHERE id = :id AND user_id = :user_id
        ');

        $update->execute([
            'booking_date'     => $bookingDate,
            'destination'      => $destination,
            'ticket_category'  => $categoryStorage,
            'quantity'         => $quantity,
            'price_per_ticket' => $pricePer,
            'total_price'      => $total,
            'id'               => $id,
            'user_id'          => $user['id'],
        ]);

        // success message + redirect
        $_SESSION['flash_success'] = 'Booking updated successfully.';
        header('Location: booking_history.php');
        exit;
    }
}

// display header UI
page_header('Edit Booking');
?>