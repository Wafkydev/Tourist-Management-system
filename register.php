<?php
declare(strict_types=1); // strict type → elak bug type

require_once __DIR__ . '/includes/bootstrap.php'; // load config, DB, security
require_once __DIR__ . '/includes/layout.php'; // header & footer UI

$errors = []; // simpan semua error

$fullname = '';
$username = '';
$phone = '';

// check kalau form dihantar (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post(); // pastikan memang POST (security)
    verify_csrf(); // elak CSRF attack

    // ambil & sanitize input (elak XSS)
    $fullname = sanitize_input($_POST['fullname'] ?? '');
    $username = sanitize_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? ''; // tak sanitize sebab nak hash
    $phone = sanitize_input($_POST['phone'] ?? '');

    // validation fullname
    if ($fullname === '' || mb_strlen($fullname) < 3) {
        $errors[] = 'Fullname must be at least 3 characters.';
    }

    // validation username (regex → hanya huruf, nombor, underscore)
    if (!preg_match('/^[a-zA-Z0-9_]{4,20}$/', $username)) {
        $errors[] = 'Username must be 4-20 chars (letters, numbers, underscore).';
    }

    // validation password (basic security)
    if (mb_strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    // validation phone (hanya digit 10–15)
    if (!preg_match('/^[0-9]{10,15}$/', $phone)) {
        $errors[] = 'Phone number must be 10-15 digits.';
    }

    // kalau tiada error
    if (!$errors) {
        $pdo = getPDO(); // connect database

        // check username duplicate
        $check = $pdo->prepare('SELECT id FROM users WHERE username = :username');
        $check->execute(['username' => $username]);

        if ($check->fetch()) {
            $errors[] = 'Username already exists.'; // prevent duplicate
        } else {
            // hash password (security)
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            // insert data ke database (prepared statement → elak SQL injection)
            $stmt = $pdo->prepare('
                INSERT INTO users (fullname, username, password, phone, role, regdate) 
                VALUES (:fullname, :username, :password, :phone, :role, CURDATE())
            ');
            $stmt->execute([
                'fullname' => $fullname,
                'username' => $username,
                'password' => $hashed,
                'phone' => $phone,
                'role' => 'customer', // default role
            ]);

            // feedback + redirect
            $_SESSION['flash_success'] = 'Registration successful. Please login.';
            header('Location: login.php'); // redirect user
            exit;
        }
    }
}

// display page
page_header('Register Account');
?>

<div class="card shadow-sm mx-auto" style="max-width: 560px;">
    <div class="card-body">
    <h2 class="h4">Customer Registration</h2>

    <!-- display error kalau ada -->
    <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div> <!-- escape output -->
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- form register -->
    <form method="POST" action="register.php" autocomplete="off" class="vstack gap-2">
        
        <!-- CSRF token (security) -->
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

        <div>
        <label for="fullname" class="form-label fw-semibold">Fullname</label>
        <input type="text" id="fullname" name="fullname" 
               value="<?= htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8') ?>" class="form-control" required>
        </div>

        <div>
        <label for="username" class="form-label fw-semibold">Username</label>
        <input type="text" id="username" name="username" 
               value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" class="form-control" required>
        </div>

        <div>
        <label for="password" class="form-label fw-semibold">Password</label>
        <input type="password" id="password" name="password" 
               class="form-control" required>
        </div>

        <div>
        <label for="phone" class="form-label fw-semibold">Phone Number</label>
        <input type="text" id="phone" name="phone" 
               value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>" class="form-control" required>
        </div>

        <!-- button -->
        <button type="submit" class="btn btn-primary">Register</button>
        <a href="login.php" class="btn btn-secondary">Go to Login</a>
    </form>
    </div>
</div>

<?php page_footer(); ?>