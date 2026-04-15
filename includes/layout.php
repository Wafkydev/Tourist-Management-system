<?php

declare(strict_types=1);

function page_header(string $title): void
{
    $hasUser = isset($_SESSION['user']) && is_array($_SESSION['user']);
    $userRole = $hasUser ? (string) ($_SESSION['user']['role'] ?? '') : '';
    $username = $hasUser ? e((string) ($_SESSION['user']['username'] ?? '')) : '';

    echo '<!DOCTYPE html>';
    echo '<html lang="en">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . e($title) . '</title>';

    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">';
    echo '<link rel="stylesheet" href="includes/style.css">';
    echo '<style>';
    echo 'body { background: url("includes/image.png") center/cover fixed no-repeat; min-height: 100vh; display: flex; flex-direction: column; }';
    echo '.user-navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }';
    echo '.user-navbar .navbar-brand { color: white !important; font-weight: bold; }';
    echo '.user-navbar .nav-link { color: rgba(255,255,255,0.85) !important; }';
    echo '.user-navbar .nav-link:hover { color: white !important; }';
    echo '.user-container { padding: 30px 0; flex: 1 0 auto; }';
    echo '.user-welcome { color: rgba(255,255,255,0.85); font-size: 0.9rem; }';
    echo '.user-footer { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-top: none; margin-top: auto; }';
    echo '.user-footer small { color: rgba(255,255,255,0.92) !important; }';
    echo '</style>';

    echo '</head>';

    echo '<body>';
    echo '<nav class="navbar navbar-expand-lg user-navbar mb-4">';
    echo '  <div class="container-lg">';
    echo '    <a class="navbar-brand" href="index.php"><i class="fas fa-map-marked-alt"></i> Tourist Booking System</a>';
    echo '    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#userNav">';
    echo '      <span class="navbar-toggler-icon"></span>';
    echo '    </button>';
    echo '    <div class="collapse navbar-collapse" id="userNav">';
    echo '      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">';

    if ($hasUser && $userRole === 'customer') {
        echo '        <li class="nav-item"><a class="nav-link" href="booking.php"><i class="fas fa-ticket-alt"></i> Booking</a></li>';
        echo '        <li class="nav-item"><a class="nav-link" href="booking_history.php"><i class="fas fa-history"></i> History</a></li>';
        echo '        <li class="nav-item user-welcome">Hi, ' . $username . '</li>';
        echo '        <li class="nav-item">';
        echo '          <form method="POST" action="logout.php" class="d-inline">';
        echo '            <input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
        echo '            <button type="submit" class="btn btn-sm btn-light">Logout</button>';
        echo '          </form>';
        echo '        </li>';
    } else {
        echo '        <li class="nav-item"><a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>';
        echo '        <li class="nav-item"><a class="nav-link" href="register.php"><i class="fas fa-user-plus"></i> Register</a></li>';
    }

    echo '      </ul>';
    echo '    </div>';
    echo '  </div>';
    echo '</nav>';

    echo '<div class="container-lg user-container">';
    echo '<div class="main-container">';
}

function page_footer(): void
{
    echo '</div>'; // main-container
    echo '</div>'; // container

    echo '<footer class="user-footer text-center py-3">';
    echo '<small>Tourist Booking System &copy; 2026. All rights reserved.</small>';
    echo '</footer>';

    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';

    echo '</body>';
    echo '</html>';
}
