<?php
session_start();
require_once '../config/database.php';
require_once '../includes/helpers.php';
require_once '../includes/admin_layout.php';

require_admin_role();

$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$error = '';
$success = '';

// Build filters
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

    // Validate page
    if ($page < 1 || $page > max(1, $totalPages)) {
        $page = 1;
        $offset = 0;
    }

    // Fetch bookings
    $stmt = $pdo->prepare("
        SELECT b.id, u.fullname, b.booking_date, b.destination, b.ticket_category, b.quantity, 
               b.total_price, b.status, b.payment_receipt_path, b.created_at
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
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}

admin_page_header('Bookings', 'Booking Management');
?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?= e($error) ?>
    </div>
<?php endif; ?>

<!-- Filter Form -->
<div class="card bg-white border-0 shadow-sm mb-4">
    <div class="card-header bg-light border-0 py-3">
        <h5 class="mb-0"><i class="fas fa-filter"></i> Search & Filter</h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Live Search Customer</label>
                <input type="text" class="form-control" id="liveSearchInput"
                    placeholder="Start typing name..." autocomplete="off">
                <div class="list-group position-absolute" id="searchResults"
                    style="display:none; width: 220px; max-height: 300px; overflow-y: auto; z-index: 1000; margin-top: 5px;">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Ticket Category</label>
                <select name="ticket_category" class="form-select">
                    <option value="">All Categories</option>
                    <option value="adult" <?= $filters['ticket_category'] === 'adult' ? 'selected' : '' ?>>Adult</option>
                    <option value="child" <?= $filters['ticket_category'] === 'child' ? 'selected' : '' ?>>Child</option>
                    <option value="senior" <?= $filters['ticket_category'] === 'senior' ? 'selected' : '' ?>>Senior</option>
                    <option value="group" <?= $filters['ticket_category'] === 'group' ? 'selected' : '' ?>>Group</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="all" <?= $filters['status'] === 'all' ? 'selected' : '' ?>>All Statuses</option>
                    <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="paid" <?= $filters['status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
                    <option value="confirmed" <?= $filters['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                    <option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-12">
                <label class="form-label">Date Range</label>
                <div class="row g-2">
                    <div class="col-md-3">
                        <input type="date" class="form-control" name="date_from" value="<?= e($filters['date_from']) ?>">
                    </div>
                    <div class="col-md-3">
                        <input type="date" class="form-control" name="date_to" value="<?= e($filters['date_to']) ?>">
                    </div>
                    <div class="col-md-6">
                        <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Filter</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Bookings Table -->
<div class="card bg-white border-0 shadow-sm">
    <div class="card-header bg-light border-0 py-3">
        <h5 class="mb-0">
            <i class="fas fa-bookmark"></i> All Bookings (<?= number_format($totalBookings) ?> total)
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Booking Date</th>
                        <th>Category</th>
                        <th>Qty</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($bookings)): ?>
                        <?php foreach ($bookings as $booking): ?>
                            <?php
                            $displayCategory = format_ticket_categories_with_quantity($booking['ticket_category']);
                            $displayQty = (int) $booking['quantity'];
                            if ($displayQty <= 0) {
                                $displayQty = quantity_from_ticket_category_storage($booking['ticket_category']);
                            }
                            ?>
                            <tr>
                                <td>#<?= $booking['id'] ?></td>
                                <td><?= e($booking['fullname']) ?></td>
                                <td><?= e($booking['booking_date']) ?></td>
                                <td><?= e($displayCategory) ?></td>
                                <td><?= $displayQty ?></td>
                                <td><strong>RM <?= number_format((float)$booking['total_price'], 2) ?></strong></td>
                                <td><?= get_booking_status_badge($booking['status']) ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#bookingModal<?= $booking['id'] ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($booking['status'] === 'pending' || $booking['status'] === 'paid'): ?>
                                            <button type="button" class="btn btn-outline-success status-btn" data-booking-id="<?= $booking['id'] ?>" data-current-status="<?= e($booking['status']) ?>">
                                                <i class="fas fa-arrow-right"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <!-- Modal for booking details -->
                            <div class="modal fade" id="bookingModal<?= $booking['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Booking #<?= $booking['id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p><strong>Customer:</strong> <?= e($booking['fullname']) ?></p>
                                            <p><strong>Destination:</strong> <?= e($booking['destination']) ?></p>
                                            <p><strong>Booking Date:</strong> <?= e($booking['booking_date']) ?></p>
                                            <p><strong>Ticket Category:</strong> <?= e($displayCategory) ?></p>
                                            <p><strong>Quantity:</strong> <?= $displayQty ?></p>
                                            <p><strong>Total Price:</strong> RM <?= number_format((float)$booking['total_price'], 2) ?></p>
                                            <p><strong>Status:</strong> <?= get_booking_status_badge($booking['status']) ?></p>

                                            <?php if (!empty($booking['payment_receipt_path'])): ?>
                                                <p><strong>Receipt:</strong>
                                                    <a href="view_receipt.php?booking_id=<?= $booking['id'] ?>" target="_blank" class="btn btn-sm btn-info">
                                                        <i class="fas fa-file-download"></i> Download
                                                    </a>
                                                </p>
                                            <?php else: ?>
                                                <p><strong>Receipt:</strong> <span class="text-muted">Not uploaded</span></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="fas fa-inbox"></i> No bookings found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="text-center mt-4">
    <?php if ($totalPages > 1): ?>
        <button type="button" class="btn btn-outline-primary" id="loadMoreBtn" data-current-page="<?= $page ?>">
            <i class="fas fa-chevron-down"></i> Load More
        </button>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Live Search Feature
    const liveSearchInput = document.getElementById('liveSearchInput');
    const searchResults = document.getElementById('searchResults');
    let searchTimeout;

    liveSearchInput?.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();

        if (query.length < 2) {
            searchResults.style.display = 'none';
            return;
        }

        searchTimeout = setTimeout(async () => {
            try {
                const response = await fetch(`api/search_bookings.php?q=${encodeURIComponent(query)}`);
                const data = await response.json();

                if (data.results.length > 0) {
                    searchResults.innerHTML = data.results.map(r => `
                    <a href="#" class="list-group-item list-group-item-action small" 
                       onclick="selectSearchResult('${r.customer} - ${r.date}'); return false;">
                        <strong>${r.customer}</strong><br>
                        <small class="text-muted">${r.date} • ${r.destination} • ${r.price}</small>
                    </a>
                `).join('');
                    searchResults.style.display = 'block';
                } else {
                    searchResults.innerHTML = '<div class="list-group-item text-muted text-center py-3">No results found</div>';
                    searchResults.style.display = 'block';
                }
            } catch (error) {
                console.error('Search error:', error);
            }
        }, 300);
    });

    function selectSearchResult(text) {
        liveSearchInput.value = text.split(' - ')[0];
        searchResults.style.display = 'none';
    }

    // Status update handler
    document.querySelectorAll('.status-btn').forEach(btn => {
        btn.addEventListener('click', async function() {
            const bookingId = this.dataset.bookingId;
            const currentStatus = this.dataset.currentStatus;

            const nextStatus = currentStatus === 'pending' ? 'paid' : 'confirmed';

            if (!confirm(`Update status to ${nextStatus}?`)) return;

            try {
                const response = await fetch('update_booking_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        booking_id: bookingId,
                        status: nextStatus
                    })
                });

                const result = await response.json();
                if (result.success) {
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Network error: ' + error.message);
            }
        });
    });

    // Load More Button - Dynamic Pagination
    const loadMoreBtn = document.getElementById('loadMoreBtn');
    const bookingTable = document.querySelector('table tbody');

    loadMoreBtn?.addEventListener('click', async function() {
        const currentPage = parseInt(this.dataset.currentPage);
        const nextPage = currentPage + 1;

        try {
            const params = new URLSearchParams({
                page: nextPage,
                search_name: document.querySelector('input[name="search_name"]')?.value || '',
                ticket_category: document.querySelector('select[name="ticket_category"]')?.value || '',
                status: document.querySelector('select[name="status"]')?.value || '',
                date_from: document.querySelector('input[name="date_from"]')?.value || '',
                date_to: document.querySelector('input[name="date_to"]')?.value || ''
            });

            const response = await fetch(`api/load_bookings_page.php?${params}`);
            const data = await response.json();

            if (data.success && data.html) {
                bookingTable.insertAdjacentHTML('beforeend', data.html);
                this.dataset.currentPage = nextPage;

                if (!data.hasMore) {
                    this.style.display = 'none';
                }

                // Reattach event listeners to new status buttons
                document.querySelectorAll('.status-btn').forEach(btn => {
                    btn.addEventListener('click', function(e) {
                        e.target.click();
                    });
                });
            }
        } catch (error) {
            alert('Error loading more bookings: ' + error.message);
        }
    });

    // Prevent live search dropdown closing when clicking outside
    document.addEventListener('click', function(event) {
        if (!event.target.closest('#liveSearchInput') && !event.target.closest('#searchResults')) {
            searchResults.style.display = 'none';
        }
    });
</script>

<?php admin_page_footer(); ?>