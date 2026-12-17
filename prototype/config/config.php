<?php
declare(strict_types=1);

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'municipal_library_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Κωδικοί εγγραφής ανά ρόλο (σύμφωνα με την εκφώνηση)
define('REG_CODE_MEMBER', 'MEMB2026');
define('REG_CODE_LIBRARIAN', 'LIBR2026');

// IDs ρόλων
define('ROLE_MEMBER', 1);
define('ROLE_LIBRARIAN', 2);

// Βασικό URL path: /prototype σε XAMPP, κενό στο php -S από τον φάκελο prototype
$scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
define(
    'BASE_PATH',
    str_starts_with($scriptName, '/prototype') ? '/prototype' : ''
);
