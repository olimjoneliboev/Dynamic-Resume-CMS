<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Only authenticated administrators can access this page.
require_admin();

// Allow deletion only through POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin.php');
}

// Verify CSRF token.
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    die('Invalid request. CSRF verification failed.');
}

// Validate the submitted entry ID.
$entryId = filter_var(
    $_POST['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$entryId || $entryId < 1) {
    redirect('admin.php');
}

try {

    // Delete only an entry belonging to the logged-in administrator.
    $stmt = $pdo->prepare("
        DELETE FROM resume_entries
        WHERE id = :id AND user_id = :user_id
    ");

    $stmt->execute([
        'id' => $entryId,
        'user_id' => $_SESSION['user_id']
    ]);

    // Return to the admin dashboard.
    redirect('admin.php');

} catch (PDOException $e) {

    error_log($e->getMessage());

    die('Could not delete the portfolio entry. Please try again.');
}

?>