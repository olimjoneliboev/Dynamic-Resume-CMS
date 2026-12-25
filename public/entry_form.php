<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$error = '';
$isEditing = false;

$entry = [
    'entry_type' => 'experience',
    'title' => '',
    'organization' => '',
    'start_date' => '',
    'end_date' => '',
    'description' => '',
    'project_url' => ''
];

// Check whether an entry ID was provided.
$entryId = null;

if (isset($_GET['id'])) {

    $entryId = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if (!$entryId || $entryId < 1) {
        redirect('admin.php');
    }

    // Retrieve the existing entry.
    $stmt = $pdo->prepare("
        SELECT *
        FROM resume_entries
        WHERE id = :id AND user_id = :user_id
        LIMIT 1
    ");

    $stmt->execute([
        'id' => $entryId,
        'user_id' => $_SESSION['user_id']
    ]);

    $existingEntry = $stmt->fetch();

    if (!$existingEntry) {
        redirect('admin.php');
    }

    $entry = $existingEntry;
    $isEditing = true;
}

// Process form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please refresh and try again.';

    } else {

        $entry['entry_type'] = $_POST['entry_type'] ?? '';
        $entry['title'] = trim($_POST['title'] ?? '');
        $entry['organization'] = trim($_POST['organization'] ?? '');
        $entry['start_date'] = $_POST['start_date'] ?? '';
        $entry['end_date'] = $_POST['end_date'] ?? '';
        $entry['description'] = trim($_POST['description'] ?? '');
        $entry['project_url'] = trim($_POST['project_url'] ?? '');

        // Validate entry type.
        $allowedTypes = ['experience', 'education', 'project'];

        if (!in_array($entry['entry_type'], $allowedTypes, true)) {

            $error = 'Invalid entry type.';

        } elseif (
            $entry['title'] === '' ||
            $entry['organization'] === '' ||
            $entry['start_date'] === ''
        ) {

            $error = 'Please complete all required fields.';

        } elseif (
            strlen($entry['title']) > 120 ||
            strlen($entry['organization']) > 120
        ) {

            $error = 'Title and organization must not exceed 120 characters.';

        } elseif (strlen($entry['description']) > 10000) {

            $error = 'Description must not exceed 10,000 characters.';

        } elseif (
            $entry['entry_type'] === 'project' &&
            $entry['project_url'] !== '' &&
            (
                strlen($entry['project_url']) > 2048 ||
                filter_var($entry['project_url'], FILTER_VALIDATE_URL) === false ||
                !in_array(
                    strtolower((string) parse_url($entry['project_url'], PHP_URL_SCHEME)),
                    ['http', 'https'],
                    true
                )
            )
        ) {

            $error = 'Please enter a valid HTTP or HTTPS project URL.';

        } else {

            // Validate date format.
            $startDate = DateTime::createFromFormat(
                '!Y-m-d',
                $entry['start_date']
            );

            $validStartDate = $startDate &&
                $startDate->format('Y-m-d') === $entry['start_date'];

            $validEndDate = true;

            if ($entry['end_date'] !== '') {

                $endDate = DateTime::createFromFormat(
                    '!Y-m-d',
                    $entry['end_date']
                );

                $validEndDate = $endDate &&
                    $endDate->format('Y-m-d') === $entry['end_date'];
            }

            if (!$validStartDate || !$validEndDate) {

                $error = 'Please enter valid dates.';

            } elseif (
                $entry['end_date'] !== '' &&
                $entry['end_date'] < $entry['start_date']
            ) {

                $error = 'End date cannot be earlier than start date.';

            } else {

                $endDateValue = $entry['end_date'] !== ''
                    ? $entry['end_date']
                    : null;

                $projectUrlValue = (
                    $entry['entry_type'] === 'project' &&
                    $entry['project_url'] !== ''
                ) ? $entry['project_url'] : null;

                try {

                    if ($isEditing && $entryId !== null) {

                        // Update existing entry.
                        $stmt = $pdo->prepare("
                            UPDATE resume_entries
                            SET
                                entry_type = :entry_type,
                                title = :title,
                                organization = :organization,
                                start_date = :start_date,
                                end_date = :end_date,
                                description = :description,
                                project_url = :project_url
                            WHERE id = :id AND user_id = :user_id
                        ");

                        $stmt->execute([
                            'entry_type' => $entry['entry_type'],
                            'title' => $entry['title'],
                            'organization' => $entry['organization'],
                            'start_date' => $entry['start_date'],
                            'end_date' => $endDateValue,
                            'description' => $entry['description'],
                            'project_url' => $projectUrlValue,
                            'id' => $entryId,
                            'user_id' => $_SESSION['user_id']
                        ]);

                    } else {

                        // Create a new entry.
                        $stmt = $pdo->prepare("
                            INSERT INTO resume_entries (
                                user_id,
                                entry_type,
                                title,
                                organization,
                                start_date,
                                end_date,
                                description,
                                project_url
                            )
                            VALUES (
                                :user_id,
                                :entry_type,
                                :title,
                                :organization,
                                :start_date,
                                :end_date,
                                :description,
                                :project_url
                            )
                        ");

                        $stmt->execute([
                            'user_id' => $_SESSION['user_id'],
                            'entry_type' => $entry['entry_type'],
                            'title' => $entry['title'],
                            'organization' => $entry['organization'],
                            'start_date' => $entry['start_date'],
                            'end_date' => $endDateValue,
                            'description' => $entry['description'],
                            'project_url' => $projectUrlValue
                        ]);
                    }

                    redirect('admin.php');

                } catch (PDOException $e) {

                    error_log($e->getMessage());

                    $error = 'Could not save the portfolio entry. Please try again.';
                }
            }
        }
    }
}

$csrfToken = generate_csrf_token();

$pageTitle = $isEditing ? 'Edit Entry' : 'Add Entry';

require_once __DIR__ . '/../includes/header.php';

?>

<div class="entry-page">

    <div class="container">

        <div class="entry-heading">

            <div>
                <p class="eyebrow">PORTFOLIO MANAGEMENT</p>

                <h1>
                    <?= $isEditing ? 'Edit Portfolio Entry' : 'Add New Entry' ?>
                </h1>

                <p>
                    <?= $isEditing
                        ? 'Update the information in your portfolio.'
                        : 'Add a new item to your professional portfolio.' ?>
                </p>
            </div>

            <a href="admin.php" class="btn btn-secondary">
                Back to Dashboard
            </a>

        </div>

        <div class="entry-card">

            <div class="entry-card-heading">
                <h2>Entry Information</h2>
                <p>Complete the fields below.</p>
            </div>

            <?php if ($error !== ''): ?>

                <div class="alert alert-error">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="entry_form.php<?= $isEditing ? '?id=' . e($entryId) : '' ?>" class="entry-form">

                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="form-group">

                    <label for="entry_type">Entry Type</label>

                    <select name="entry_type" id="entry_type" class="form-control" required>

                        <option value="experience" <?= $entry['entry_type'] === 'experience' ? 'selected' : '' ?>>
                            Experience
                        </option>

                        <option value="education" <?= $entry['entry_type'] === 'education' ? 'selected' : '' ?>>
                            Education
                        </option>

                        <option value="project" <?= $entry['entry_type'] === 'project' ? 'selected' : '' ?>>
                            Project
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="title">Title</label>

                    <input type="text" id="title" name="title" class="form-control" maxlength="120"
                        value="<?= e($entry['title']) ?>" placeholder="Enter title" required>

                </div>

                <div class="form-group">

                    <label for="organization">Organization</label>

                    <input type="text" id="organization" name="organization" class="form-control" maxlength="120"
                        value="<?= e($entry['organization']) ?>" placeholder="Enter organization" required>

                </div>

                <div class="entry-date-grid">

                    <div class="form-group">

                        <label for="start_date">Start Date</label>

                        <input type="date" id="start_date" name="start_date" class="form-control"
                            value="<?= e($entry['start_date']) ?>" required>

                    </div>

                    <div class="form-group">

                        <label for="end_date">End Date</label>

                        <input type="date" id="end_date" name="end_date" class="form-control"
                            value="<?= e($entry['end_date'] ?? '') ?>">

                        <small class="form-help">
                            Leave empty if this entry is ongoing.
                        </small>

                    </div>

                </div>

                <div class="form-group">

                    <label for="project_url">Project URL (optional)</label>

                    <input type="url" id="project_url" name="project_url" class="form-control"
                        maxlength="2048" value="<?= e($entry['project_url'] ?? '') ?>"
                        placeholder="https://github.com/username/project">

                    <small class="form-help">
                        For project entries, add a GitHub repository, live demo, or another external link.
                    </small>

                </div>

                <div class="form-group">

                    <label for="description">Description</label>

                    <textarea id="description" name="description" class="form-control" rows="7" maxlength="10000"
                        placeholder="Describe your experience, education or project..."><?= e($entry['description']) ?></textarea>

                </div>

                <div class="entry-form-actions">

                    <button type="submit" class="btn btn-primary">
                        <?= $isEditing ? 'Update Entry' : 'Save Entry' ?>
                    </button>

                    <a href="admin.php" class="btn btn-secondary">
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </div>

</div>

<?php

require_once __DIR__ . '/../includes/footer.php';

?>