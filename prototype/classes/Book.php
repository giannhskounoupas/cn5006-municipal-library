<?php
declare(strict_types=1);

/**
 * Διαχειρίζεται τον κατάλογο αντιτύπων βιβλίων (CRUD και αναζήτηση).
 */
class Book
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Επιστρέφει όλα τα βιβλία, προαιρετικά φιλτραρισμένα με όρο αναζήτησης.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAll(?string $search = null): array
    {
        $sql = 'SELECT * FROM books';
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $sql .= ' WHERE title LIKE :q OR author LIKE :q OR isbn LIKE :q OR copy_code LIKE :q OR category LIKE :q';
            $params[':q'] = '%' . trim($search) . '%';
        }

        $sql .= ' ORDER BY title ASC, copy_code ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Επιστρέφει ένα βιβλίο με βάση το ID ή null αν δεν υπάρχει.
     *
     * @return array<string, mixed>|null
     */
    public function getById(int $bookId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM books WHERE book_id = :id LIMIT 1');
        $stmt->execute([':id' => $bookId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Δημιουργεί νέο αντίτυπο βιβλίου μετά από βασική επικύρωση.
     *
     * @return array{ok: bool, errors: string[], book_id?: int}
     */
    public function create(
        string $title,
        string $author,
        string $isbn,
        string $copyCode,
        ?int $publicationYear,
        ?string $category
    ): array {
        $errors = $this->validate($title, $author, $isbn, $copyCode, $publicationYear, $category, null);
        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO books (title, author, isbn, copy_code, publication_year, category, is_available)
             VALUES (:title, :author, :isbn, :copy_code, :publication_year, :category, 1)'
        );
        $stmt->execute([
            ':title'            => trim($title),
            ':author'           => trim($author),
            ':isbn'             => trim($isbn),
            ':copy_code'        => trim($copyCode),
            ':publication_year' => $publicationYear,
            ':category'         => $category !== null && trim($category) !== '' ? trim($category) : null,
        ]);

        return ['ok' => true, 'errors' => [], 'book_id' => (int) $this->db->lastInsertId()];
    }

    /**
     * Ενημερώνει υπάρχον αντίτυπο βιβλίου.
     *
     * @return array{ok: bool, errors: string[]}
     */
    public function update(
        int $bookId,
        string $title,
        string $author,
        string $isbn,
        string $copyCode,
        ?int $publicationYear,
        ?string $category
    ): array {
        if ($this->getById($bookId) === null) {
            return ['ok' => false, 'errors' => ['Το βιβλίο δεν βρέθηκε.']];
        }

        $errors = $this->validate($title, $author, $isbn, $copyCode, $publicationYear, $category, $bookId);
        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'UPDATE books
             SET title = :title,
                 author = :author,
                 isbn = :isbn,
                 copy_code = :copy_code,
                 publication_year = :publication_year,
                 category = :category
             WHERE book_id = :book_id'
        );
        $stmt->execute([
            ':title'            => trim($title),
            ':author'           => trim($author),
            ':isbn'             => trim($isbn),
            ':copy_code'        => trim($copyCode),
            ':publication_year' => $publicationYear,
            ':category'         => $category !== null && trim($category) !== '' ? trim($category) : null,
            ':book_id'          => $bookId,
        ]);

        return ['ok' => true, 'errors' => []];
    }

    /**
     * Διαγράφει βιβλίο μόνο αν δεν έχει ενεργές κρατήσεις ή δανεισμούς.
     *
     * @return array{ok: bool, errors: string[]}
     */
    public function delete(int $bookId): array
    {
        if ($this->getById($bookId) === null) {
            return ['ok' => false, 'errors' => ['Το βιβλίο δεν βρέθηκε.']];
        }

        $resStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM reservations WHERE book_id = :id AND status = 'active'"
        );
        $resStmt->execute([':id' => $bookId]);
        if ((int) $resStmt->fetchColumn() > 0) {
            return ['ok' => false, 'errors' => ['Δεν μπορεί να διαγραφεί: υπάρχει ενεργή κράτηση.']];
        }

        $loanStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM loans WHERE book_id = :id AND status = 'active'"
        );
        $loanStmt->execute([':id' => $bookId]);
        if ((int) $loanStmt->fetchColumn() > 0) {
            return ['ok' => false, 'errors' => ['Δεν μπορεί να διαγραφεί: υπάρχει ενεργός δανεισμός.']];
        }

        $del = $this->db->prepare('DELETE FROM books WHERE book_id = :id');
        $del->execute([':id' => $bookId]);

        return ['ok' => true, 'errors' => []];
    }

    /**
     * Επικυρώνει τα πεδία βιβλίου και ελέγχει μοναδικότητα copy_code.
     *
     * @return string[]
     */
    private function validate(
        string $title,
        string $author,
        string $isbn,
        string $copyCode,
        ?int $publicationYear,
        ?string $category,
        ?int $excludeBookId
    ): array {
        $errors = [];
        $title = trim($title);
        $author = trim($author);
        $isbn = trim($isbn);
        $copyCode = trim($copyCode);

        if ($title === '' || mb_strlen($title) > 200) {
            $errors[] = 'Ο τίτλος είναι υποχρεωτικός (μέγιστο 200 χαρακτήρες).';
        }
        if ($author === '' || mb_strlen($author) > 150) {
            $errors[] = 'Ο συγγραφέας είναι υποχρεωτικός (μέγιστο 150 χαρακτήρες).';
        }
        if ($isbn === '' || mb_strlen($isbn) > 20) {
            $errors[] = 'Το ISBN είναι υποχρεωτικό (μέγιστο 20 χαρακτήρες).';
        }
        if ($copyCode === '' || mb_strlen($copyCode) > 40) {
            $errors[] = 'Ο κωδικός αντιτύπου είναι υποχρεωτικός (μέγιστο 40 χαρακτήρες).';
        }
        if ($publicationYear !== null && ($publicationYear < 1000 || $publicationYear > (int) date('Y') + 1)) {
            $errors[] = 'Το έτος έκδοσης δεν είναι έγκυρο.';
        }
        if ($category !== null && mb_strlen(trim($category)) > 80) {
            $errors[] = 'Η κατηγορία δεν μπορεί να υπερβαίνει τους 80 χαρακτήρες.';
        }

        $sql = 'SELECT book_id FROM books WHERE copy_code = :copy_code';
        $params = [':copy_code' => $copyCode];
        if ($excludeBookId !== null) {
            $sql .= ' AND book_id <> :exclude_id';
            $params[':exclude_id'] = $excludeBookId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetch()) {
            $errors[] = 'Ο κωδικός αντιτύπου χρησιμοποιείται ήδη.';
        }

        return $errors;
    }
}
