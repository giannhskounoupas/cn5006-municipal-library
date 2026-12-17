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
        <?php if ($roleId === ROLE_MEMBER): ?>
            <p>Από το μενού μπορείτε να δείτε τον κατάλογο, να κάνετε κράτηση και να παρακολουθείτε δανεισμούς.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-touch" href="<?= BASE_PATH ?>/member_catalog.php">Κατάλογος βιβλίων</a>
                <a class="btn btn-outline btn-touch" href="<?= BASE_PATH ?>/member_reservations.php">Κρατήσεις</a>
                <a class="btn btn-outline btn-touch" href="<?= BASE_PATH ?>/member_loans.php">Δανεισμοί</a>
            </div>
        <?php elseif ($roleId === ROLE_LIBRARIAN): ?>
            <p>Διαχειριστείτε τον κατάλογο βιβλίων και καταχωρήστε δανεισμούς/επιστροφές βάσει κρατήσεων.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-touch" href="<?= BASE_PATH ?>/librarian_books.php">Διαχείριση βιβλίων</a>
                <a class="btn btn-outline btn-touch" href="<?= BASE_PATH ?>/librarian_loans.php">Δανεισμοί &amp; κρατήσεις</a>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
