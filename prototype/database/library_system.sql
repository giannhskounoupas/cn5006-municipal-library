-- CN5006 — Δημοτική Βιβλιοθήκη (Μέρος Β')
-- Αυτοτελές export: δημιουργεί βάση, πίνακες, ρόλους και δείγματα βιβλίων.
-- Οι χρήστες δημιουργούνται μέσω της φόρμας εγγραφής της εφαρμογής
-- (κωδικοί ρόλου: MEMB2026 για μέλος, LIBR2026 για βιβλιοθηκονόμο).

DROP DATABASE IF EXISTS municipal_library_db;

CREATE DATABASE municipal_library_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE municipal_library_db;

-- 1. Πίνακας Ρόλων (RBAC)
CREATE TABLE roles (
    role_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(30) NOT NULL UNIQUE,
    description VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

-- 2. Πίνακας Χρηστών
CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role
        FOREIGN KEY (role_id) REFERENCES roles(role_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 3. Πίνακας Βιβλίων (κάθε εγγραφή = ένα φυσικό αντίτυπο)
CREATE TABLE books (
    book_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) NOT NULL,
    isbn VARCHAR(20) NOT NULL,
    copy_code VARCHAR(40) NOT NULL UNIQUE,
    publication_year SMALLINT UNSIGNED NULL,
    category VARCHAR(80) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Πίνακας Κρατήσεων
-- status: active → fulfilled (όταν γίνει δανεισμός) | cancelled | expired
-- expires_at: προθεσμία κράτησης (προεπιλογή εφαρμογής: +3 ημέρες)
CREATE TABLE reservations (
    reservation_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    book_id INT UNSIGNED NOT NULL,
    reserved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    status ENUM('active', 'fulfilled', 'cancelled', 'expired') NOT NULL DEFAULT 'active',
    CONSTRAINT fk_reservations_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_reservations_book
        FOREIGN KEY (book_id) REFERENCES books(book_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. Πίνακας Δανεισμών
-- Δημιουργείται από ενεργή κράτηση· επιστροφή → is_available = 1 στο books
-- due_at: προθεσμία επιστροφής (προεπιλογή εφαρμογής: +14 ημέρες)
CREATE TABLE loans (
    loan_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    book_id INT UNSIGNED NOT NULL,
    librarian_id INT UNSIGNED NULL,
    borrowed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    due_at DATETIME NOT NULL,
    returned_at DATETIME NULL,
    status ENUM('active', 'returned', 'overdue') NOT NULL DEFAULT 'active',
    CONSTRAINT fk_loans_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_loans_book
        FOREIGN KEY (book_id) REFERENCES books(book_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_loans_librarian
        FOREIGN KEY (librarian_id) REFERENCES users(user_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- Αρχικοί ρόλοι
INSERT INTO roles (role_id, role_name, description) VALUES
(1, 'member', 'Μέλος δημοτικής βιβλιοθήκης'),
(2, 'librarian', 'Βιβλιοθηκονόμος δημοτικής βιβλιοθήκης');

-- Demo χρήστες (μόνο για τοπικές δοκιμές — όχι πραγματικοί κωδικοί παραγωγής)
-- member@library.local / Member123!
-- librarian@library.local / Librarian123!
INSERT INTO users (username, email, password_hash, role_id) VALUES
('demo_member', 'member@library.local', '$2y$10$HkcK8Orhe5y5S1CkDIZHaO..9PhTOizm/3BViFN5bL08qG6ouPdcS', 1),
('demo_librarian', 'librarian@library.local', '$2y$10$9U6MYUUDr0IjBdWJYXx5QOMdvhFy/G5FBAF7B5n58DjkjGF4Y9aN6', 2);

-- Δείγματα αντιτύπων για δοκιμές Μέρος Β'
INSERT INTO books (title, author, isbn, copy_code, publication_year, category, is_available) VALUES
('Clean Code', 'Robert C. Martin', '9780132350884', 'LIB-CC-001', 2008, 'Πληροφορική', 1),
('Clean Code', 'Robert C. Martin', '9780132350884', 'LIB-CC-002', 2008, 'Πληροφορική', 1),
('Database System Concepts', 'Abraham Silberschatz', '9780078022159', 'LIB-DB-001', 2019, 'Βάσεις Δεδομένων', 1),
('Introduction to Algorithms', 'Thomas H. Cormen', '9780262046305', 'LIB-ALG-001', 2022, 'Πληροφορική', 1),
('Design Patterns', 'Erich Gamma', '9780201633610', 'LIB-DP-001', 1994, 'Πληροφορική', 1),
('The Pragmatic Programmer', 'Andrew Hunt', '9780135957059', 'LIB-PP-001', 2019, 'Πληροφορική', 1),
('Ελληνική Μυθολογία', 'Νίκος Τσιφόρος', '9789604612345', 'LIB-MYTH-001', 2015, 'Λογοτεχνία', 1),
('Ιστορία της Τέχνης', 'E.H. Gombrich', '9780714832470', 'LIB-ART-001', 1995, 'Τέχνες', 1);
