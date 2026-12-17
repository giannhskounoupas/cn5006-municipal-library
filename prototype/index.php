<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/Rbac.php';

$auth = new Auth(Database::getConnection());
$pageTitle = 'Δημοτική Βιβλιοθήκη — Αρχική';
$includeMap = true;

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero card">
    <div class="hero-grid">
        <div>
            <h1>Καλώς ήρθατε στη Δημοτική Βιβλιοθήκη</h1>
            <p>
                Ανακαλύψτε τη συλλογή μας από έντυπα βιβλία, επιστημονικά συγγράμματα και λογοτεχνία.
                Δημιουργήστε λογαριασμό μέλους ή συνδεθείτε για πρόσβαση στο σύστημα κρατήσεων και δανεισμών.
            </p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= BASE_PATH ?>/register.php">Εγγραφή Χρήστη</a>
                <a class="btn btn-outline" href="<?= BASE_PATH ?>/login.php">Σύνδεση</a>
            </div>
        </div>
        <div class="hero-media">
            <img
                src="<?= BASE_PATH ?>/pictures/library-hero.jpg"
                alt="Αναγνωστήριο και ράφια Δημοτικής Βιβλιοθήκης"
            >
        </div>
    </div>
</section>

<section class="info-grid">
    <article class="card">
        <h2>Ωράριο Λειτουργίας</h2>
        <p>Δευτέρα – Παρασκευή: 08:30 – 20:30</p>
        <p>Σάββατο: 09:00 – 15:00</p>
        <p>Κυριακή: Κλειστά</p>
    </article>
    <article class="card">
        <h2>Υπηρεσίες Κοινού</h2>
        <p>Δανεισμός βιβλίων, ηλεκτρονικός κατάλογος, αναγνωστήριο μελέτης και υποστήριξη μελών.</p>
    </article>
</section>

<section class="card map-section">
    <h2>Τοποθεσία Βιβλιοθήκης</h2>
    <p>Πλατεία Δημαρχείου 12, Κέντρο</p>
    <div id="libraryMap" class="map-canvas" aria-label="Χάρτης τοποθεσίας βιβλιοθήκης"></div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
