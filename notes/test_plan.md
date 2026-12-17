# Σχέδιο & Διαδικασίες Δοκιμών — CN5006 Μέρος Β΄

## Περιβάλλον
- Stack: PHP + MySQL/MariaDB (XAMPP), PDO
- Browser: Chrome / Safari
- Mobile: πραγματικό κινητό **ή** DevTools device toolbar (360 / 390 / 430 px)
- Demo accounts (μετά από import του `prototype/database/library_system.sql`):
  - `member@library.local` / `Member123!`
  - `librarian@library.local` / `Librarian123!`
- Εναλλακτικά: εγγραφή με κωδικούς `MEMB2026` / `LIBR2026`

## Checklist ρόλων (RBAC)
| # | Δοκιμή | Αναμενόμενο |
|---|--------|-------------|
| 1 | Μέλος ανοίγει `librarian_books.php` | 403 Forbidden Action |
| 2 | Βιβλιοθηκονόμος ανοίγει `member_catalog.php` | 403 Forbidden Action |
| 3 | Μη συνδεδεμένος ανοίγει `dashboard.php` | Redirect στο login |

## Ροές μέλους
| # | Δοκιμή | Αναμενόμενο |
|---|--------|-------------|
| 4 | Κατάλογος + αναζήτηση | Εμφάνιση αντιτύπων / φίλτρο |
| 5 | Κράτηση διαθέσιμου βιβλίου | Νέα `active` κράτηση, λήξη +3 ημέρες |
| 6 | Δεύτερη κράτηση ίδιου αντιτύπου | Μήνυμα σφάλματος |
| 7 | Ακύρωση δικής του κράτησης | `status = cancelled` |
| 8 | Προβολή δανεισμών / ιστορικού | Ενεργοί με `due_at` + ιστορικό returned |

## Ροές βιβλιοθηκονόμου
| # | Δοκιμή | Αναμενόμενο |
|---|--------|-------------|
| 9 | Προσθήκη βιβλίου | Νέα εγγραφή στον κατάλογο |
| 10 | Επεξεργασία βιβλίου | Ενημερωμένα πεδία |
| 11 | Διαγραφή με ενεργή κράτηση/δανεισμό | Απόρριψη |
| 12 | Καταχώριση δανεισμού από κράτηση | `fulfilled` + loan + `is_available = 0` |
| 13 | Επιστροφή βιβλίου | `returned` + `is_available = 1` |

## Συγχρονισμός βάσης
| # | Δοκιμή | Αναμενόμενο |
|---|--------|-------------|
| 14 | Μετά από δανεισμό | Βιβλίο «Μη διαθέσιμο» στον κατάλογο μέλους |
| 15 | Μετά από επιστροφή | Βιβλίο ξανά «Διαθέσιμο» |

## Mobile / προσομοίωση
| # | Viewport | Έλεγχος |
|---|----------|---------|
| 16 | 360 px | Χωρίς οριζόντια κύλιση, hamburger menu, touch buttons ≥44px |
| 17 | 390 px | Data cards σε στήλη, full-width CTAs |
| 18 | 430 px | Ίδια συμπεριφορά, αναγνώσιμα κείμενα |
| 19 | ≥640 px | Οριζόντιο nav, παράλληλα actions |
| 20 | ≥900 px | Dashboard 2 στηλών, hero 2 στηλών |

## Client validation
| # | Φόρμα | Έλεγχος |
|---|-------|---------|
| 21 | Register / Login | Άδεια/λάθος πεδία → μήνυμα JS χωρίς submit |
| 22 | Book form | Υποχρεωτικά title/author/isbn/copy_code |

## Version Control
- Repo: https://github.com/giannhskounoupas/cn5006-municipal-library
