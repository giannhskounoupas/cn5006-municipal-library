<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Δημοτική Βιβλιοθήκη';
$includeMap = $includeMap ?? false;
$isLoggedIn = isset($_SESSION['user_id']);
$navRoleItems = [];
if ($isLoggedIn && class_exists('Rbac') && isset($_SESSION['role_id'])) {
    $navRoleItems = Rbac::getMenuForRole((int) $_SESSION['role_id']);
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= BASE_PATH ?>/assets/css/style.css">
    <?php if ($includeMap): ?>
        <link
            rel="stylesheet"
            href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
            crossorigin=""
        >
    <?php endif; ?>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= BASE_PATH ?>/index.php">Δημοτική Βιβλιοθήκη</a>

        <button
            type="button"
            class="nav-toggle"
            id="navToggle"
            aria-expanded="false"
            aria-controls="mainNav"
        >
            Μενού
        </button>

        <nav class="main-nav" id="mainNav">
            <a href="<?= BASE_PATH ?>/index.php">Αρχική</a>
            <?php if ($isLoggedIn): ?>
                <?php foreach ($navRoleItems as $navItem): ?>
                    <a href="<?= htmlspecialchars($navItem['url'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($navItem['label'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
                <a class="btn btn-outline" href="<?= BASE_PATH ?>/logout.php">Αποσύνδεση</a>
            <?php else: ?>
                <a class="btn btn-outline" href="<?= BASE_PATH ?>/login.php">Σύνδεση</a>
                <a class="btn btn-primary" href="<?= BASE_PATH ?>/register.php">Εγγραφή</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container page-main">
