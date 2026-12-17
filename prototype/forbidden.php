<?php
declare(strict_types=1);

if (!defined('BASE_PATH')) {
    require_once __DIR__ . '/config/config.php';
}

$pageTitle = 'Forbidden Action';
require_once __DIR__ . '/includes/header.php';
?>

<section class="card forbidden-box">
    <h1>Forbidden Action</h1>
    <p>Δεν έχετε δικαίωμα πρόσβασης σε αυτή τη σελίδα με τον τρέχοντα ρόλο σας.</p>
    <a class="btn btn-primary" href="<?= BASE_PATH ?>/dashboard.php">Επιστροφή στο Dashboard</a>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
