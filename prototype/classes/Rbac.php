<?php
declare(strict_types=1);

/**
 * Διαχειρίζεται τον έλεγχο πρόσβασης βάσει ρόλου (RBAC) και το μενού πλοήγησης.
 */
class Rbac
{
    /**
     * Απαιτεί συνδεδεμένο χρήστη· αλλιώς ανακατευθύνει στη σελίδα σύνδεσης.
     */
    public static function requireLogin(Auth $auth): void
    {
        if (!$auth->isLoggedIn()) {
            header('Location: ' . BASE_PATH . '/login.php');
            exit;
        }
    }

    /**
     * Ελέγχει αν ο τρέχων χρήστης έχει έναν από τους επιτρεπόμενους ρόλους.
     * Σε απόπειρα πρόσβασης σε σελίδα άλλου ρόλου εμφανίζει "Forbidden Action".
     *
     * @param int[] $allowedRoleIds
     */
    public static function requireRole(Auth $auth, array $allowedRoleIds): void
    {
        self::requireLogin($auth);
        $currentRoleId = (int) ($_SESSION['role_id'] ?? 0);

        if (!in_array($currentRoleId, $allowedRoleIds, true)) {
            http_response_code(403);
            require __DIR__ . '/../forbidden.php';
            exit;
        }
    }

    /**
     * Επιστρέφει ανθρώπινη ετικέτα ρόλου.
     */
    public static function getRoleLabel(int $roleId): string
    {
        return match ($roleId) {
            ROLE_MEMBER    => 'Μέλος',
            ROLE_LIBRARIAN => 'Βιβλιοθηκονόμος',
            default        => 'Άγνωστος Ρόλος',
        };
    }

    /**
     * Επιστρέφει τις επιλογές μενού ανάλογα με τον ρόλο.
     *
     * @return array<int, array{label: string, url: string}>
     */
    public static function getMenuForRole(int $roleId): array
    {
        $common = [
            ['label' => 'Αρχική Dashboard', 'url' => BASE_PATH . '/dashboard.php'],
        ];

        if ($roleId === ROLE_MEMBER) {
            return array_merge($common, [
                ['label' => 'Κατάλογος Βιβλίων', 'url' => BASE_PATH . '/member_catalog.php'],
                ['label' => 'Οι Κρατήσεις μου', 'url' => BASE_PATH . '/member_reservations.php'],
                ['label' => 'Οι Δανεισμοί μου', 'url' => BASE_PATH . '/member_loans.php'],
            ]);
        }

        if ($roleId === ROLE_LIBRARIAN) {
            return array_merge($common, [
                ['label' => 'Διαχείριση Βιβλίων', 'url' => BASE_PATH . '/librarian_books.php'],
                ['label' => 'Δανεισμοί & Κρατήσεις', 'url' => BASE_PATH . '/librarian_loans.php'],
            ]);
        }

        return $common;
    }
}
