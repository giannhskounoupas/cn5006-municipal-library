<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Rbac.php';
require_once __DIR__ . '/classes/Loan.php';
require_once __DIR__ . '/includes/flash.php';

$db = Database::getConnection();
$auth = new Auth($db);
Rbac::requireRole($auth, [ROLE_MEMBER]);

$loanService = new Loan($db);
$activeLoans = $loanService->listActiveByUser($auth->getUserId());
$history = $loanService->listHistoryByUser($auth->getUserId());

$pageTitle = 'Οι Δανεισμοί μου — Δημοτική Βιβλιοθήκη';
require_once __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h1>Οι Δανεισμοί μου</h1>
    <p class="muted">Ενεργοί δανεισμοί με ημερομηνίες επιστροφής και ιστορικό.</p>
    <?php flash_render(); ?>
</section>

<section class="card">
    <h2>Ενεργοί δανεισμοί</h2>
    <?php if (empty($activeLoans)): ?>
        <p>Δεν έχετε ενεργούς δανεισμούς.</p>
    <?php else: ?>
        <div class="data-list" role="list">
            <?php foreach ($activeLoans as $loan): ?>
                <article class="data-card" role="listitem">
                    <div class="data-card-body">
                        <h3 class="data-card-title"><?= htmlspecialchars((string) $loan['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><strong>Συγγραφέας:</strong> <?= htmlspecialchars((string) $loan['author'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Αντίτυπο:</strong> <?= htmlspecialchars((string) $loan['copy_code'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Ημ/νία δανεισμού:</strong> <?= htmlspecialchars((string) $loan['borrowed_at'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Ημ/νία επιστροφής:</strong> <?= htmlspecialchars((string) $loan['due_at'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p>
                            <span class="badge badge-<?= htmlspecialchars((string) $loan['status'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string) $loan['status'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Ιστορικό δανεισμών</h2>
    <?php if (empty($history)): ?>
        <p>Δεν υπάρχει ιστορικό επιστροφών.</p>
    <?php else: ?>
        <div class="data-list" role="list">
            <?php foreach ($history as $loan): ?>
                <article class="data-card" role="listitem">
                    <div class="data-card-body">
                        <h3 class="data-card-title"><?= htmlspecialchars((string) $loan['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><strong>Αντίτυπο:</strong> <?= htmlspecialchars((string) $loan['copy_code'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Δανείστηκε:</strong> <?= htmlspecialchars((string) $loan['borrowed_at'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Επεστράφη:</strong> <?= htmlspecialchars((string) ($loan['returned_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p><span class="badge badge-returned">returned</span></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<p><a class="btn btn-outline" href="<?= BASE_PATH ?>/dashboard.php">← Επιστροφή στο Dashboard</a></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
