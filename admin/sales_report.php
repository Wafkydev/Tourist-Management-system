<?php
session_start();
require_once '../config/database.php';
require_once '../includes/helpers.php';
require_once '../includes/admin_layout.php';

require_admin_role();

$reportType = $_GET['type'] ?? 'daily';
$error = '';
$reportData = [];

try {
    $pdo = getPDO();

    if ($reportType === 'daily') {
        // Daily Sales Report
        $date = isset($_GET['date']) ? sanitize_input($_GET['date']) : date('Y-m-d');

        if (!validateDate($date)) {
            $date = date('Y-m-d');
        }

        $stmt = $pdo->prepare('
            SELECT DATE(booking_date) as booking_day, COUNT(*) as total_bookings, SUM(total_price) as revenue
            FROM bookings
            WHERE DATE(booking_date) = :date AND status IN ("paid", "confirmed")
            GROUP BY DATE(booking_date)
        ');
        $stmt->execute([':date' => $date]);
        $reportData = $stmt->fetchAll();
    } elseif ($reportType === 'monthly') {
        // Monthly Sales Report
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

        if ($month < 1 || $month > 12) $month = (int)date('m');
        if ($year < 2020 || $year > 2100) $year = (int)date('Y');

        $stmt = $pdo->prepare('
            SELECT YEAR(booking_date) as year, MONTH(booking_date) as month, 
                   COUNT(*) as total_bookings, SUM(total_price) as revenue
            FROM bookings
            WHERE YEAR(booking_date) = :year AND MONTH(booking_date) = :month 
                  AND status IN ("paid", "confirmed")
            GROUP BY YEAR(booking_date), MONTH(booking_date)
        ');
        $stmt->execute([':year' => $year, ':month' => $month]);
        $reportData = $stmt->fetchAll();
    } elseif ($reportType === 'category') {
        // Ticket Category Analysis
        $stmt = $pdo->query('
            SELECT b.destination, b.ticket_category, b.quantity, b.total_price
            FROM bookings b
            WHERE b.status IN ("paid", "confirmed")
        ');
        $rows = $stmt->fetchAll();

        $grouped = [];
        foreach ($rows as $bookingRow) {
            $destination = trim((string) ($bookingRow['destination'] ?? ''));
            if ($destination === '') {
                $destination = 'Unknown';
            }

            $ticketsSold = (int) ($bookingRow['quantity'] ?? 0);
            if ($ticketsSold <= 0) {
                $ticketsSold = quantity_from_ticket_category_storage((string) ($bookingRow['ticket_category'] ?? ''));
            }

            if (!isset($grouped[$destination])) {
                $grouped[$destination] = [
                    'destination' => $destination,
                    'total_bookings' => 0,
                    'total_tickets_sold' => 0,
                    'total_revenue' => 0.0,
                ];
            }

            $grouped[$destination]['total_bookings']++;
            $grouped[$destination]['total_tickets_sold'] += $ticketsSold;
            $grouped[$destination]['total_revenue'] += (float) ($bookingRow['total_price'] ?? 0);
        }

        $reportData = array_values($grouped);
        usort(
            $reportData,
            static fn(array $a, array $b): int => $b['total_revenue'] <=> $a['total_revenue']
        );
    }
} catch (Exception $e) {
    $error = 'Error: ' . $e->getMessage();
}

admin_page_header('Reports', 'Sales Reports');
?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?= e($error) ?>
    </div>
<?php endif; ?>

<!-- Report Type Selector -->
<div class="card bg-white border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="btn-group w-100" role="group">
            <a href="sales_report.php?type=daily" class="btn btn-outline-primary <?= $reportType === 'daily' ? 'active' : '' ?>">
                <i class="fas fa-calendar"></i> Daily Report
            </a>
            <a href="sales_report.php?type=monthly" class="btn btn-outline-primary <?= $reportType === 'monthly' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i> Monthly Report
            </a>
            <a href="sales_report.php?type=category" class="btn btn-outline-primary <?= $reportType === 'category' ? 'active' : '' ?>">
                <i class="fas fa-chart-pie"></i> Category Analysis
            </a>
        </div>
    </div>
</div>

<?php if ($reportType === 'daily'): ?>
    <!-- Daily Report Filter -->
    <div class="card bg-white border-0 shadow-sm mb-4">
        <div class="card-header bg-light border-0 py-3">
            <h5 class="mb-0">
                <i class="fas fa-calendar"></i> Daily Sales Report
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="type" value="daily">
                <div class="col-md-4">
                    <label class="form-label">Select Date</label>
                    <input type="date" class="form-control" name="date" value="<?= e($_GET['date'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Daily Report Table -->
    <div class="card bg-white border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Total Bookings</th>
                            <th>Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($reportData)): ?>
                            <?php foreach ($reportData as $row): ?>
                                <tr>
                                    <td><?= e($row['booking_day']) ?></td>
                                    <td><?= number_format((int)$row['total_bookings']) ?></td>
                                    <td><strong>RM <?= number_format((float)$row['revenue'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox"></i> No data for selected date
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($reportType === 'monthly'): ?>
    <!-- Monthly Report Filter -->
    <div class="card bg-white border-0 shadow-sm mb-4">
        <div class="card-header bg-light border-0 py-3">
            <h5 class="mb-0">
                <i class="fas fa-calendar-alt"></i> Monthly Sales Report
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <input type="hidden" name="type" value="monthly">
                <div class="col-md-3">
                    <label class="form-label">Month</label>
                    <select class="form-select" name="month">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= ($m == ($_GET['month'] ?? date('m'))) ? 'selected' : '' ?>>
                                <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Year</label>
                    <input type="number" class="form-control" name="year" value="<?= $_GET['year'] ?? date('Y') ?>" min="2020" max="2100">
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Search
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Monthly Report Table -->
    <div class="card bg-white border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Month</th>
                            <th>Total Bookings</th>
                            <th>Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($reportData)): ?>
                            <?php foreach ($reportData as $row): ?>
                                <tr>
                                    <td><?= date('F Y', mktime(0, 0, 0, $row['month'], 1, $row['year'])) ?></td>
                                    <td><?= number_format((int)$row['total_bookings']) ?></td>
                                    <td><strong>RM <?= number_format((float)$row['revenue'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-secondary fw-bold">
                                <td>Grand Total</td>
                                <td><?= number_format((int)array_sum(array_column($reportData, 'total_bookings'))) ?></td>
                                <td>RM <?= number_format(array_sum(array_column($reportData, 'revenue')), 2) ?></td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox"></i> No data for selected month
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($reportType === 'category'): ?>
    <!-- Category Analysis -->
    <div class="card bg-white border-0 shadow-sm">
        <div class="card-header bg-light border-0 py-3">
            <h5 class="mb-0">
                <i class="fas fa-chart-pie"></i> Ticket Category Analysis
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Destination</th>
                            <th>Total Bookings</th>
                            <th>Total Tickets Sold</th>
                            <th>Total Revenue</th>
                            <th>Avg Revenue per Booking</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($reportData)): ?>
                            <?php foreach ($reportData as $row): ?>
                                <tr>
                                    <td><strong><?= e($row['destination']) ?></strong></td>
                                    <td><?= number_format((int)$row['total_bookings']) ?></td>
                                    <td><?= number_format((int)$row['total_tickets_sold']) ?></td>
                                    <td><strong>RM <?= number_format((float)$row['total_revenue'], 2) ?></strong></td>
                                    <td>RM <?= number_format((float)$row['total_revenue'] / (int)$row['total_bookings'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-secondary fw-bold">
                                <td>Total</td>
                                <td><?= number_format((int)array_sum(array_column($reportData, 'total_bookings'))) ?></td>
                                <td><?= number_format((int)array_sum(array_column($reportData, 'total_tickets_sold'))) ?></td>
                                <td>RM <?= number_format(array_sum(array_column($reportData, 'total_revenue')), 2) ?></td>
                                <td>RM <?= number_format(array_sum(array_column($reportData, 'total_revenue')) / array_sum(array_column($reportData, 'total_bookings')), 2) ?></td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox"></i> No data available
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php endif; ?>

<?php admin_page_footer(); ?>