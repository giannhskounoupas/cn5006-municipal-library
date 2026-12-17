<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Rbac.php';

$auth = new Auth(Database::getConnection());
Rbac::requireRole($auth, [ROLE_LIBRARIAN]);

$pageTitle = 'Δανεισμοί & Κρατήσεις — Placeholder';
require_once __DIR__ . '/includes/header.php';
?>
<section class="card">
    <h1>Δανεισμοί & Κρατήσεις</h1>
    <p>Placeholder σελίδα για τον ρόλο Βιβλιοθηκονόμου (υλοποίηση λειτουργιών στο Β' Μέρος).</p>
    <a class="btn btn-outline" href="<?= BASE_PATH ?>/dashboard.php">Επιστροφή στο Dashboard</a>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
