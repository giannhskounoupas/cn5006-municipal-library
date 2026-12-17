<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Rbac.php';
require_once __DIR__ . '/classes/Reservation.php';
require_once __DIR__ . '/includes/flash.php';

$db = Database::getConnection();
$auth = new Auth($db);
Rbac::requireRole($auth, [ROLE_MEMBER]);

$reservationService = new Reservation($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $reservationId = (int) ($_POST['reservation_id'] ?? 0);
    $result = $reservationService->cancelOwn($auth->getUserId(), $reservationId);
    if ($result['ok']) {
        flash_set('success', 'Η κράτηση ακυρώθηκε.');
    } else {
        flash_set('error', $result['errors'][0] ?? 'Αποτυχία ακύρωσης.');
    }
    header('Location: ' . BASE_PATH . '/member_reservations.php');
    exit;
}

$reservations = $reservationService->listByUser($auth->getUserId());

$pageTitle = 'Οι Κρατήσεις μου — Δημοτική Βιβλιοθήκη';
require_once __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h1>Οι Κρατήσεις μου</h1>
    <p class="muted">Προβολή και ακύρωση των δικών σας κρατήσεων.</p>
    <?php flash_render(); ?>
</section>

<section class="card">
    <?php if (empty($reservations)): ?>
        <p>Δεν έχετε κρατήσεις. <a href="<?= BASE_PATH ?>/member_catalog.php">Δείτε τον κατάλογο</a>.</p>
    <?php else: ?>
        <div class="data-list" role="list">
            <?php foreach ($reservations as $row): ?>
                <article class="data-card" role="listitem">
                    <div class="data-card-body">
                        <h2 class="data-card-title"><?= htmlspecialchars((string) $row['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><strong>Συγγραφέας:</strong> <?= htmlspecialchars((string) $row['author'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Αντίτυπο:</strong> <?= htmlspecialchars((string) $row['copy_code'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Ημ/νία κράτησης:</strong> <?= htmlspecialchars((string) $row['reserved_at'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Λήξη:</strong> <?= htmlspecialchars((string) $row['expires_at'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p>
                            <span class="badge badge-<?= htmlspecialchars((string) $row['status'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string) $row['status'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </p>
                    </div>
                    <div class="data-card-actions">
                        <?php if ((string) $row['status'] === 'active'): ?>
                            <form method="post" action="<?= BASE_PATH ?>/member_reservations.php"
                                  onsubmit="return confirm('Να ακυρωθεί η κράτηση;');">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="reservation_id" value="<?= (int) $row['reservation_id'] ?>">
                                <button type="submit" class="btn btn-danger btn-touch">Ακύρωση</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<p><a class="btn btn-outline" href="<?= BASE_PATH ?>/dashboard.php">← Επιστροφή στο Dashboard</a></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
