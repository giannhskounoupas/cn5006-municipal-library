<?php
declare(strict_types=1);

/**
 * Διαχειρίζεται κρατήσεις βιβλίων από μέλη και προβολή τους από βιβλιοθηκονόμους.
 */
class Reservation
{
    private PDO $db;

    /** Διάρκεια ενεργής κράτησης σε ημέρες. */
    public const EXPIRY_DAYS = 3;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Δημιουργεί κράτηση για διαθέσιμο αντίτυπο (μόνο ένα active ανά βιβλίο).
     *
     * @return array{ok: bool, errors: string[]}
     */
    public function create(int $userId, int $bookId): array
    {
        $bookStmt = $this->db->prepare(
            'SELECT book_id, is_available FROM books WHERE book_id = :id LIMIT 1'
        );
        $bookStmt->execute([':id' => $bookId]);
        $book = $bookStmt->fetch();

        if (!$book) {
            return ['ok' => false, 'errors' => ['Το βιβλίο δεν βρέθηκε.']];
        }

        if ((int) $book['is_available'] !== 1) {
            return ['ok' => false, 'errors' => ['Το βιβλίο δεν είναι διαθέσιμο για κράτηση.']];
        }

        $activeStmt = $this->db->prepare(
            "SELECT reservation_id FROM reservations
             WHERE book_id = :book_id AND status = 'active'
             LIMIT 1"
        );
        $activeStmt->execute([':book_id' => $bookId]);
        if ($activeStmt->fetch()) {
            return ['ok' => false, 'errors' => ['Υπάρχει ήδη ενεργή κράτηση για αυτό το αντίτυπο.']];
        }

        $ownStmt = $this->db->prepare(
            "SELECT reservation_id FROM reservations
             WHERE user_id = :user_id AND book_id = :book_id AND status = 'active'
             LIMIT 1"
        );
        $ownStmt->execute([':user_id' => $userId, ':book_id' => $bookId]);
        if ($ownStmt->fetch()) {
            return ['ok' => false, 'errors' => ['Έχετε ήδη ενεργή κράτηση για αυτό το βιβλίο.']];
        }

        $expiresAt = (new DateTimeImmutable('now'))
            ->modify('+' . self::EXPIRY_DAYS . ' days')
            ->format('Y-m-d H:i:s');

        $insert = $this->db->prepare(
            'INSERT INTO reservations (user_id, book_id, expires_at, status)
             VALUES (:user_id, :book_id, :expires_at, \'active\')'
        );
        $insert->execute([
            ':user_id'    => $userId,
            ':book_id'    => $bookId,
            ':expires_at' => $expiresAt,
        ]);

        return ['ok' => true, 'errors' => []];
    }

    /**
     * Ακυρώνει ενεργή κράτηση μόνο αν ανήκει στον συγκεκριμένο χρήστη.
     *
     * @return array{ok: bool, errors: string[]}
     */
    public function cancelOwn(int $userId, int $reservationId): array
    {
        $stmt = $this->db->prepare(
            "SELECT reservation_id, user_id, status
             FROM reservations
             WHERE reservation_id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $reservationId]);
        $row = $stmt->fetch();

        if (!$row) {
            return ['ok' => false, 'errors' => ['Η κράτηση δεν βρέθηκε.']];
        }
        if ((int) $row['user_id'] !== $userId) {
            return ['ok' => false, 'errors' => ['Δεν επιτρέπεται ακύρωση κράτησης άλλου μέλους.']];
        }
        if ((string) $row['status'] !== 'active') {
            return ['ok' => false, 'errors' => ['Μόνο ενεργές κρατήσεις μπορούν να ακυρωθούν.']];
        }

        $upd = $this->db->prepare(
            "UPDATE reservations SET status = 'cancelled' WHERE reservation_id = :id"
        );
        $upd->execute([':id' => $reservationId]);

        return ['ok' => true, 'errors' => []];
    }

    /**
     * Επιστρέφει τις κρατήσεις ενός μέλους (με στοιχεία βιβλίου).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, b.title, b.author, b.copy_code, b.isbn
             FROM reservations r
             INNER JOIN books b ON b.book_id = r.book_id
             WHERE r.user_id = :user_id
             ORDER BY r.reserved_at DESC"
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Επιστρέφει όλες τις κρατήσεις (για βιβλιοθηκονόμο), προαιρετικά μόνο active.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAll(bool $activeOnly = true): array
    {
        $sql = "SELECT r.*, b.title, b.author, b.copy_code, u.username, u.email
                FROM reservations r
                INNER JOIN books b ON b.book_id = r.book_id
                INNER JOIN users u ON u.user_id = r.user_id";
        if ($activeOnly) {
            $sql .= " WHERE r.status = 'active'";
        }
        $sql .= ' ORDER BY r.reserved_at ASC';

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Επιστρέφει μία κράτηση με στοιχεία βιβλίου/μέλους ή null.
     *
     * @return array<string, mixed>|null
     */
    public function getById(int $reservationId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*, b.title, b.author, b.copy_code, b.is_available, u.username
             FROM reservations r
             INNER JOIN books b ON b.book_id = r.book_id
             INNER JOIN users u ON u.user_id = r.user_id
             WHERE r.reservation_id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => $reservationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
