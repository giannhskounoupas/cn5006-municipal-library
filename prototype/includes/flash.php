<?php
declare(strict_types=1);

/**
 * Αποθηκεύει flash μήνυμα στο session για εμφάνιση μετά από redirect.
 */
function flash_set(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Επιστρέφει και διαγράφει το τρέχον flash μήνυμα (αν υπάρχει).
 *
 * @return array{type: string, message: string}|null
 */
function flash_get(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Εμφανίζει HTML για το flash μήνυμα (success ή error).
 */
function flash_render(): void
{
    $flash = flash_get();
    if ($flash === null) {
        return;
    }
    $class = $flash['type'] === 'success' ? 'alert-success' : 'alert-error';
    echo '<div class="alert ' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '">';
    echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8');
    echo '</div>';
}
