<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Rbac.php';
require_once __DIR__ . '/classes/Book.php';
require_once __DIR__ . '/includes/flash.php';

$db = Database::getConnection();
$auth = new Auth($db);
Rbac::requireRole($auth, [ROLE_LIBRARIAN]);

$bookService = new Book($db);
$editBook = null;
$formErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $result = $bookService->delete((int) ($_POST['book_id'] ?? 0));
        flash_set(
            $result['ok'] ? 'success' : 'error',
            $result['ok'] ? 'Το βιβλίο διαγράφηκε.' : ($result['errors'][0] ?? 'Αποτυχία διαγραφής.')
        );
        header('Location: ' . BASE_PATH . '/librarian_books.php');
        exit;
    }

    if ($action === 'save') {
        $bookId = (int) ($_POST['book_id'] ?? 0);
        $title = (string) ($_POST['title'] ?? '');
        $author = (string) ($_POST['author'] ?? '');
        $isbn = (string) ($_POST['isbn'] ?? '');
        $copyCode = (string) ($_POST['copy_code'] ?? '');
        $yearRaw = trim((string) ($_POST['publication_year'] ?? ''));
        $publicationYear = $yearRaw === '' ? null : (int) $yearRaw;
        $category = (string) ($_POST['category'] ?? '');

        if ($bookId > 0) {
            $result = $bookService->update($bookId, $title, $author, $isbn, $copyCode, $publicationYear, $category);
            if ($result['ok']) {
                flash_set('success', 'Το βιβλίο ενημερώθηκε.');
                header('Location: ' . BASE_PATH . '/librarian_books.php');
                exit;
            }
            $formErrors = $result['errors'];
            $editBook = [
                'book_id' => $bookId,
                'title' => $title,
                'author' => $author,
                'isbn' => $isbn,
                'copy_code' => $copyCode,
                'publication_year' => $publicationYear,
                'category' => $category,
            ];
        } else {
            $result = $bookService->create($title, $author, $isbn, $copyCode, $publicationYear, $category);
            if ($result['ok']) {
                flash_set('success', 'Το βιβλίο προστέθηκε στον κατάλογο.');
                header('Location: ' . BASE_PATH . '/librarian_books.php');
                exit;
            }
            $formErrors = $result['errors'];
            $editBook = [
                'book_id' => 0,
                'title' => $title,
                'author' => $author,
                'isbn' => $isbn,
                'copy_code' => $copyCode,
                'publication_year' => $publicationYear,
                'category' => $category,
            ];
        }
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
if ($editBook === null && $editId > 0) {
    $editBook = $bookService->getById($editId);
    if ($editBook === null) {
        flash_set('error', 'Το βιβλίο προς επεξεργασία δεν βρέθηκε.');
        header('Location: ' . BASE_PATH . '/librarian_books.php');
        exit;
    }
}

$books = $bookService->listAll();
$isEditing = is_array($editBook) && (int) ($editBook['book_id'] ?? 0) > 0;

$pageTitle = 'Διαχείριση Βιβλίων — Δημοτική Βιβλιοθήκη';
require_once __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h1>Διαχείριση Βιβλίων</h1>
    <p class="muted">Προσθήκη, επεξεργασία και διαγραφή αντιτύπων.</p>
    <?php flash_render(); ?>
</section>

<section class="card">
    <h2><?= $isEditing ? 'Επεξεργασία βιβλίου' : 'Προσθήκη νέου βιβλίου' ?></h2>

    <?php if (!empty($formErrors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($formErrors as $err): ?>
                    <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div id="jsBookErrors" class="alert alert-error hidden"></div>

    <form method="post" action="<?= BASE_PATH ?>/librarian_books.php" id="bookForm" class="stack-form" novalidate>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="book_id" value="<?= (int) ($editBook['book_id'] ?? 0) ?>">

        <div class="form-group">
            <label for="title">Τίτλος *</label>
            <input type="text" id="title" name="title" required maxlength="200"
                   value="<?= htmlspecialchars((string) ($editBook['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="form-group">
            <label for="author">Συγγραφέας *</label>
            <input type="text" id="author" name="author" required maxlength="150"
                   value="<?= htmlspecialchars((string) ($editBook['author'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="form-group">
            <label for="isbn">ISBN *</label>
            <input type="text" id="isbn" name="isbn" required maxlength="20"
                   value="<?= htmlspecialchars((string) ($editBook['isbn'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="form-group">
            <label for="copy_code">Κωδικός αντιτύπου *</label>
            <input type="text" id="copy_code" name="copy_code" required maxlength="40"
                   value="<?= htmlspecialchars((string) ($editBook['copy_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="publication_year">Έτος έκδοσης</label>
                <input type="number" id="publication_year" name="publication_year" min="1000" max="<?= (int) date('Y') + 1 ?>"
                       value="<?= htmlspecialchars((string) ($editBook['publication_year'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group">
                <label for="category">Κατηγορία</label>
                <input type="text" id="category" name="category" maxlength="80"
                       value="<?= htmlspecialchars((string) ($editBook['category'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-touch">
                <?= $isEditing ? 'Αποθήκευση αλλαγών' : 'Προσθήκη βιβλίου' ?>
            </button>
            <?php if ($isEditing): ?>
                <a class="btn btn-outline btn-touch" href="<?= BASE_PATH ?>/librarian_books.php">Ακύρωση</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <h2>Κατάλογος αντιτύπων</h2>
    <?php if (empty($books)): ?>
        <p>Δεν υπάρχουν βιβλία.</p>
    <?php else: ?>
        <div class="data-list" role="list">
            <?php foreach ($books as $book): ?>
                <article class="data-card" role="listitem">
                    <div class="data-card-body">
                        <h3 class="data-card-title"><?= htmlspecialchars((string) $book['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><strong>Συγγραφέας:</strong> <?= htmlspecialchars((string) $book['author'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>ISBN:</strong> <?= htmlspecialchars((string) $book['isbn'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p><strong>Αντίτυπο:</strong> <?= htmlspecialchars((string) $book['copy_code'], ENT_QUOTES, 'UTF-8') ?></p>
                        <p>
                            <span class="badge <?= (int) $book['is_available'] === 1 ? 'badge-ok' : 'badge-off' ?>">
                                <?= (int) $book['is_available'] === 1 ? 'Διαθέσιμο' : 'Μη διαθέσιμο' ?>
                            </span>
                        </p>
                    </div>
                    <div class="data-card-actions">
                        <a class="btn btn-outline btn-touch"
                           href="<?= BASE_PATH ?>/librarian_books.php?edit=<?= (int) $book['book_id'] ?>">Επεξεργασία</a>
                        <form method="post" action="<?= BASE_PATH ?>/librarian_books.php"
                              onsubmit="return confirm('Να διαγραφεί το αντίτυπο;');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="book_id" value="<?= (int) $book['book_id'] ?>">
                            <button type="submit" class="btn btn-danger btn-touch">Διαγραφή</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<p><a class="btn btn-outline" href="<?= BASE_PATH ?>/dashboard.php">← Επιστροφή στο Dashboard</a></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
