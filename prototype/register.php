<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';

$auth = new Auth(Database::getConnection());

if ($auth->isLoggedIn()) {
    header('Location: ' . BASE_PATH . '/dashboard.php');
    exit;
}

$errors = [];
$successMessage = '';
$username = '';
$email = '';
$roleSelection = 'member';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username      = (string) ($_POST['username'] ?? '');
    $email         = (string) ($_POST['email'] ?? '');
    $password      = (string) ($_POST['password'] ?? '');
    $roleSelection = (string) ($_POST['role'] ?? 'member');
    $regCode       = (string) ($_POST['reg_code'] ?? '');

    $result = $auth->register($username, $email, $password, $roleSelection, $regCode);

    if ($result['ok']) {
        $successMessage = 'Η εγγραφή ολοκληρώθηκε με επιτυχία. Μπορείτε τώρα να συνδεθείτε.';
        $username = '';
        $email = '';
        $roleSelection = 'member';
    } else {
        $errors = $result['errors'];
    }
}

$pageTitle = 'Εγγραφή Χρήστη — Δημοτική Βιβλιοθήκη';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
    <div class="card auth-card">
        <h1>Εγγραφή Χρήστη</h1>

        <?php if ($successMessage !== ''): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>
                <a href="<?= BASE_PATH ?>/login.php">Μετάβαση στη σύνδεση</a>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" id="serverErrors">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="alert alert-error hidden" id="jsFormErrors"></div>

        <form method="post" action="" id="registerForm" novalidate>
            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                    required
                    minlength="3"
                    maxlength="50"
                >
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    minlength="6"
                >
            </div>

            <div class="form-group">
                <label for="role">Ρόλος</label>
                <select id="role" name="role" required>
                    <option value="member" <?= $roleSelection === 'member' ? 'selected' : '' ?>>Μέλος</option>
                    <option value="librarian" <?= $roleSelection === 'librarian' ? 'selected' : '' ?>>Βιβλιοθηκονόμος</option>
                </select>
            </div>

            <div class="form-group">
                <label for="reg_code">Ειδικός Κωδικός Εγγραφής</label>
                <input
                    type="text"
                    id="reg_code"
                    name="reg_code"
                    required
                    autocomplete="off"
                >
                <small class="help-text" id="roleCodeHint"></small>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Ολοκλήρωση Εγγραφής</button>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
