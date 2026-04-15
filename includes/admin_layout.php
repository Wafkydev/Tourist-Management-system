<?php

declare(strict_types=1);

function admin_page_header(string $title, string $pageTitle = ''): void
{
    if (empty($pageTitle)) {
        $pageTitle = $title;
    }

    echo '<!DOCTYPE html>';
    echo '<html lang="en">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . e($title) . ' - Admin Panel</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">';
    echo '<link rel="stylesheet" href="../includes/style.css">';
    echo '<style>';
    echo 'body { background: #f8f9fa; }';
    echo '.admin-navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }';
    echo '.admin-navbar .navbar-brand { color: white !important; font-weight: bold; }';
    echo '.admin-navbar .nav-link { color: rgba(255,255,255,0.8) !important; }';
    echo '.admin-navbar .nav-link:hover { color: white !important; }';
    echo '.admin-navbar .nav-link.active { color: white !important; border-bottom: 3px solid white; }';
    echo '.admin-logo { font-size: 24px; }';
    echo '.admin-container { padding: 30px 0; }';
    echo '.page-title { color: #333; font-weight: 600; margin-bottom: 30px; }';
    echo '.nav-item { margin: 0 10px; }';
    echo '.admin-footer { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-top: none; }';
    echo '.admin-footer small { color: rgba(255,255,255,0.92) !important; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';

    // Admin Navbar
    echo '<nav class="navbar navbar-expand-lg admin-navbar mb-4">';
    echo '  <div class="container-lg">';
    echo '    <a class="navbar-brand" href="dashboard.php"><i class="fas fa-lock-open admin-logo"></i> Admin Panel</a>';
    echo '    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">';
    echo '      <span class="navbar-toggler-icon"></span>';
    echo '    </button>';
    echo '    <div class="collapse navbar-collapse" id="adminNav">';
    echo '      <ul class="navbar-nav ms-auto">';
    echo '        <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>';
    echo '        <li class="nav-item"><a class="nav-link" href="users.php"><i class="fas fa-users"></i> Users</a></li>';
    echo '        <li class="nav-item"><a class="nav-link" href="bookings.php"><i class="fas fa-bookmark"></i> Bookings</a></li>';
    echo '        <li class="nav-item"><a class="nav-link" href="sales_report.php"><i class="fas fa-chart-bar"></i> Reports</a></li>';
    echo '        <li class="nav-item"><a class="nav-link" href="logout.php" onclick="return confirm(\'Logout?\');"><i class="fas fa-sign-out-alt"></i> Logout</a></li>';
    echo '      </ul>';
    echo '    </div>';
    echo '  </div>';
    echo '</nav>';

    // Content Container
    echo '<div class="container-lg admin-container">';
    echo '<h2 class="page-title"><i class="fas fa-angle-right"></i> ' . e($pageTitle) . '</h2>';
}

function admin_page_footer(): void
{
    echo '</div>'; // container-lg

    echo '<footer class="admin-footer text-center py-3 mt-5">';
    echo '<small>Tourist Booking System Admin Panel &copy; 2026. All rights reserved.</small>';
    echo '</footer>';

    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    echo '</body>';
    echo '</html>';
}
