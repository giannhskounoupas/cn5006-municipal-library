<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Rbac.php';
require_once __DIR__ . '/classes/Book.php';
require_once __DIR__ . '/classes/Reservation.php';
require_once __DIR__ . '/includes/flash.php';

$db = Database::getConnection();
$auth = new Auth($db);
Rbac::requireRole($auth, [ROLE_MEMBER]);

$bookService = new Book($db);
$reservationService = new Reservation($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reserve') {
    $bookId = (int) ($_POST['book_id'] ?? 0);
    $result = $reservationService->create($auth->getUserId(), $bookId);
    if ($result['ok']) {
        flash_set('success', 'Η κράτηση καταχωρήθηκε επιτυχώς (ισχύει για 3 ημέρες).');
    } else {
        flash_set('error', $result['errors'][0] ?? 'Αποτυχία κράτησης.');
    }
    header('Location: ' . BASE_PATH . '/member_catalog.php');
    exit;
}

$search = trim((string) ($_GET['q'] ?? ''));
$books = $bookService->listAll($search !== '' ? $search : null);

$pageTitle = 'Κατάλογος Βιβλίων — Δημοτική Βιβλιοθήκη';
require_once __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h1>Κατάλογος Βιβλίων</h1>
    <p class="muted">Προβολή αντιτύπων και κράτηση διαθέσιμων βιβλίων.</p>
    <?php flash_render(); ?>

    <form method="get" action="<?= BASE_PATH ?>/member_catalog.php" class="search-form" role="search">
        <label for="q" class="sr-only">Αναζήτηση</label>
        <input
            type="search"
            id="q"
            name="q"
            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="Τίτλος, συγγραφέας, ISBN…"
            autocomplete="off"
        >
        <button type="submit" class="btn btn-primary">Αναζήτηση</button>
    </form>
</section>

<section class="card">
    <?php if (empty($books)): ?>
        <p>Δεν βρέθηκαν βιβλία.</p>
    <?php else: ?>
        <div class="data-list" role="list">
            <?php foreach ($books as $book): ?>
                <article class="data-card" role="listitem">
                    <div class="data-card-body">
                        <h2 class="data-card-title"><?= htmlspecialchars((string) $book['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><strong>Συγγραφέας:</strong> <?= htmlspecialchars((string) $book['author'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>ISBN:</strong> <?= htmlspecialchars((string) $book['isbn'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Αντίτυπο:</strong> <?= htmlspecialchars((string) $book['copy_code'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php if (!empty($book['category'])): ?>
                            <p><strong>Κατηγορία:</strong> <?= htmlspecialchars((string) $book['category'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <p>
                            <span class="badge <?= (int) $book['is_available'] === 1 ? 'badge-ok' : 'badge-off' ?>">
                                <?= (int) $book['is_available'] === 1 ? 'Διαθέσιμο' : 'Μη διαθέσιμο' ?>
                            </span>
                        </p>
                    </div>
                    <div class="data-card-actions">
                        <?php if ((int) $book['is_available'] === 1): ?>
                            <form method="post" action="<?= BASE_PATH ?>/member_catalog.php">
                                <input type="hidden" name="action" value="reserve">
                                <input type="hidden" name="book_id" value="<?= (int) $book['book_id'] ?>">
                                <button type="submit" class="btn btn-primary btn-touch">Κράτηση</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="btn btn-outline btn-touch" disabled>Μη διαθέσιμο</button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<p><a class="btn btn-outline" href="<?= BASE_PATH ?>/dashboard.php">← Επιστροφή στο Dashboard</a></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
