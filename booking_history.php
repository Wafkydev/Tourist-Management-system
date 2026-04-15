<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';


require_login();
$user = $_SESSION['user'];

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT id, booking_date, destination, ticket_category, quantity, price_per_ticket, total_price, status, payment_receipt_path, created_at FROM bookings WHERE user_id = :user_id ORDER BY created_at DESC');
$stmt->execute(['user_id' => $user['id']]);
$bookings = $stmt->fetchAll();

$flash = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

page_header('Booking History');
?>

<div class="mb-3">
    <h2 class="h4 mb-0 text-white">Booking History</h2>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-success" role="alert"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <?php if (!$bookings): ?>
            <p class="mb-0">No bookings found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Booking Date</th>
                            <th>Destination</th>
                            <th>Category</th>
                            <th>Qty</th>
                            <th>Total Price</th>
                            <th>Status</th>
                            <th>Booked At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><?= htmlspecialchars((string)$booking['id'], ENT_QUOTES, 'UTF-8') ?></td>

                                <td><?= htmlspecialchars($booking['booking_date'], ENT_QUOTES, 'UTF-8') ?></td>

                                <td><?= htmlspecialchars(available_destinations()[$booking['destination']] ?? $booking['destination'], ENT_QUOTES, 'UTF-8') ?></td>

                                <!-- CATEGORY -->
                                <td>
                                    <?php
                                    $raw = $booking['ticket_category'];
                                    $categories = json_decode($raw, true);

                                    if (is_array($categories)) {
                                        $display = [];

                                        foreach ($categories as $key => $qty) {
                                            $display[] = ucfirst($key) . " x" . $qty;
                                        }

                                        echo htmlspecialchars(implode(', ', $display), ENT_QUOTES, 'UTF-8');
                                    } else {
                                        echo htmlspecialchars(format_ticket_categories($raw), ENT_QUOTES, 'UTF-8');
                                    }
                                    ?>
                                </td>

                                <!-- QUANTITY -->
                                <td>
                                    <?php
                                    $categories = json_decode($booking['ticket_category'], true);

                                    if (is_array($categories)) {
                                        $totalQty = array_sum($categories);
                                        echo $totalQty . " " . ($totalQty == 1 ? "ticket" : "tickets");
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>

                                <!-- TOTAL -->
                                <td>RM <?= number_format((float)$booking['total_price'], 2) ?></td>

                                <!-- STATUS -->
                                <td>
                                    <?php
                                    $status = strtolower($booking['status'] ?? 'pending');
                                    $badges = [
                                        'pending' => '<span class="badge bg-warning">Pending</span>',
                                        'paid' => '<span class="badge bg-info">Paid</span>',
                                        'confirmed' => '<span class="badge bg-success">Confirmed</span>',
                                        'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
                                    ];
                                    echo $badges[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
                                    ?>
                                </td>

                                <!-- DATE -->
                                <td><?= htmlspecialchars($booking['created_at'], ENT_QUOTES, 'UTF-8') ?></td>

                                <!-- ACTIONS -->
                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-secondary btn-sm" href="edit_booking.php?id=<?= htmlspecialchars((string)$booking['id'], ENT_QUOTES, 'UTF-8') ?>">Edit</a>

                                        <?php if (in_array($status, ['pending', 'paid'], true)): ?>
                                            <form method="POST" action="cancel_booking.php" onsubmit="return confirm('Are you sure you want to cancel this booking?');" style="display:inline;">
                                                <input type="hidden" name="id" value="<?= htmlspecialchars((string)$booking['id'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="btn btn-warning btn-sm">Cancel Booking</button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="POST" action="delete_booking.php" onsubmit="return confirm('Are you sure you want to delete this booking?');" style="display:inline;">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars((string)$booking['id'], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>

                                        <a class="btn btn-primary btn-sm" href="print_ticket.php?id=<?= htmlspecialchars((string)$booking['id'], ENT_QUOTES, 'UTF-8') ?>" target="_blank">Print</a>

                                        <?php if ($status === 'pending'): ?>
                                            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#uploadModal<?= $booking['id'] ?>">
                                                <i class="fas fa-upload"></i> Upload Receipt
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>

                            </tr>

                            <!-- Upload Receipt Modal -->
                            <div class="modal fade" id="uploadModal<?= $booking['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Upload Payment Receipt</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form method="POST" action="upload_receipt.php" enctype="multipart/form-data">
                                            <div class="modal-body">
                                                <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                                                <div class="form-group">
                                                    <label class="form-label">Select Receipt File</label>
                                                    <input type="file" name="receipt" class="form-control" required accept=".jpg,.jpeg,.png,.pdf">
                                                    <small class="text-muted d-block mt-2">
                                                        Allowed formats: JPG, PNG, PDF (Max 5MB)
                                                    </small>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-success">Upload Receipt</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php page_footer(); ?>