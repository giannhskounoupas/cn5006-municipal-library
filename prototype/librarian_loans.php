<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Rbac.php';
require_once __DIR__ . '/classes/Reservation.php';
require_once __DIR__ . '/classes/Loan.php';
require_once __DIR__ . '/includes/flash.php';

$db = Database::getConnection();
$auth = new Auth($db);
Rbac::requireRole($auth, [ROLE_LIBRARIAN]);

$reservationService = new Reservation($db);
$loanService = new Loan($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'fulfill') {
        $reservationId = (int) ($_POST['reservation_id'] ?? 0);
        $result = $loanService->createFromReservation($reservationId, $auth->getUserId());
        flash_set(
            $result['ok'] ? 'success' : 'error',
            $result['ok']
                ? 'Ο δανεισμός καταχωρήθηκε (προθεσμία 14 ημερών). Το βιβλίο σημάνθηκε μη διαθέσιμο.'
                : ($result['errors'][0] ?? 'Αποτυχία καταχώρισης δανεισμού.')
        );
        header('Location: ' . BASE_PATH . '/librarian_loans.php');
        exit;
    }

    if ($action === 'return') {
        $loanId = (int) ($_POST['loan_id'] ?? 0);
        $result = $loanService->returnLoan($loanId);
        flash_set(
            $result['ok'] ? 'success' : 'error',
            $result['ok']
                ? 'Η επιστροφή καταχωρήθηκε. Το βιβλίο είναι ξανά διαθέσιμο.'
                : ($result['errors'][0] ?? 'Αποτυχία επιστροφής.')
        );
        header('Location: ' . BASE_PATH . '/librarian_loans.php');
        exit;
    }
}

$activeReservations = $reservationService->listAll(true);
$activeLoans = $loanService->listAllActive();

$pageTitle = 'Δανεισμοί & Κρατήσεις — Δημοτική Βιβλιοθήκη';
require_once __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h1>Δανεισμοί &amp; Κρατήσεις</h1>
    <p class="muted">Προβολή κρατήσεων μελών, καταχώριση δανεισμών και επιστροφών.</p>
    <?php flash_render(); ?>
</section>

<section class="card">
    <h2>Ενεργές κρατήσεις μελών</h2>
    <?php if (empty($activeReservations)): ?>
        <p>Δεν υπάρχουν ενεργές κρατήσεις.</p>
    <?php else: ?>
        <div class="data-list" role="list">
            <?php foreach ($activeReservations as $row): ?>
                <article class="data-card" role="listitem">
                    <div class="data-card-body">
                        <h3 class="data-card-title"><?= htmlspecialchars((string) $row['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><strong>Αντίτυπο:</strong> <?= htmlspecialchars((string) $row['copy_code'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Μέλος:</strong> <?= htmlspecialchars((string) $row['username'], ENT_QUOTES, 'UTF-8') ?>
                            (<?= htmlspecialchars((string) $row['email'], ENT_QUOTES, 'UTF-8') ?>)</p>
                        <p><strong>Κράτηση:</strong> <?= htmlspecialchars((string) $row['reserved_at'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Λήξη:</strong> <?= htmlspecialchars((string) $row['expires_at'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="data-card-actions">
                        <form method="post" action="<?= BASE_PATH ?>/librarian_loans.php"
                              onsubmit="return confirm('Να καταχωρηθεί δανεισμός από αυτή την κράτηση;');">
                            <input type="hidden" name="action" value="fulfill">
                            <input type="hidden" name="reservation_id" value="<?= (int) $row['reservation_id'] ?>">
                            <button type="submit" class="btn btn-primary btn-touch">Καταχώριση δανεισμού</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Ενεργοί δανεισμοί</h2>
    <?php if (empty($activeLoans)): ?>
        <p>Δεν υπάρχουν ενεργοί δανεισμοί.</p>
    <?php else: ?>
        <div class="data-list" role="list">
            <?php foreach ($activeLoans as $loan): ?>
                <article class="data-card" role="listitem">
                    <div class="data-card-body">
                        <h3 class="data-card-title"><?= htmlspecialchars((string) $loan['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><strong>Αντίτυπο:</strong> <?= htmlspecialchars((string) $loan['copy_code'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Μέλος:</strong> <?= htmlspecialchars((string) $loan['username'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Δανείστηκε:</strong> <?= htmlspecialchars((string) $loan['borrowed_at'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Προθεσμία επιστροφής:</strong> <?= htmlspecialchars((string) $loan['due_at'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p>
                            <span class="badge badge-<?= htmlspecialchars((string) $loan['status'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string) $loan['status'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </p>
                    </div>
                    <div class="data-card-actions">
                        <form method="post" action="<?= BASE_PATH ?>/librarian_loans.php"
                              onsubmit="return confirm('Να καταχωρηθεί η επιστροφή;');">
                            <input type="hidden" name="action" value="return">
                            <input type="hidden" name="loan_id" value="<?= (int) $loan['loan_id'] ?>">
                            <button type="submit" class="btn btn-primary btn-touch">Επιστροφή</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<p><a class="btn btn-outline" href="<?= BASE_PATH ?>/dashboard.php">← Επιστροφή στο Dashboard</a></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
