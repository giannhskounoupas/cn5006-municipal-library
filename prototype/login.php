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
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = (string) ($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    $result = $auth->login($email, $password);
    if ($result['ok']) {
        header('Location: ' . BASE_PATH . '/dashboard.php');
        exit;
    }

    $errors = $result['errors'];
}

$pageTitle = 'Σύνδεση Χρήστη — Δημοτική Βιβλιοθήκη';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-wrapper">
    <div class="card auth-card">
        <h1>Σύνδεση</h1>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="alert alert-error hidden" id="jsLoginErrors"></div>

        <form method="post" action="" id="loginForm" novalidate>
            <div class="form-group">
                <label for="login_email">Email</label>
                <input
                    type="email"
                    id="login_email"
                    name="email"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="login_password">Password</label>
                <input
                    type="password"
                    id="login_password"
                    name="password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-full">Σύνδεση</button>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
