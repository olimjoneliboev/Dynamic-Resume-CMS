<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Retrieve the portfolio owner's profile.
$stmt = $pdo->prepare("
    SELECT *
    FROM users
    WHERE id = :id
    LIMIT 1
");

$stmt->execute(['id' => 1]);
$profile = $stmt->fetch();

// Retrieve all resume entries.
$stmt = $pdo->prepare("
    SELECT *
    FROM resume_entries
    WHERE user_id = :user_id
    ORDER BY start_date DESC
");

$stmt->execute(['user_id' => 1]);
$entries = $stmt->fetchAll();

// Separate entries by type.
$education = [];
$experience = [];
$projects = [];

foreach ($entries as $entry) {
    if ($entry['entry_type'] === 'education') {
        $education[] = $entry;
    } elseif ($entry['entry_type'] === 'experience') {
        $experience[] = $entry;
    } elseif ($entry['entry_type'] === 'project') {
        $projects[] = $entry;
    }
}

// Retrieve skills grouped by category.
$stmt = $pdo->prepare("
    SELECT category, skill_name
    FROM skills
    WHERE user_id = :user_id
    ORDER BY category, skill_name
");

$stmt->execute(['user_id' => 1]);
$skillRows = $stmt->fetchAll();

$skills = [];

foreach ($skillRows as $skill) {
    $skills[$skill['category']][] = $skill['skill_name'];
}

// Prepare avatar path.
$avatarUrl = null;

if ($profile && !empty($profile['avatar_path'])) {
    $avatarFile = $profile['avatar_path'];

    if (str_starts_with($avatarFile, 'uploads/')) {
        $avatarDiskPath = __DIR__ . '/../' . $avatarFile;

        if (is_file($avatarDiskPath)) {
            $avatarUrl = '../' . $avatarFile;
        }
    }
}

// Page settings.
$pageTitle = $profile
    ? $profile['full_name'] . ' | Portfolio'
    : 'My Portfolio';

require_once __DIR__ . '/../includes/header.php';

?>

<?php if ($profile): ?>

    <!-- Hero section -->
    <section id="home" class="hero">
        <div class="container hero-container">

            <div class="hero-image">

                <?php if ($avatarUrl !== null): ?>

                    <img src="<?= e($avatarUrl) ?>" alt="<?= e($profile['full_name']) ?>" width="280" height="320">

                <?php else: ?>

                    <div class="profile-placeholder">
                        <?= e(strtoupper(substr($profile['full_name'], 0, 1))) ?>
                    </div>

                <?php endif; ?>

            </div>

            <div class="hero-content">

                <p class="eyebrow">WELCOME TO MY PORTFOLIO</p>

                <h1>
                    <?= e($profile['full_name']) ?>
                </h1>

                <h2>
                    <?= e($profile['headline']) ?>
                </h2>

                <p class="hero-description">
                    Curious about how technology works and how ideas
                    can become practical solutions.
                </p>

                <div class="hero-buttons">
                    <a href="#about" class="btn btn-primary">
                        Discover More
                    </a>

                    <a href="#contact" class="btn btn-secondary">
                        Contact Me
                    </a>

                    <a href="admin.php" class="btn btn-secondary">
                        Admin
                    </a>
                </div>

            </div>

        </div>
    </section>


    <!-- About section -->
    <section id="about" class="section">
        <div class="container">

            <div class="section-heading">
                <p class="eyebrow">GET TO KNOW ME</p>
                <h2>About Me</h2>
            </div>

            <div class="about-content">
                <p><?= nl2br(e($profile['summary'])) ?></p>
            </div>

        </div>
    </section>


    <!-- Education section -->
    <section id="education" class="section">
        <div class="container">

            <div class="section-heading">
                <p class="eyebrow">MY ACADEMIC BACKGROUND</p>
                <h2>Education</h2>
            </div>

            <?php if (!empty($education)): ?>

                <?php foreach ($education as $item): ?>

                    <article class="content-card">

                        <div class="card-top">
                            <h3><?= e($item['title']) ?></h3>

                            <span class="date">
                                <?= e($item['start_date']) ?>
                                –
                                <?= $item['end_date']
                                    ? e($item['end_date'])
                                    : 'Present' ?>
                            </span>
                        </div>

                        <p class="organization">
                            <?= e($item['organization']) ?>
                        </p>

                        <?php if (!empty($item['description'])): ?>
                            <p class="card-description">
                                <?= nl2br(e($item['description'])) ?>
                            </p>
                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="empty-state">
                    No education information available yet.
                </p>

            <?php endif; ?>

        </div>
    </section>


    <!-- Experience section -->
    <section id="experience" class="section">
        <div class="container">

            <div class="section-heading">
                <p class="eyebrow">WHAT I HAVE DONE</p>
                <h2>Experience</h2>
            </div>

            <?php if (!empty($experience)): ?>

                <?php foreach ($experience as $item): ?>

                    <article class="content-card">

                        <div class="card-top">
                            <h3><?= e($item['title']) ?></h3>

                            <span class="date">
                                <?= e($item['start_date']) ?>
                                –
                                <?= $item['end_date']
                                    ? e($item['end_date'])
                                    : 'Present' ?>
                            </span>
                        </div>

                        <p class="organization">
                            <?= e($item['organization']) ?>
                        </p>

                        <?php if (!empty($item['description'])): ?>
                            <p class="card-description">
                                <?= nl2br(e($item['description'])) ?>
                            </p>
                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="empty-state">
                    No experience information available yet.
                </p>

            <?php endif; ?>

        </div>
    </section>


    <!-- Skills section -->
    <section id="skills" class="section">
        <div class="container">

            <div class="section-heading">
                <p class="eyebrow">MY TECHNICAL TOOLKIT</p>
                <h2>Technical Skills</h2>
            </div>

            <?php if (!empty($skills)): ?>

                <div class="skills-grid">

                    <?php foreach ($skills as $category => $skillList): ?>

                        <article class="skill-card">

                            <h3><?= e($category) ?></h3>

                            <div class="skill-tags">

                                <?php foreach ($skillList as $skillName): ?>

                                    <span class="skill-tag">
                                        <?= e($skillName) ?>
                                    </span>

                                <?php endforeach; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="empty-state">
                    No skills have been added yet.
                </p>

            <?php endif; ?>

        </div>
    </section>


    <!-- Projects section -->
    <section id="projects" class="section">
        <div class="container">

            <div class="section-heading">
                <p class="eyebrow">SELECTED WORK</p>
                <h2>Projects</h2>
            </div>

            <?php if (!empty($projects)): ?>

                <div class="projects-grid">

                    <?php foreach ($projects as $item): ?>

                        <article class="project-card">

                            <p class="project-category">
                                <?= e($item['organization']) ?>
                            </p>

                            <h3><?= e($item['title']) ?></h3>

                            <?php if (!empty($item['description'])): ?>

                                <p>
                                    <?= nl2br(e($item['description'])) ?>
                                </p>

                            <?php endif; ?>

                            <?php if (!empty($item['project_url'])): ?>
                                <a href="<?= e($item['project_url']) ?>" class="project-link"
                                    target="_blank" rel="noopener noreferrer">
                                    View Project
                                </a>
                            <?php endif; ?>

                            <span class="project-status">
                                <?= $item['end_date'] ? 'Completed' : 'Ongoing' ?>
                            </span>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="empty-state">
                    No projects available yet.
                </p>

            <?php endif; ?>

        </div>
    </section>


    <!-- Contact section -->
    <section id="contact" class="section">
        <div class="container">

            <div class="section-heading">
                <p class="eyebrow">LET'S CONNECT</p>
                <h2>Contact</h2>
            </div>

            <div class="contact-content">

                <p>
                    Feel free to contact me regarding projects,
                    collaboration, or professional opportunities.
                    I'm always open to connecting with people who
                    share an interest in technology.
                </p>

                <div class="contact-links">
                    <a href="mailto:<?= e($profile['email']) ?>">
                        <?= e($profile['email']) ?>
                    </a>
                </div>

            </div>

        </div>
    </section>

<?php else: ?>

    <section class="section">
        <div class="container">

            <div class="section-heading">
                <h2>Portfolio Not Available</h2>
            </div>

            <p>
                The portfolio profile could not be found.
            </p>

        </div>
    </section>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>