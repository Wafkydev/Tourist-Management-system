<?php
session_start();
require_once '../config/database.php';
require_once '../includes/helpers.php';
require_once '../includes/admin_layout.php';

require_admin_role();

$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 8;
$offset = ($page - 1) * $limit;
$error = '';
$success = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$totalUsers = 0;
$totalPages = 1;
$users = [];

try {
    $pdo = getPDO();

    // Get total user count
    $countStmt = $pdo->query('SELECT COUNT(*) as total FROM users WHERE role = "customer"');
    $totalUsers = $countStmt->fetch()['total'] ?? 0;
    $totalPages = ceil($totalUsers / $limit);

    // Validate page number
    if ($page < 1 || $page > max(1, $totalPages)) {
        $page = 1;
        $offset = 0;
    }

    // Fetch users with pagination
    $stmt = $pdo->prepare('
        SELECT id, fullname, username, phone, regdate
        FROM users
        WHERE role = "customer"
        ORDER BY regdate DESC
        LIMIT :limit OFFSET :offset
    ');
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}

admin_page_header('Users', 'User Management');
?>

<?php if ($error): ?>
    <div class="alert alert-danger" role="alert">
        <i class="fas fa-exclamation-circle"></i> <?= e($error) ?>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success" role="alert">
        <i class="fas fa-check-circle"></i> User deleted successfully
    </div>
<?php endif; ?>

<div class="card bg-white border-0 shadow-sm">
    <div class="card-header bg-light border-0 py-3">
        <h5 class="mb-0">
            <i class="fas fa-list"></i> All Registered Users (<?= number_format($totalUsers) ?> total)
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Phone</th>
                        <th>Registration Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>#<?= $user['id'] ?></td>
                                <td>
                                    <strong><?= e($user['fullname']) ?></strong>
                                </td>
                                <td>
                                    <code><?= e($user['username']) ?></code>
                                </td>
                                <td><?= e($user['phone']) ?></td>
                                <td><?= e($user['regdate']) ?></td>
                                <td>
                                    <form method="POST" action="delete_user.php" style="display:inline;">
                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete user <?= e($user['fullname']) ?>? This will also delete their bookings.')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="fas fa-inbox"></i> No users found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($totalPages > 1): ?>
    <nav aria-label="Pagination" class="mt-4">
        <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="users.php?page=1">First</a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="users.php?page=<?= $page - 1 ?>">Previous</a>
                </li>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="users.php?page=<?= $i ?>">
                        <?= $i ?>
                    </a>
                </li>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="users.php?page=<?= $page + 1 ?>">Next</a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="users.php?page=<?= $totalPages ?>">Last</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>

<div class="mt-4 text-center">
    <small class="text-muted">
        Showing <strong><?= number_format(count($users)) ?></strong> of <strong><?= number_format($totalUsers) ?></strong> users
    </small>
</div>

<?php admin_page_footer(); ?>