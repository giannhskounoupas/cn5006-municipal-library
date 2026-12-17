<?php
declare(strict_types=1);

/**
 * Υλοποιεί εγγραφή, σύνδεση, αποσύνδεση και διαχείριση session χρήστη.
 */
class Auth
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->startSession();
    }

    /**
     * Εκκινεί το session αν δεν είναι ήδη ενεργό.
     */
    public function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    /**
     * Εγγράφει νέο χρήστη (Μέλος ή Βιβλιοθηκονόμο) με έλεγχο ειδικού κωδικού.
     *
     * @return array{ok: bool, errors: string[]}
     */
    public function register(
        string $username,
        string $email,
        string $password,
        string $roleSelection,
        string $regCode
    ): array {
        $errors = [];

        $username = trim($username);
        $email = trim($email);
        $regCode = trim($regCode);

        if ($username === '' || mb_strlen($username) < 3 || mb_strlen($username) > 50) {
            $errors[] = 'Το όνομα χρήστη πρέπει να έχει από 3 έως 50 χαρακτήρες.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Παρακαλώ εισάγετε έγκυρη διεύθυνση email.';
        }

        if (mb_strlen($password) < 6) {
            $errors[] = 'Ο κωδικός πρόσβασης πρέπει να έχει τουλάχιστον 6 χαρακτήρες.';
        }

        $roleId = null;
        if ($roleSelection === 'member') {
            if ($regCode !== REG_CODE_MEMBER) {
                $errors[] = 'Λάθος ειδικός κωδικός εγγραφής για Μέλος.';
            } else {
                $roleId = ROLE_MEMBER;
            }
        } elseif ($roleSelection === 'librarian') {
            if ($regCode !== REG_CODE_LIBRARIAN) {
                $errors[] = 'Λάθος ειδικός κωδικός εγγραφής για Βιβλιοθηκονόμο.';
            } else {
                $roleId = ROLE_LIBRARIAN;
            }
        } else {
            $errors[] = 'Παρακαλώ επιλέξτε έγκυρο ρόλο (Μέλος ή Βιβλιοθηκονόμος).';
        }

        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        // Έλεγχος μοναδικότητας username / email
        $checkStmt = $this->db->prepare(
            'SELECT user_id FROM users WHERE username = :username OR email = :email LIMIT 1'
        );
        $checkStmt->execute([
            ':username' => $username,
            ':email'    => $email,
        ]);

        if ($checkStmt->fetch()) {
            return [
                'ok'     => false,
                'errors' => ['Υπάρχει ήδη χρήστης με αυτό το username ή email.'],
            ];
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $insertStmt = $this->db->prepare(
            'INSERT INTO users (username, email, password_hash, role_id)
             VALUES (:username, :email, :password_hash, :role_id)'
        );
        $insertStmt->execute([
            ':username'      => $username,
            ':email'         => $email,
            ':password_hash' => $passwordHash,
            ':role_id'       => $roleId,
        ]);

        return ['ok' => true, 'errors' => []];
    }

    /**
     * Ελέγχει τα στοιχεία σύνδεσης και αρχικοποιεί το session.
     *
     * @return array{ok: bool, errors: string[]}
     */
    public function login(string $email, string $password): array
    {
        $errors = [];
        $email = trim($email);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Εισάγετε έγκυρο email.';
        }

        if ($password === '') {
            $errors[] = 'Εισάγετε κωδικό πρόσβασης.';
        }

        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'SELECT user_id, username, password_hash, role_id
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            return [
                'ok'     => false,
                'errors' => ['Μη έγκυρα στοιχεία σύνδεσης (email ή κωδικός).'],
            ];
        }

        session_regenerate_id(true);
        $_SESSION['user_id']  = (int) $user['user_id'];
        $_SESSION['username'] = (string) $user['username'];
        $_SESSION['role_id']  = (int) $user['role_id'];

        return ['ok' => true, 'errors' => []];
    }

    /**
     * Καταστρέφει πλήρως το session του χρήστη.
     */
    public function logout(): void
    {
        $this->startSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * Επιστρέφει αν υπάρχει ενεργό session χρήστη.
     */
    public function isLoggedIn(): bool
    {
        $this->startSession();
        return isset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role_id']);
    }

    /**
     * Επιστρέφει το ID του συνδεδεμένου χρήστη ή 0.
     */
    public function getUserId(): int
    {
        $this->startSession();
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    /**
     * Επιστρέφει το role_id του συνδεδεμένου χρήστη ή 0.
     */
    public function getRoleId(): int
    {
        $this->startSession();
        return (int) ($_SESSION['role_id'] ?? 0);
    }

    /**
     * Επιστρέφει το username του συνδεδεμένου χρήστη ή κενό string.
     */
    public function getUsername(): string
    {
        $this->startSession();
        return (string) ($_SESSION['username'] ?? '');
    }
}
