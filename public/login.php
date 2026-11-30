<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect logged-in users
if (is_logged_in()) {
    redirect('admin.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check CSRF token
    $token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        $error = 'Invalid request. Please refresh the page and try again.';

    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validate email and password
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';

        } elseif ($password === '') {
            $error = 'Please enter your password.';

        } else {

            // Find the administrator account
            $stmt = $pdo->prepare("
                SELECT id, full_name, email, password
                FROM users
                WHERE email = :email
                LIMIT 1
            ");

            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            // Check password
            if ($user && password_verify($password, $user['password'])) {

                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];

                unset($_SESSION['csrf_token']);

                redirect('admin.php');

            } else {
                $error = 'Incorrect email or password.';
            }
        }
    }
}

$csrfToken = generate_csrf_token();

$pageTitle = 'Admin Login';

require_once __DIR__ . '/../includes/header.php';

?>

<section class="auth-page">

    <div class="auth-card">

        <p class="eyebrow">ADMINISTRATION</p>

        <h1>Welcome Back</h1>

        <p>Log in to manage your portfolio.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="form-group">
                <label for="email">Email Address</label>

                <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>"
                    placeholder="Enter your email" autocomplete="username" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input type="password" id="password" name="password" class="form-control"
                    placeholder="Enter your password" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                Log In
            </button>

        </form>

        <p style="margin-top: 25px; margin-bottom: 0; text-align: center;">
            <a href="index.php" class="contact-links">
                ← Back to Portfolio
            </a>
        </p>

    </div>

</section>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>