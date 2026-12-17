<?php
declare(strict_types=1);

/**
 * Διαχειρίζεται δανεισμούς: καταχώριση από κράτηση, επιστροφές και ιστορικό.
 */
class Loan
{
    private PDO $db;

    /** Διάρκεια δανεισμού σε ημέρες. */
    public const LOAN_DAYS = 14;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Καταχωρεί δανεισμό με βάση ενεργή κράτηση και ενημερώνει διαθεσιμότητα βιβλίου.
     *
     * @return array{ok: bool, errors: string[]}
     */
    public function createFromReservation(int $reservationId, int $librarianId): array
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT r.reservation_id, r.user_id, r.book_id, r.status, b.is_available
                 FROM reservations r
                 INNER JOIN books b ON b.book_id = r.book_id
                 WHERE r.reservation_id = :id
                 FOR UPDATE"
            );
            $stmt->execute([':id' => $reservationId]);
            $row = $stmt->fetch();

            if (!$row) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['Η κράτηση δεν βρέθηκε.']];
            }
            if ((string) $row['status'] !== 'active') {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['Μόνο ενεργές κρατήσεις μπορούν να μετατραπούν σε δανεισμό.']];
            }

            $activeLoan = $this->db->prepare(
                "SELECT loan_id FROM loans WHERE book_id = :book_id AND status = 'active' LIMIT 1"
            );
            $activeLoan->execute([':book_id' => (int) $row['book_id']]);
            if ($activeLoan->fetch()) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['Το βιβλίο έχει ήδη ενεργό δανεισμό.']];
            }

            $dueAt = (new DateTimeImmutable('now'))
                ->modify('+' . self::LOAN_DAYS . ' days')
                ->format('Y-m-d H:i:s');

            $loanInsert = $this->db->prepare(
                'INSERT INTO loans (user_id, book_id, librarian_id, due_at, status)
                 VALUES (:user_id, :book_id, :librarian_id, :due_at, \'active\')'
            );
            $loanInsert->execute([
                ':user_id'      => (int) $row['user_id'],
                ':book_id'      => (int) $row['book_id'],
                ':librarian_id' => $librarianId,
                ':due_at'       => $dueAt,
            ]);

            $resUpd = $this->db->prepare(
                "UPDATE reservations SET status = 'fulfilled' WHERE reservation_id = :id"
            );
            $resUpd->execute([':id' => $reservationId]);

            $bookUpd = $this->db->prepare(
                'UPDATE books SET is_available = 0 WHERE book_id = :book_id'
            );
            $bookUpd->execute([':book_id' => (int) $row['book_id']]);

            $this->db->commit();
            return ['ok' => true, 'errors' => []];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'errors' => ['Αποτυχία καταχώρισης δανεισμού. Δοκιμάστε ξανά.']];
        }
    }

    /**
     * Καταχωρεί επιστροφή: ενημερώνει τον δανεισμό και επαναφέρει τη διαθεσιμότητα.
     *
     * @return array{ok: bool, errors: string[]}
     */
    public function returnLoan(int $loanId): array
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "SELECT loan_id, book_id, status FROM loans WHERE loan_id = :id FOR UPDATE"
            );
            $stmt->execute([':id' => $loanId]);
            $loan = $stmt->fetch();

            if (!$loan) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['Ο δανεισμός δεν βρέθηκε.']];
            }
            if ((string) $loan['status'] !== 'active' && (string) $loan['status'] !== 'overdue') {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['Ο δανεισμός έχει ήδη επιστραφεί.']];
            }

            $upd = $this->db->prepare(
                "UPDATE loans
                 SET status = 'returned', returned_at = NOW()
                 WHERE loan_id = :id"
            );
            $upd->execute([':id' => $loanId]);

            $bookUpd = $this->db->prepare(
                'UPDATE books SET is_available = 1 WHERE book_id = :book_id'
            );
            $bookUpd->execute([':book_id' => (int) $loan['book_id']]);

            $this->db->commit();
            return ['ok' => true, 'errors' => []];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'errors' => ['Αποτυχία καταχώρισης επιστροφής.']];
        }
    }

    /**
     * Επιστρέφει ενεργούς δανεισμούς μέλους (με ημερομηνίες επιστροφής).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listActiveByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT l.*, b.title, b.author, b.copy_code
             FROM loans l
             INNER JOIN books b ON b.book_id = l.book_id
             WHERE l.user_id = :user_id AND l.status IN ('active', 'overdue')
             ORDER BY l.due_at ASC"
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Επιστρέφει ιστορικό δανεισμών μέλους (επιστραφέντες / παρελθόντες).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listHistoryByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT l.*, b.title, b.author, b.copy_code
             FROM loans l
             INNER JOIN books b ON b.book_id = l.book_id
             WHERE l.user_id = :user_id AND l.status = 'returned'
             ORDER BY l.returned_at DESC"
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Επιστρέφει όλους τους ενεργούς δανεισμούς για τον βιβλιοθηκονόμο.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAllActive(): array
    {
        $stmt = $this->db->query(
            "SELECT l.*, b.title, b.author, b.copy_code, u.username, u.email
             FROM loans l
             INNER JOIN books b ON b.book_id = l.book_id
             INNER JOIN users u ON u.user_id = l.user_id
             WHERE l.status IN ('active', 'overdue')
             ORDER BY l.due_at ASC"
        );
        return $stmt->fetchAll();
    }
}
