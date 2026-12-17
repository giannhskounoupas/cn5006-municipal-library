<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Rbac.php';

$auth = new Auth(Database::getConnection());
Rbac::requireLogin($auth);

$username = (string) $_SESSION['username'];
$roleId   = (int) $_SESSION['role_id'];
$roleLabel = Rbac::getRoleLabel($roleId);
$menuItems = Rbac::getMenuForRole($roleId);

$pageTitle = 'Dashboard — Δημοτική Βιβλιοθήκη';
require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-layout">
    <aside class="card sidebar">
        <h2>Μενού (<?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?>)</h2>
        <ul class="sidebar-menu">
            <?php foreach ($menuItems as $item): ?>
                <li>
                    <a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <section class="card dashboard-content">
        <h1>Καλώς ήρθατε, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></h1>
        <p><strong>Ρόλος:</strong> <?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></p>
        <p>
            Αυτός είναι ο βασικός σκελετός του dashboard. Οι επιμέρους λειτουργίες διαχείρισης
            καταλόγου, κρατήσεων και δανεισμών θα προστεθούν στο Β' Μέρος.
        </p>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
