<?php
$pageTitle = $pageTitle ?? 'My Portfolio';
$activePage = $activePage ?? '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>

    <link rel="stylesheet" href="assets/css/style.css?v=3">
</head>

<body>

    <header class="site-header">
        <nav class="navbar container">

            <a href="index.php" class="logo">
                Olimjon<span>.</span>
            </a>

            <ul class="nav-links">
                <li><a href="index.php#about">About</a></li>
                <li><a href="index.php#education">Education</a></li>
                <li><a href="index.php#experience">Experience</a></li>
                <li><a href="index.php#skills">Skills</a></li>
                <li><a href="index.php#projects">Projects</a></li>
                <li><a href="index.php#contact">Contact</a></li>
                <li><a href="admin.php" class="admin-nav-link">Admin</a></li>
            </ul>

        </nav>
    </header>

    <main>