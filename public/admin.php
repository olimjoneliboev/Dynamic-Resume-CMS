<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$userId = $_SESSION['user_id'];

$success = '';
$error = '';


// Process profile photo upload.

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_avatar'])) {

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {

        $error = 'Invalid request. Please try again.';

    } elseif (
        !isset($_FILES['avatar']) ||
        $_FILES['avatar']['error'] !== UPLOAD_ERR_OK
    ) {

        $error = 'Please select a valid image.';

    } else {

        $file = $_FILES['avatar'];
        $temporaryPath = $file['tmp_name'];

        // Check file size.

        if ($file['size'] > 2 * 1024 * 1024) {

            $error = 'The image must not exceed 2 MB.';

        } elseif (!is_uploaded_file($temporaryPath)) {

            $error = 'Invalid file upload.';

        } else {

            // Check the actual image type.

            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($temporaryPath);

            $allowedTypes = [
                'image/jpeg',
                'image/png'
            ];

            if (!in_array($mimeType, $allowedTypes, true)) {

                $error = 'Only JPEG and PNG images are allowed.';

            } else {

                $imageInfo = @getimagesize($temporaryPath);

                if ($imageInfo === false) {

                    $error = 'The uploaded file is not a valid image.';

                } else {

                    $originalWidth = $imageInfo[0];
                    $originalHeight = $imageInfo[1];

                    // Check image dimensions.

                    if (
                        $originalWidth > 6000 ||
                        $originalHeight > 6000 ||
                        ($originalWidth * $originalHeight) > 20000000
                    ) {

                        $error = 'The image dimensions are too large.';

                    } else {

                        // Load the original image.

                        if ($mimeType === 'image/jpeg') {

                            $sourceImage = @imagecreatefromjpeg($temporaryPath);

                        } else {

                            $sourceImage = @imagecreatefrompng($temporaryPath);

                        }

                        if ($sourceImage === false) {

                            $error = 'Unable to process the uploaded image.';

                        } else {

                            // Correct JPEG orientation using EXIF data.

                            if (
                                $mimeType === 'image/jpeg' &&
                                function_exists('exif_read_data')
                            ) {

                                $exif = @exif_read_data($temporaryPath);

                                $orientation = $exif['Orientation'] ?? 1;

                                switch ($orientation) {

                                    case 2:
                                        imageflip($sourceImage, IMG_FLIP_HORIZONTAL);
                                        break;

                                    case 3:
                                        $rotatedImage = imagerotate($sourceImage, 180, 0);

                                        if ($rotatedImage !== false) {
                                            imagedestroy($sourceImage);
                                            $sourceImage = $rotatedImage;
                                        }

                                        break;

                                    case 4:
                                        imageflip($sourceImage, IMG_FLIP_VERTICAL);
                                        break;

                                    case 5:
                                        imageflip($sourceImage, IMG_FLIP_HORIZONTAL);

                                        $rotatedImage = imagerotate($sourceImage, 90, 0);

                                        if ($rotatedImage !== false) {
                                            imagedestroy($sourceImage);
                                            $sourceImage = $rotatedImage;
                                        }

                                        break;

                                    case 6:
                                        $rotatedImage = imagerotate($sourceImage, -90, 0);

                                        if ($rotatedImage !== false) {
                                            imagedestroy($sourceImage);
                                            $sourceImage = $rotatedImage;
                                        }

                                        break;

                                    case 7:
                                        imageflip($sourceImage, IMG_FLIP_HORIZONTAL);

                                        $rotatedImage = imagerotate($sourceImage, -90, 0);

                                        if ($rotatedImage !== false) {
                                            imagedestroy($sourceImage);
                                            $sourceImage = $rotatedImage;
                                        }

                                        break;

                                    case 8:
                                        $rotatedImage = imagerotate($sourceImage, 90, 0);

                                        if ($rotatedImage !== false) {
                                            imagedestroy($sourceImage);
                                            $sourceImage = $rotatedImage;
                                        }

                                        break;
                                }
                            }

                            // Get dimensions after correcting orientation.

                            $sourceWidth = imagesx($sourceImage);
                            $sourceHeight = imagesy($sourceImage);

                            // Prepare a 4:5 portrait crop.

                            $targetRatio = 4 / 5;
                            $sourceRatio = $sourceWidth / $sourceHeight;

                            if ($sourceRatio > $targetRatio) {

                                $cropHeight = $sourceHeight;
                                $cropWidth = (int) round(
                                    $sourceHeight * $targetRatio
                                );

                                $cropX = (int) (($sourceWidth - $cropWidth) / 2);
                                $cropY = 0;

                            } else {

                                $cropWidth = $sourceWidth;
                                $cropHeight = (int) round(
                                    $sourceWidth / $targetRatio
                                );

                                $cropX = 0;
                                $cropY = (int) (($sourceHeight - $cropHeight) / 2);

                            }

                            // Resize without enlarging small images.

                            $outputWidth = min(800, $cropWidth);
                            $outputHeight = (int) round(
                                $outputWidth / $targetRatio
                            );

                            $outputImage = imagecreatetruecolor(
                                $outputWidth,
                                $outputHeight
                            );

                            if ($mimeType === 'image/png') {

                                imagealphablending($outputImage, false);
                                imagesavealpha($outputImage, true);

                                $transparent = imagecolorallocatealpha(
                                    $outputImage,
                                    0,
                                    0,
                                    0,
                                    127
                                );

                                imagefill($outputImage, 0, 0, $transparent);

                            } else {

                                $background = imagecolorallocate(
                                    $outputImage,
                                    255,
                                    255,
                                    255
                                );

                                imagefill($outputImage, 0, 0, $background);

                            }

                            // Crop and resize the image.

                            $resized = imagecopyresampled(
                                $outputImage,
                                $sourceImage,
                                0,
                                0,
                                $cropX,
                                $cropY,
                                $outputWidth,
                                $outputHeight,
                                $cropWidth,
                                $cropHeight
                            );

                            // Create the uploads directory if necessary.

                            $uploadDirectory = __DIR__ . '/../uploads/';

                            if (
                                !is_dir($uploadDirectory) &&
                                !mkdir($uploadDirectory, 0755, true)
                            ) {

                                $error = 'Unable to create the uploads directory.';

                            } elseif (!$resized) {

                                $error = 'Unable to resize the image.';

                            } else {

                                // Generate a random filename.

                                $randomName = bin2hex(random_bytes(16));

                                $extension = ($mimeType === 'image/jpeg')
                                    ? 'jpg'
                                    : 'png';

                                $fileName = 'avatar_' . $randomName . '.' . $extension;

                                $destination = $uploadDirectory . $fileName;

                                // Save the processed image.

                                if ($mimeType === 'image/jpeg') {

                                    $saved = imagejpeg(
                                        $outputImage,
                                        $destination,
                                        92
                                    );

                                } else {

                                    $saved = imagepng(
                                        $outputImage,
                                        $destination,
                                        6
                                    );

                                }

                                if (!$saved) {

                                    $error = 'Unable to save the image.';

                                } else {

                                    $relativePath = 'uploads/' . $fileName;

                                    try {

                                        // Get the current profile photo.

                                        $oldPhotoQuery = $pdo->prepare(
                                            "SELECT avatar_path
                                             FROM users
                                             WHERE id = :user_id"
                                        );

                                        $oldPhotoQuery->execute([
                                            'user_id' => $userId
                                        ]);

                                        $oldPhoto = $oldPhotoQuery->fetchColumn();

                                        // Update the profile photo.

                                        $updateQuery = $pdo->prepare(
                                            "UPDATE users
                                             SET avatar_path = :avatar_path
                                             WHERE id = :user_id"
                                        );

                                        $updateQuery->execute([
                                            'avatar_path' => $relativePath,
                                            'user_id' => $userId
                                        ]);

                                        // Delete the previous photo after successful update.

                                        if (
                                            $oldPhoto &&
                                            str_starts_with($oldPhoto, 'uploads/')
                                        ) {

                                            $oldPhotoPath = realpath(
                                                __DIR__ . '/../' . $oldPhoto
                                            );

                                            $uploadRealPath = realpath(
                                                $uploadDirectory
                                            );

                                            if (
                                                $oldPhotoPath !== false &&
                                                $uploadRealPath !== false &&
                                                str_starts_with(
                                                    $oldPhotoPath,
                                                    $uploadRealPath . DIRECTORY_SEPARATOR
                                                ) &&
                                                is_file($oldPhotoPath)
                                            ) {

                                                unlink($oldPhotoPath);

                                            }
                                        }

                                        $success = 'Profile photo updated successfully.';

                                    } catch (PDOException $e) {

                                        // Remove the new image if the database update fails.

                                        if (is_file($destination)) {
                                            unlink($destination);
                                        }

                                        error_log($e->getMessage());

                                        $error = 'Unable to update the profile photo.';

                                    }
                                }
                            }

                            // Free image resources.

                            imagedestroy($sourceImage);
                            imagedestroy($outputImage);

                        }
                    }
                }
            }
        }
    }
}


// Get the current admin profile.

$profileQuery = $pdo->prepare(
    "SELECT full_name, email, avatar_path
     FROM users
     WHERE id = :user_id"
);

$profileQuery->execute([
    'user_id' => $userId
]);

$profile = $profileQuery->fetch();


// Get all resume entries.

$entriesQuery = $pdo->prepare(
    "SELECT id, entry_type, title, organization, start_date, end_date
     FROM resume_entries
     WHERE user_id = :user_id
     ORDER BY start_date DESC"
);

$entriesQuery->execute([
    'user_id' => $userId
]);

$entries = $entriesQuery->fetchAll();


// Prepare the current profile photo URL.

$avatarUrl = null;

if (!empty($profile['avatar_path'])) {

    $avatarDiskPath = __DIR__ . '/../' . $profile['avatar_path'];

    if (
        str_starts_with($profile['avatar_path'], 'uploads/') &&
        is_file($avatarDiskPath)
    ) {

        $avatarUrl = '../' . $profile['avatar_path'];

    }
}

$pageTitle = 'Admin Dashboard';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?></title>

    <link rel="stylesheet" href="assets/css/style.css?v=5">

</head>

<body>

    <header class="site-header">

        <nav class="navbar container">

            <a href="index.php" class="logo">
                Olimjon<span>.</span>
            </a>

            <ul class="nav-links">

                <li>
                    <a href="index.php">View Portfolio</a>
                </li>

                <li>
                    <a href="logout.php">Logout</a>
                </li>

            </ul>

        </nav>

    </header>


    <main class="admin-page">

        <div class="container">

            <div class="admin-heading">

                <div>

                    <p class="eyebrow">ADMINISTRATION</p>

                    <h1>Dashboard</h1>

                    <p>
                        Welcome back, <?= e($profile['full_name'] ?? 'Admin') ?>.
                        Manage your portfolio content here.
                    </p>

                </div>

                <div class="admin-actions">

                    <a href="index.php" class="btn btn-secondary">
                        View Portfolio
                    </a>

                    <a href="logout.php" class="btn btn-danger">
                        Logout
                    </a>

                </div>

            </div>


            <?php if ($success !== ''): ?>

                <div class="alert alert-success">
                    <?= e($success) ?>
                </div>

            <?php endif; ?>


            <?php if ($error !== ''): ?>

                <div class="alert alert-error">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>


            <!-- Profile photo section -->

            <section class="admin-card">

                <div class="admin-card-heading">

                    <div>

                        <h2>Profile Photo</h2>

                        <p>
                            Update your portfolio profile picture.
                        </p>

                    </div>

                </div>


                <div class="upload-form">

                    <div class="current-avatar">

                        <?php if ($avatarUrl !== null): ?>

                            <img src="<?= e($avatarUrl) ?>" alt="Current profile photo">

                        <?php else: ?>

                            <div class="profile-placeholder">
                                <?= e(strtoupper(substr($profile['full_name'] ?? 'A', 0, 1))) ?>
                            </div>

                        <?php endif; ?>

                    </div>


                    <form method="POST" enctype="multipart/form-data">

                        <input type="hidden" name="csrf_token" value="<?= e(generate_csrf_token()) ?>">

                        <div class="form-group">

                            <label for="avatar">
                                Select a new profile photo
                            </label>

                            <input type="file" name="avatar" id="avatar" class="form-control file-input"
                                accept="image/jpeg,image/png" required>

                            <p class="form-help">
                                JPEG or PNG. Maximum file size: 2 MB.
                                The image will be processed into a 4:5 portrait.
                            </p>

                        </div>


                        <button type="submit" name="upload_avatar" class="btn btn-primary">
                            Upload Photo
                        </button>

                    </form>

                </div>

            </section>


            <!-- Resume entries section -->

            <section class="admin-card">

                <div class="admin-card-heading">

                    <div>

                        <h2>Resume Entries</h2>

                        <p>
                            Manage your education, experience, and projects.
                        </p>

                    </div>

                    <a href="entry_form.php" class="btn btn-primary">
                        Add New Entry
                    </a>

                </div>


                <?php if (count($entries) > 0): ?>

                    <div class="table-wrapper">

                        <table class="admin-table">

                            <thead>

                                <tr>

                                    <th>Type</th>
                                    <th>Title</th>
                                    <th>Organization</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Actions</th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php foreach ($entries as $entry): ?>

                                    <tr>

                                        <td>

                                            <span class="entry-type">
                                                <?= e(ucfirst($entry['entry_type'])) ?>
                                            </span>

                                        </td>

                                        <td>
                                            <?= e($entry['title']) ?>
                                        </td>

                                        <td>
                                            <?= e($entry['organization']) ?>
                                        </td>

                                        <td>
                                            <?= e($entry['start_date']) ?>
                                        </td>

                                        <td>
                                            <?= $entry['end_date']
                                                ? e($entry['end_date'])
                                                : 'Present'
                                                ?>
                                        </td>

                                        <td>

                                            <div class="admin-actions">

                                                <a href="entry_form.php?id=<?= (int) $entry['id'] ?>"
                                                    class="btn btn-small btn-secondary">
                                                    Edit
                                                </a>


                                                <form method="POST" action="delete_entry.php"
                                                    onsubmit="return confirm('Are you sure you want to delete this entry?');">

                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= e(generate_csrf_token()) ?>">

                                                    <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">

                                                    <button type="submit" class="btn btn-small btn-danger">
                                                        Delete
                                                    </button>

                                                </form>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="empty-state">

                        <h3>No resume entries yet</h3>

                        <p>
                            Start by adding your education, experience, or projects.
                        </p>

                        <a href="entry_form.php" class="btn btn-primary">
                            Add Your First Entry
                        </a>

                    </div>

                <?php endif; ?>

            </section>


        </div>

    </main>


    <footer class="site-footer">

        <div class="container">

            <p>
                &copy; <?= date('Y') ?> Olimjon. All rights reserved.
            </p>

        </div>

    </footer>

</body>

</html>