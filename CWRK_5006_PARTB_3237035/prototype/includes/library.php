<?php
// ΛΕΙΤΟΥΡΓΙΕΣ Β' ΜΕΡΟΥΣ. ΔΕΝ ΑΛΛΑΖΕΙ ΤΟ ΣΧΗΜΑ ΤΗΣ ΒΑΣΗΣ. ΧΡΗΣΙΜΟΠΟΙΕΙ ΤΟΥΣ ΠΙΝΑΚΕΣ ΚΑΙ ΤΗΝ ΠΡΟΒΟΛΗ ΤΟΥ Α' ΜΕΡΟΥΣ. //

// ΦΟΡΤΩΝΕΙ ΤΟ AUTH.PHP (ΣΥΝΔΕΣΗ ΧΡΗΣΤΗ ΚΑΙ ΡΟΛΟΙ) //
require_once __DIR__ . '/auth.php'; 

const LB_LOAN_DAYS = 14; // ΔΙΑΡΚΕΙΑ ΔΑΝΕΙΣΜΟΥ ΚΑΙ ΚΡΑΤΗΣΗΣ ΣΕ ΗΜΕΡΕΣ //
const LB_HOLD_DAYS = 7;
const LB_MAX_LOANS = 3; // ΜΕΓΙΣΤΟΙ ΔΑΝΕΙΣΜΟΙ ΚΑΙ ΚΡΑΤΗΣΕΙΣ ΑΝΑ ΜΕΛΟΣ //
const LB_MAX_RESERVATIONS = 3;

// ΟΣΕΣ ΕΝΕΡΓΕΣ ΚΡΑΤΗΣΕΙΣ ΕΧΟΥΝ ΛΗΞΕΙ ΓΙΝΟΝΤΑΙ EXPIRED //
function lb_expire(PDO $pdo): void 
{
    $pdo->exec("UPDATE reservations SET status = 'expired' WHERE status = 'active' AND expires_at <= NOW()");
}


// ΑΠΟΘΗΚΕΥΕΙ Η ΣΥΝΑΡΤ. ΠΡΟΣΩΡΙΝΟ ΜΗΝΥΜΑ ΓΙΑ ΤΗΝ ΕΠΟΜΕΝΗ ΣΕΛΙΔΑ //
function lb_flash(string $kind, string $text): void 
{
    $_SESSION['flash'] = ['kind' => $kind, 'text' => $text];
}


// ΠΑΙΡΝΕΙ ΤΟ ΜΗΝΥΜΑ, ΑΝ ΥΠΑΡΧΕΙ //
function lb_take_flash(): ?array 
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']); // ΤΟ ΔΙΑΓΡΑΦΕΙ ΩΣΤΕ ΝΑ ΕΜΦΑΝΙΣΤΕΙ ΜΟΝΟ ΜΙΑ ΦΟΡΑ //
    return $flash;
}

function lb_redirect(string $path, array $query = []): void // ΑΝΑΚΑΤΕΥΘΥΝΣΗ ΣΕ ΣΕΛΙΔΑ ΤΗΣ ΕΦΑΡΜΟΓΗΣ //
{
    $url = base_url() . ltrim($path, '/');
    $clean = [];

    // Η ΕΠΑΝ. ΑΥΤΗ ΚΡΑΤΑ ΜΟΝΟ ΤΙΣ ΠΑΡΑΜΕΤΡΟΥΣ ΠΟΥ ΔΕΝ ΕΙΝΑΙ ΚΕΝΕΣ //
    foreach ($query as $key => $value) { 
        if ($value !== null && $value !== '') {
            $clean[$key] = $value;
        }
    }

    // ΠΡΟΣΘΕΤΕΙ ΤΙΣ ΠΑΡΑΜΕΤΡΟΥΣ ΣΤΟ URL ΕΑΝ ΕΙΝΑΙ ΑΛΗΘΗΣ Η ΜΕΤΑΒΛΗΤΗ //
    if ($clean) { 
        $url .= '?' . http_build_query($clean);
    }
    redirect($url);
}
//------------------------------------------------------------------------------------//


// ΕΙΣΑΓΩΓΗ ΤΟΥ CSS ΤΟΥ Β' ΜΕΡΟΥΣ //
function lb_styles(): void 
{
    echo '<link rel="stylesheet" href="' . e(base_url() . 'assets/css/part-b.css') . '">';
}


// ΕΙΣΑΓΩΓΗ ΤΟΥ JAVASCRIPT ΤΟΥ Β' ΜΕΡΟΥΣ //
function lb_scripts(): void 
{
    echo '<script src="' . e(base_url() . 'assets/js/library.js') . '"></script>';
}

// ΕΜΦΑΝΙΣΗ ΜΗΝΥΜΑΤΟΣ ΕΠΙΤΥΧΙΑΣ Η ΣΦΑΛΜΑΤΟΣ //
function lb_alerts(): void 
{
    $flash = lb_take_flash();
    if (!$flash) {
        return;
    }

    // ΕΠΙΛΟΓΗ CSS ΚΛΑΣΗΣ ΚΑΙ ΕΚΤΥΠΩΣΗ ΜΕ ESCAPING //
    $class = ($flash['kind'] ?? '') === 'ok' ? 'alert-ok' : 'alert-error'; 
    echo '<p class="alert ' . $class . '" role="status">' . e((string) ($flash['text'] ?? '')) . '</p>';
}


function lb_date(?string $value, bool $withTime = false): string // ΜΟΡΦΟΠΟΙΗΣΗ ΗΜΕΡΟΜΗΝΙΑΣ (ΜΕ Η ΧΩΡΙΣ ΩΡΑ) //
{
    if ($value === null || $value === '') {
        return '—';
    }
    $ts = strtotime($value); // ΑΝ Η ΤΙΜΗ ΔΕΝ ΕΙΝΑΙ ΕΓΚΥΡΗ ΕΠΙΣΤΡΕΦΕΙ ΠΑΥΛΑ //
    if ($ts === false) {
        return '—';
    }
    return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $ts);
}

// Η ΣΥΝΑΡΤΗΣΗ ΑΥΤΗ ΠΡΟΕΤΟΙΜΑΖΕΙ ΤΟΝ ΟΡΟ ΑΝΑΖΗΤΗΣΗΣ ΓΙΑ LIKE //
function lb_like(string $term): string 
{
    $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term); // ΕΞΟΥΔΕΤΕΡΩΝΕΙ ΤΟΥΣ ΕΙΔΙΚΟΥΣ ΧΑΡΑΚΤΗΡΕΣ % ΚΑΙ _ //
    return '%' . $term . '%';
}

// ΜΕΤΑΦΡΑΖΕΙ ΤΗΝ ΚΑΤΑΣΤΑΣΗ ΚΡΑΤΗΣΗΣ ΣΤΑ ΕΛΛΗΝΙΚΑ //
function lb_status_label(string $status): string 
{
    $labels = [
        'active' => 'Ενεργή',
        'fulfilled' => 'Ολοκληρώθηκε',
        'cancelled' => 'Ακυρώθηκε',
        'expired' => 'Έληξε',
    ];

    // ΑΓΝΩΣΤΗ ΚΑΤΑΣΤΑΣΗ ΕΜΦΑΝΙΖΕΤΑΙ ΟΠΩΣ ΕΙΝΑΙ //
    return $labels[$status] ?? $status; 
}

// ΟΛΕΣ ΟΙ ΚΑΤΗΓΟΡΙΕΣ ΒΙΒΛΙΩΝ ΧΩΡΙΣ ΔΙΠΛΟΤΥΠΑ //
function lb_categories(PDO $pdo): array 
{
    $stmt = $pdo->query("SELECT DISTINCT category FROM books WHERE category IS NOT NULL AND category <> '' ORDER BY category");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ΚΑΤΑΛΟΓΟΣ ΒΙΒΛΙΩΝ ΓΙΑ ΤΟ ΜΕΛΟΣ //
function lb_catalog(PDO $pdo, int $userId, string $term, string $category): array 
{
    $like = lb_like($term);
    // QUERY: ΒΙΒΛΙΑ, ΔΙΑΘΕΣΙΜΟΤΗΤΑ, ΔΙΚΗ ΜΟΥ ΚΡΑΤΗΣΗ ΚΑΙ ΔΑΝΕΙΣΜΟΣ //
    $stmt = $pdo->prepare( 
        'SELECT b.book_id, b.inventory_code, b.isbn, b.title, b.author, b.category, b.shelf_location,
                ba.is_available,
                mr.reservation_id AS my_reservation,
                ml.loan_id AS my_loan
         FROM books b
         JOIN book_availability ba ON ba.book_id = b.book_id
         LEFT JOIN reservations mr
           ON mr.book_id = b.book_id AND mr.user_id = ? AND mr.status = \'active\' AND mr.expires_at > NOW()
         LEFT JOIN loans ml
           ON ml.book_id = b.book_id AND ml.user_id = ? AND ml.returned_at IS NULL
         WHERE (? = \'\' OR b.title LIKE ? ESCAPE \'\\\\\' OR b.author LIKE ? ESCAPE \'\\\\\'
                OR b.inventory_code LIKE ? ESCAPE \'\\\\\' OR b.isbn LIKE ? ESCAPE \'\\\\\')
           AND (? = \'\' OR b.category = ?)
         ORDER BY b.title, b.inventory_code' // ΦΙΛΤΡΑ ΑΝΑΖΗΤΗΣΗΣ ΚΑΙ ΚΑΤΗΓΟΡΙΑΣ, ΤΑΞΙΝΟΜΗΣΗ ΚΑΤΑ ΤΙΤΛΟ //
    );
    $stmt->execute([$userId, $userId, $term, $like, $like, $like, $like, $category, $category]); // PREPARED STATEMENT, ΠΡΟΣΤΑΣΙΑ ΑΠΟ SQL INJECTION //
    return $stmt->fetchAll();
}

// ΟΙ ΚΡΑΤΗΣΕΙΣ ΕΝΟΣ ΜΕΛΟΥΣ //
function lb_my_reservations(PDO $pdo, int $userId): array 
{
    $stmt = $pdo->prepare(
        'SELECT r.reservation_id, r.reserved_at, r.expires_at, r.status, b.inventory_code, b.title, b.author
         FROM reservations r
         JOIN books b ON b.book_id = r.book_id
         WHERE r.user_id = ?
         ORDER BY r.reserved_at DESC' 
         // ΜΕ ΤΑ ΣΤΟΙΧΕΙΑ ΒΙΒΛΙΟΥ, ΝΕΟΤΕΡΕΣ ΠΡΩΤΑ //
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// ΟΙ ΔΑΝΕΙΣΜΟΙ ΕΝΟΣ ΜΕΛΟΥΣ (ΤΡΕΧΟΝΤΕΣ ΚΑΙ ΙΣΤΟΡΙΚΟ) //
function lb_my_loans(PDO $pdo, int $userId): array 
{
    $stmt = $pdo->prepare(
        'SELECT l.loan_id, l.loaned_at, l.due_date, l.returned_at, b.inventory_code, b.title, b.author, u.username AS librarian
         FROM loans l

         JOIN books b ON b.book_id = l.book_id
         JOIN users u ON u.user_id = l.issued_by

         WHERE l.user_id = ?
         ORDER BY l.returned_at IS NULL DESC, l.loaned_at DESC' 
         // ΠΡΩΤΑ ΟΙ ΑΝΟΙΧΤΟΙ ΔΑΝΕΙΣΜΟΙ //
    );

    
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

// ΛΙΣΤΑ ΜΕΛΩΝ ΓΙΑ ΤΗ ΦΟΡΜΑ ΔΑΝΕΙΣΜΟΥ //
function lb_members(PDO $pdo): array 
{
    $stmt = $pdo->prepare('SELECT user_id, username, email FROM users WHERE role_id = ? ORDER BY username');
    $stmt->execute([ROLE_MEMBER]);


    return $stmt->fetchAll();
}

// ΑΝΤΙΤΥΠΑ ΠΟΥ ΜΠΟΡΟΥΝ ΝΑ ΔΑΝΕΙΣΤΟΥΝ //
function lb_loanable_books(PDO $pdo): array 
{
    $stmt = $pdo->query( // ΦΕΡΝΕΙ ΚΑΙ ΤΟΝ ΚΑΤΟΧΟ ΤΗΣ ΚΡΑΤΗΣΗΣ, ΑΝ ΥΠΑΡΧΕΙ //
        'SELECT b.book_id, b.inventory_code, b.title, b.author, r.user_id AS reserved_for, u.username AS reserved_username
         FROM books b


         LEFT JOIN reservations r
           ON r.book_id = b.book_id AND r.status = \'active\' AND r.expires_at > NOW()
         LEFT JOIN users u ON u.user_id = r.user_id

         WHERE NOT EXISTS (
             SELECT 1 FROM loans l WHERE l.book_id = b.book_id AND l.returned_at IS NULL
         )
         ORDER BY b.title, b.inventory_code' // ΕΞΑΙΡΟΥΝΤΑΙ ΟΣΑ ΕΙΝΑΙ ΗΔΗ ΔΑΝΕΙΣΜΕΝΑ //
    );
    return $stmt->fetchAll();
}

// ΟΛΑ ΤΑ ΒΙΒΛΙΑ ΓΙΑ ΤΗ ΔΙΑΧΕΙΡΙΣΗ ΤΟΥ ΒΙΒΛΙΟΘΗΚΟΝΟΜΟΥ //
function lb_all_books(PDO $pdo, string $term): array 
{
    $like = lb_like($term);
    $stmt = $pdo->prepare( // ΑΝΑΖΗΤΗΣΗ ΣΕ ΤΙΤΛΟ, ΣΥΓΓΡΑΦΕΑ Η ΚΩΔΙΚΟ //
        'SELECT b.book_id, b.inventory_code, b.isbn, b.title, b.author, b.category, b.shelf_location, ba.is_available
         FROM books b

         JOIN book_availability ba ON ba.book_id = b.book_id
         WHERE (? = \'\' OR b.title LIKE ? ESCAPE \'\\\\\' OR b.author LIKE ? ESCAPE \'\\\\\'
                OR b.inventory_code LIKE ? ESCAPE \'\\\\\')


         ORDER BY b.title, b.inventory_code'
    );

    // ΕΚΤΕΛΕΣΗ ΜΕ ΑΣΦΑΛΕΙΣ ΠΑΡΑΜΕΤΡΟΥΣ //
    $stmt->execute([$term, $like, $like, $like]); 

    return $stmt->fetchAll();
}

// ΕΥΡΕΣΗ ΕΝΟΣ ΒΙΒΛΙΟΥ ΜΕ ΒΑΣΗ ΤΟ ID //
function lb_book(PDO $pdo, int $bookId): ?array 
{
    $stmt = $pdo->prepare(
        'SELECT book_id, inventory_code, isbn, title, author, category, shelf_location FROM books WHERE book_id = ?'
    );
    $stmt->execute([$bookId]);
    $row = $stmt->fetch();

    // ΕΠΙΣΤΡΕΦΕΙ NULL ΑΝ ΔΕΝ ΒΡΕΘΕΙ //
    return $row ?: null; 
}


// ΠΡΟΤΕΙΝΕΙ ΤΟΝ ΕΠΟΜΕΝΟ ΚΩΔΙΚΟ ΑΝΤΙΤΥΠΟΥ //
function lb_suggest_code(PDO $pdo): string 
{
    $stmt = $pdo->query("SELECT inventory_code FROM books WHERE inventory_code REGEXP '^BK-[0-9]{4}$'");
    $max = 0;

    // ΒΡΙΣΚΕΙ ΤΟΝ ΜΕΓΑΛΥΤΕΡΟ ΑΡΙΘΜΟ BK-XXXX ΜΕ ΧΡΗΣΗ ΤΗΣ ΕΠΑΝ. FOR-EACH//
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $code) { 
        $max = max($max, (int) substr($code, 3));
    }
    $next = $max + 1;
    if ($next > 9999) {
        return '';
    }
    // ΜΟΡΦΗ BK- ΜΕ ΤΕΣΣΕΡΑ ΨΗΦΙΑ ΓΙΑ ΑΥΤΟ ΚΑΙ ΤΟ 4 //
    return sprintf('BK-%04d', $next); 
}

// ΟΛΕΣ ΟΙ ΚΡΑΤΗΣΕΙΣ ΓΙΑ ΤΟΝ ΒΙΒΛΙΟΘΗΚΟΝΟΜΟ //
function lb_all_reservations(PDO $pdo, string $status): array 
{
    $sql = 'SELECT r.reservation_id, r.reserved_at, r.expires_at, r.status, r.user_id, r.book_id,b.inventory_code, b.title, u.username
            FROM reservations r


            JOIN books b ON b.book_id = r.book_id
            JOIN users u ON u.user_id = r.user_id'; 
            // ΕΝΩΣΗ ΜΕ ΒΙΒΛΙΑ ΚΑΙ ΧΡΗΣΤΕΣ //

    $params = []; //ΚΑΤΑΧΩΡΙΣΗ ΤΟΥ ΠΙΝΑΚΑ params ΓΙΑ ΤΑ ΣΤΟΙΧΕΙΑ //

    // ΠΡΟΑΙΡΕΤΙΚΟ ΦΙΛΤΡΟ ΚΑΤΑΣΤΑΣΗΣ //
    if ($status !== '' && $status !== 'all') { 
        $sql .=' WHERE r.status = ?';
        $params[] = $status;
    }


    $sql .= ' ORDER BY r.reserved_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params); // ΕΚΤΕΛΕΣΗ ΚΑΙ ΕΠΙΣΤΡΟΦΗ ΑΠΟΤΕΛΕΣΜΑΤΩΝ //

    return $stmt->fetchAll();
}

// ΣΥΝΑΡΤΗΣΗ ΠΟΥ ΕΜΦΑΝΙΖΕΙ ΟΛΟΥΣ ΤΟΥΣ ΔΑΝΕΙΣΜΟΥΣ ΓΙΑ ΤΟΝ ΒΙΒΛΙΟΘΗΚΟΝΟΜΟ //
function lb_all_loans(PDO $pdo, string $filter): array 
{
    $sql = 'SELECT l.loan_id, l.loaned_at, l.due_date, l.returned_at, b.inventory_code, b.title, m.username AS member_name, s.username AS librarian
            FROM loans l


            JOIN books b ON b.book_id = l.book_id
            JOIN users m ON m.user_id = l.user_id
            JOIN users s ON s.user_id = l.issued_by'; // M = ΜΕΛΟΣ, S = ΥΠΑΛΛΗΛΟΣ ΠΟΥ ΕΚΑΝΕ ΤΟΝ ΔΑΝΕΙΣΜΟ //
    
    // ΧΡΗΣΗ IF ΜΕ ΦΙΛΤΡΟ: ΑΝΟΙΧΤΟΙ, ΕΠΙΣΤΡΑΜΜΕΝΟΙ Η ΕΚΠΡΟΘΕΣΜΟΙ //
    if ($filter === 'open') { 
        $sql .= ' WHERE l.returned_at IS NULL';
    } elseif ($filter === 'returned') {
        $sql .= ' WHERE l.returned_at IS NOT NULL';
    } elseif ($filter === 'overdue') {
        $sql .= ' WHERE l.returned_at IS NULL AND l.due_date < CURDATE()';
    }
    $sql .= ' ORDER BY l.returned_at IS NULL DESC, l.due_date ASC, l.loaned_at DESC'; // ΤΑΞΙΝΟΜΗΣΗ: ΑΝΟΙΧΤΟΙ ΠΡΩΤΑ, ΜΕΤΑ ΚΑΤΑ ΠΡΟΘΕΣΜΙΑ //
    return $pdo->query($sql)->fetchAll();
}

// ΚΑΤΑΧΩΡΙΣΗ ΝΕΑΣ ΚΡΑΤΗΣΗΣ ΜΕ ΧΡΗΣΗ ΣΥΝΑΡΤΗΣΗΣ //

function lb_reserve(PDO $pdo, int $userId, int $bookId): array 
{
    if ($bookId <= 0) {
        return ['error', 'Επιλέξτε αντίτυπο.'];
    }


    // TRANSACTION: Η ΟΛΟΚΛΗΡΩΝΟΝΤΑΙ ΟΛΑ Ή ΤΙΠΟΤΑ (TRY ΓΙΑ ΑΣΦΑΛΕΙΑ ΚΑΙ ΑΠΟΦΥΓΗ HARSH ERRORS) //
    try { 
        $pdo->beginTransaction();
        lb_expire($pdo);

        $book = $pdo->prepare('SELECT book_id, title FROM books WHERE book_id = ? FOR UPDATE'); // ΚΛΕΙΔΩΝΕΙ ΤΟ ΒΙΒΛΙΟ (FOR UPDATE) ΓΙΑ ΤΑΥΤΟΧΡΟΝΕΣ ΚΡΑΤΗΣΕΙΣ //
        $book->execute([$bookId]);
        $row = $book->fetch();

        // ΓΙΝΕΤΑΙ ΑΚΥΡΩΣΗ ΑΝ ΤΟ ΒΙΒΛΙΟ ΔΕΝ ΥΠΑΡΧΕΙ //
        if (!$row) { 
            $pdo->rollBack();
            return ['error', 'Το αντίτυπο δεν βρέθηκε.'];
        }

        // ΕΛΕΓΧΟΣ ΑΝ ΕΙΝΑΙ ΗΔΗ ΔΑΝΕΙΣΜΕΝΟ //
        $openLoan = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE book_id = ? AND returned_at IS NULL'); 
        $openLoan->execute([$bookId]);


        if ((int) $openLoan->fetchColumn() > 0) {
            $pdo->rollBack();
            return ['error','Το αντίτυπο είναι ήδη δανεισμένο και δεν κρατείται.'];
        }

        // ΕΛΕΓΧΟΣ ΑΝ ΕΧΕΙ ΗΔΗ ΕΝΕΡΓΗ ΚΡΑΤΗΣΗ //
        $held = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE book_id = ? AND status = 'active' AND expires_at > NOW()"); 
        $held->execute([$bookId]);

        if ((int) $held->fetchColumn() > 0) {
            $pdo->rollBack();
            return ['error','Το αντίτυπο έχει ήδη ενεργή κράτηση.'];
        }

        // ΕΛΕΓΧΟΣ ΑΝ ΤΟ ΕΧΕΙ ΔΑΝΕΙΣΤΕΙ ΤΟ ΙΔΙΟ ΜΕΛΟΣ //
        $mine = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE book_id = ? AND user_id = ? AND returned_at IS NULL'); 
        $mine->execute([$bookId, $userId]);

        if ((int) $mine->fetchColumn() > 0) {
            $pdo->rollBack();
            return ['error','Έχετε ήδη δανειστεί αυτό το αντίτυπο.'];
        }

        // ΕΛΕΓΧΟΣ ΟΡΙΟΥ ΕΝΕΡΓΩΝ ΚΡΑΤΗΣΕΩΝ //
        $count = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE user_id = ? AND status = 'active' AND expires_at > NOW()"); 
        $count->execute([$userId]);
        if ((int) $count->fetchColumn() >= LB_MAX_RESERVATIONS) {
            $pdo->rollBack();
            return ['error','Μπορείτε να έχετε έως ' . LB_MAX_RESERVATIONS . ' ενεργές κρατήσεις.'];
        }


        // ΕΙΣΑΓΩΓΗ ΤΗΣ ΚΡΑΤΗΣΗΣ ΜΕ ΗΜΕΡΟΜΗΝΙΑ ΛΗΞΗΣ //
        $ins = $pdo->prepare( 
            "INSERT INTO reservations (book_id, user_id, expires_at, status)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL " . LB_HOLD_DAYS . " DAY), 'active')"
        );

        $ins->execute([$bookId, $userId]);
        $pdo->commit(); // ΟΡΙΣΤΙΚΗ ΑΠΟΘΗΚΕΥΣΗ ΚΑΙ ΜΗΝΥΜΑ ΕΠΙΤΥΧΙΑΣ //


        return ['ok', 'Η κράτηση για <' . $row['title'] . '> καταχωρίστηκε. Ισχύει για ' . LB_HOLD_DAYS . ' ημέρες.'];


        // ΣΕ ΣΦΑΛΜΑ ΒΑΣΗΣ ΓΙΝΕΤΑΙ ROLLBACK //
    } catch (PDOException $ex) { 
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['error','Η κράτηση δεν ολοκληρώθηκε. Δοκιμάστε ξανά.'];
    }
}


// ΣΥΝΑΡΤ. ΓΙΑ ΑΚΥΡΩΣΗ ΚΡΑΤΗΣΗΣ (ΑΠΟ ΜΕΛΟΣ Ή ΒΙΒΛΙΟΘΗΚΟΝΟΜΟ ΑΝΤΙΣΤΟΙΧΑ) //
function lb_cancel_reservation(PDO $pdo, int $reservationId,?int $onlyUserId): array 
{
    if ($reservationId <= 0) {
        return ['error', 'Η κράτηση δεν βρέθηκε.'];
    }

    $sql = "UPDATE reservations SET status = 'cancelled' WHERE reservation_id = ? AND status = 'active'"; // ΑΚΥΡΩΝΟΝΤΑΙ ΜΟΝΟ ΕΝΕΡΓΕΣ ΚΡΑΤΗΣΕΙΣ //
    $params = [$reservationId];

    // ΤΟ ΜΕΛΟΣ ΑΚΥΡΩΝΕΙ ΜΟΝΟ ΤΙΣ ΔΙΚΕΣ ΤΟΥ //
    if ($onlyUserId !== null) { 
        $sql .= ' AND user_id = ?';
        $params[] = $onlyUserId;
    }


    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

// ΑΝ ΔΕΝ ΑΛΛΑΞΕ ΚΑΜΙΑ ΓΡΑΜΜΗ, ΕΠΙΣΤΡΕΦΕΙ ΣΦΑΛΜΑ //
    if ($stmt->rowCount() === 0) { 
        return ['error', 'Η κράτηση δεν είναι ενεργή ή δεν σας ανήκει.'];
    }
    return ['ok', 'Η κράτηση ακυρώθηκε.'];
}

// ΣΥΝΑΡΤΗΣΗ ΓΙΑ ΚΑΤΑΧΩΡΙΣΗ ΔΑΝΕΙΣΜΟΥ ΑΠΟ ΤΟΝ ΒΙΒΛΙΟΘΗΚΟΝΟΜΟ //
function lb_issue(PDO $pdo, int $librarianId, int $memberId, int $bookId): array 
{
    if ($memberId <= 0 || $bookId <= 0) {
        return ['error', 'Επιλέξτε μέλος και αντίτυπο.'];
    }

    // ΧΡΗΣΗ TRY ΓΙΑ ΑΣΦΑΛΕΙΑ > ΕΝΑΡΞΗ TRANSACTION ΚΑΙ ΛΗΞΗ ΠΑΛΙΩΝ ΚΡΑΤΗΣΕΩΝ //
    try {
        $pdo->beginTransaction(); 
        lb_expire($pdo);

         // ΕΠΙΒΕΒΑΙΩΝΕΙ ΟΤΙ Ο ΧΡΗΣΤΗΣ ΥΠΑΡΧΕΙ ΚΑΙ ΕΙΝΑΙ ΜΕΛΟΣ //
        $member = $pdo->prepare('SELECT user_id, username FROM users WHERE user_id = ? AND role_id = ? FOR UPDATE');
        $member->execute([$memberId, ROLE_MEMBER]);
        $memberRow = $member->fetch();
        if (!$memberRow) {
            $pdo->rollBack();
            return ['error', 'Το μέλος δεν βρέθηκε.'];
        }

        $book = $pdo->prepare('SELECT book_id, title FROM books WHERE book_id = ? FOR UPDATE'); // ΕΠΙΒΕΒΑΙΩΝΕΙ ΟΤΙ ΤΟ ΑΝΤΙΤΥΠΟ ΥΠΑΡΧΕΙ //
        $book->execute([$bookId]);
        $bookRow = $book->fetch();
        if (!$bookRow) {
            $pdo->rollBack();
            return ['error', 'Το αντίτυπο δεν βρέθηκε.'];
        }

        $open = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE book_id = ? AND returned_at IS NULL'); // ΔΕΝ ΔΑΝΕΙΖΕΤΑΙ ΑΝ ΕΙΝΑΙ ΗΔΗ ΔΑΝΕΙΣΜΕΝΟ //
        $open->execute([$bookId]);


        if ((int) $open->fetchColumn() >0) {
            $pdo->rollBack();
            return ['error', 'Το αντίτυπο είναι ήδη δανεισμένο.'];
        }

        // ΨΑΧΝΕΙ ΕΝΕΡΓΗ ΚΡΑΤΗΣΗ ΓΙΑ ΤΟ ΑΝΤΙΤΥΠΟ KAI ΚΑΤΑΧΩΡΕΙΤΑΙ //
        $hold = $pdo->prepare( 
            "SELECT reservation_id, user_id FROM reservations
             WHERE book_id = ? AND status = 'active' AND expires_at > NOW()
             ORDER BY reserved_at LIMIT 1 FOR UPDATE"
        );
        $hold->execute([$bookId]);
        $reservation = $hold->fetch();

        // ΧΡΗΣΗ IF : ΑΝ ΤΟ ΕΧΕΙ ΚΡΑΤΗΣΕΙ ΑΛΛΟΣ, ΑΠΟΡΡΙΠΤΕΤΑΙ //
        if ($reservation && (int) $reservation['user_id'] !== $memberId) { 
            $pdo->rollBack();
            return ['error', 'Το αντίτυπο είναι κρατημένο από άλλο μέλος μέχρι να λήξει η κράτηση.'];
        }

        // ΕΛΕΓΧΟΣ ΟΡΙΟΥ ΔΑΝΕΙΣΜΩΝ ΤΟΥ ΜΕΛΟΥΣ //
        $active = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE user_id = ? AND returned_at IS NULL'); 
        $active->execute([$memberId]);

        if ((int) $active->fetchColumn() >= LB_MAX_LOANS) {
            $pdo->rollBack();
            return ['error', 'Το μέλος έχει ήδη ' . LB_MAX_LOANS . ' ενεργούς δανεισμούς.'];
        }

        $reservationId = $reservation ? (int) $reservation['reservation_id'] : null; // ΕΙΣΑΓΩΓΗ ΔΑΝΕΙΣΜΟΥ ΜΕ ΠΡΟΘΕΣΜΙΑ ΕΠΙΣΤΡΟΦΗΣ //
        
        $ins = $pdo->prepare(
            'INSERT INTO loans (book_id, user_id, issued_by, reservation_id, due_date)
             VALUES (?, ?,?, ?, DATE_ADD(CURDATE(), INTERVAL ' . LB_LOAN_DAYS . ' DAY))'
        );

        $ins->execute([$bookId, $memberId, $librarianId, $reservationId]);

        // Η ΚΡΑΤΗΣΗ ΤΟΥ ΜΕΛΟΥΣ ΓΙΝΕΤΑΙ ΟΛΟΚΛΗΡΩΜΕΝΗ //
        if ($reservationId !== null) { 
            $upd = $pdo->prepare("UPDATE reservations SET status = 'fulfilled' WHERE reservation_id = ?");
            $upd->execute([$reservationId]);
        }

        $pdo->commit(); // ΑΠΟΘΗΚΕΥΣΗ ΑΛΛΑΓΩΝ ΚΑΙ ΜΗΝΥΜΑ ΕΠΙΤΥΧΙΑΣ //

        return ['ok', 'Ο δανεισμός του <' . $bookRow['title'] . '> προς το μέλος ' . $memberRow['username'] . ' καταχωρίστηκε. Επιστροφή έως και σε ' . LB_LOAN_DAYS . ' ημέρες.'];
    
        // ΣΕ ΠΕΡΙΠΤΩΣΗ ΜΕ ΣΦΑΛΜΑ ΑΝΑΙΡΟΥΝΤΑΙ ΟΛΑ //
        } catch (PDOException $ex) { 
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['error', 'Ο δανεισμός δεν ολοκληρώθηκε. Δοκιμάστε ξανά.'];
    }
}

// ΚΑΤΑΧΩΡΙΣΗ ΕΠΙΣΤΡΟΦΗΣ ΒΙΒΛΙΟΥ ΜΕΣΩ ΣΥΝΑΡΤΗΣΗΣ//
function lb_return(PDO $pdo, int $loanId): array 
{
    if ($loanId <= 0) {
        return ['error', 'Ο δανεισμός δεν βρέθηκε.'];
    }

    // ΒΑΖΕΙ ΗΜΕΡΟΜΗΝΙΑ ΕΠΙΣΤΡΟΦΗΣ ΜΟΝΟ ΣΕ ΑΝΟΙΧΤΟ ΔΑΝΕΙΣΜΟ //
    $stmt = $pdo->prepare('UPDATE loans SET returned_at = NOW() WHERE loan_id = ? AND returned_at IS NULL'); 
    $stmt->execute([$loanId]);

    if ($stmt->rowCount() === 0) {
        return ['error', 'Ο δανεισμός έχει ήδη επιστραφεί ή δεν υπάρχει.'];
    }

    return ['ok', 'Η επιστροφή καταχωρίστηκε.'];
}

// ΕΛΕΓΧΟΣ ΤΩΝ ΣΤΟΙΧΕΙΩΝ ΤΗΣ ΦΟΡΜΑΣ ΒΙΒΛΙΟΥ ΜΕΣΩ ΤΗΣ lb_validate_book() //
function lb_validate_book(PDO $pdo, array $input, ?int $ignoreId): array 
{
    $errors = [];

    $code = strtoupper(trim((string) ($input['inventory_code'] ?? ''))); // ΚΑΘΑΡΙΣΜΟΣ ΚΕΝΩΝ ΚΑΙ ΜΕΤΑΤΡΟΠΗ ΣΕ ΚΕΦΑΛΑΙΑ //
    $isbn = strtoupper(trim((string) ($input['isbn'] ?? '')));
    
    $title = trim((string) ($input['title'] ?? ''));
    $author = trim((string) ($input['author'] ?? ''));
    $category = trim((string) ($input['category'] ?? ''));
    $shelf = mb_strtoupper(trim((string) ($input['shelf_location'] ?? '')),'UTF-8');

    // Ο ΚΩΔΙΚΟΣ ΠΡΕΠΕΙ ΝΑ ΕΧΕΙ ΜΟΡΦΗ BK-XXXX ΑΛΛΙΩΣ ERROR  //

    if (!preg_match('/^BK-\d{4}$/', $code)) { 
        $errors['inventory_code'] = 'Ο κωδικός αντιτύπου έχει τη μορφή BK-0001.';

    } else {
        // ΚΑΙ ΝΑ ΕΙΝΑΙ ΜΟΝΑΔΙΚΟΣ //
        $stmt = $pdo->prepare('SELECT book_id FROM books WHERE inventory_code = ? AND book_id <> ?'); 
        $stmt->execute([$code, $ignoreId ?? 0]);

        if ($stmt->fetch()) {
            $errors['inventory_code'] = 'Ο κωδικός αντιτύπου χρησιμοποιείται ήδη.';
        }

    }


    // ΥΠΟΧΡΕΩΤΙΚΟΣ ΤΙΤΛΟΣ ΚΑΙ ΣΥΓΓΡΑΦΕΑΣ ΜΕ ΟΡΙΟ ΜΗΚΟΥΣ (ΕΛΕΓΧΟΙ ΕΓΚ.) //
    if ($title === '' || mb_strlen($title) > 200) { 
        $errors['title'] = 'Ο τίτλος είναι υποχρεωτικός (έως 200 χαρακτήρες).';
    }
    if ($author === '' || mb_strlen($author) > 150) {
        $errors['author'] = 'Ο συγγραφέας είναι υποχρεωτικός (έως 150 χαρακτήρες).';
    }

    // NEW IF ΓΙΑ ΕΛΕΓΧΟ ΚΑΤΗΓΟΡΙΑΣ ΚΑΙ ΡΑΦΙΟΥ //
    if (mb_strlen($category) > 60) { 
        $errors['category'] = 'Η κατηγορία έχει έως 60 χαρακτήρες.';
    }

    if ($shelf !== '' && !preg_match('/^[A-ZΑ-Ω0-9-]{1,30}$/u', $shelf)) {
        $errors['shelf_location']= 'Το ράφι έχει έως 30 χαρακτήρες (γράμματα, αριθμοί, παύλα).';
    }


    // ΤΟ ISBN ΕΙΝΑΙ ΠΡΟΑΙΡΕΤΙΚΟ //
    if ($isbn !== '') { 
        $compact = str_replace('-', '', $isbn);
        $shapeOk = (bool) preg_match('/^(?:\d{9}[\dX]|\d{13})$/', $compact); // ΔΕΚΤΑ 10 Η 13 ΨΗΦΙΑ, ΜΕ Η ΧΩΡΙΣ ΠΑΥΛΕΣ //

        if (!$shapeOk || !preg_match('/^[0-9X-]+$/', $isbn) || strlen($isbn) > 17) {

            $errors['isbn'] = 'Το ISBN, αν συμπληρωθεί, είναι 10 ή 13 ψηφία (επιτρέπονται παύλες και Χ στο τέλος).';

        }
    }


    // ΚΑΘΑΡΑ ΔΕΔΟΜΕΝΑ, ΤΑ ΚΕΝΑ ΓΙΝΟΝΤΑΙ NULL //
    $clean = [ 
        'inventory_code' => $code,
        'isbn' => $isbn === '' ? null : $isbn,
        'title' => $title,
        'author' => $author,
        'category' => $category === '' ? null : $category,
        'shelf_location' => $shelf === '' ? null : $shelf,
    ];

    // ΕΠΙΣΤΡΕΦΕΙ ΛΑΘΗ ΚΑΙ ΚΑΘΑΡΕΣ ΤΙΜΕΣ Η ΣΥΓΚΕΚΡΙΜΕΝΗ ΣΥΝΑΡΤΗΣΗ //
    return [$errors, $clean]; 
}


// ΔΗΜΙΟΥΡΓΕΙ ΣΥΝΑΡΤΗΣΗ ΑΠΟΘΗΚΕΥΣΗ ΒΙΒΛΙΟΥ (ΝΕΟ Ή ΕΠΕΞΕΡΓΑΣΙΑ ΑΥΤΟΥ ΠΟΥ ΕΠΙΛΕΧΤΗΚΕ) //
function lb_save_book(PDO $pdo, array $input, ?int $bookId): array 
{
    [$errors, $clean] = lb_validate_book($pdo, $input, $bookId);

    // ΑΝ ΥΠΑΡΧΟΥΝ ΛΑΘΗ ΔΕΝ ΓΙΝΕΤΑΙ ΑΠΟΘΗΚΕΥΣΗ //
    if ($errors) { 
        return ['error', 'Διορθώστε τα στοιχεία του αντιτύπου.', $errors, $clean];
    }

    // ΧΡΗΣΗ TRY ΓΙΑ ΠΕΡΙΣΣΟΤΕΡΗ ΑΣΦΑΛΕΙΑ ΜΕ ΤΑ ERRORS //
    try {

    // ΧΩΡΙΣ ID: ΕΙΣΑΓΩΓΗ ΝΕΟΥ ΑΝΤΙΤΥΠΟΥ //
        if ($bookId===null) { 

            $stmt = $pdo->prepare(
                'INSERT INTO books (inventory_code, isbn, title, author, category, shelf_location)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );


            // ΠΕΡΝΑ ΤΙΣ ΤΙΜΕΣ ΣΤΟ QUERY ΚΑΙ ΚΑΤΑΧΩΡΟΥΝΤΑΙ//
            $stmt->execute([ 
                $clean['inventory_code'], $clean['isbn'], $clean['title'],
                $clean['author'], $clean['category'], $clean['shelf_location'],
            ]);

            return ['ok', 'Το αντίτυπο καταχωρίστηκε.', [], $clean];
        }

        // ΜΕ ID: ΕΛΕΓΧΕΙ ΟΤΙ ΤΟ ΒΙΒΛΙΟ ΥΠΑΡΧΕΙ ΣΕ ΝΕΑ ΜΕΤΑΒΛ. //
        $exists = lb_book($pdo, $bookId); 

        if (!$exists) {
            return ['error', 'Το αντίτυπο δεν βρέθηκε.', [], $clean];
        }


        $stmt = $pdo->prepare( // ΕΝΗΜΕΡΩΣΗ ΤΩΝ ΣΤΟΙΧΕΙΩΝ ΤΟΥ //
            'UPDATE books SET inventory_code = ?, isbn = ?, title = ?, author = ?, category = ?, shelf_location = ?
             WHERE book_id = ?'
        );
        $stmt->execute([
            $clean['inventory_code'], $clean['isbn'], $clean['title'],
            $clean['author'], $clean['category'],$clean['shelf_location'], $bookId,
        ]);
        return ['ok', 'Οι αλλαγές αποθηκεύτηκαν.', [], $clean];

        // ΚΩΔΙΚΟΣ 23000: ΠΑΡΑΒΙΑΣΗ ΠΕΡΙΟΡΙΣΜΟΥ (ΔΙΠΛΟΤΥΠΟ) ERROR //
    } catch (PDOException $ex) { 
        $message = $ex->getCode() === '23000'
            ? 'Ο κωδικός αντιτύπου υπάρχει ήδη.'
            : 'Η αποθήκευση δεν ολοκληρώθηκε.';
        return ['error', $message, ['inventory_code' => $message], $clean];
    }
}

// ΣΥΝΑΡΤΗΣΗ ΠΟΥ ΒΟΗΘΑΕΙ ΣΤΗΝ ΔΙΑΓΡΑΦΗ ΒΙΒΛΙΟΥ //
function lb_delete_book(PDO $pdo, int $bookId): array 
{
    if ($bookId <= 0) {
        return ['error', 'Το αντίτυπο δεν βρέθηκε.'];
    }

    $loans = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE book_id = ?'); // ΜΕΤΡΑ ΔΑΝΕΙΣΜΟΥΣ ΚΑΙ ΚΡΑΤΗΣΕΙΣ ΤΟΥ ΑΝΤΙΤΥΠΟΥ //
    $loans->execute([$bookId]);
    $reservations = $pdo->prepare('SELECT COUNT(*) FROM reservations WHERE book_id = ?'); // ΜΕΤΡΑ ΤΙΣ ΚΡΑΤΗΣΕΙΣ //
    $reservations->execute([$bookId]);


    // ΜΕ ΙΣΤΟΡΙΚΟ ΔΕΝ ΔΙΑΓΡΑΦΕΤΑΙ //
    if ((int) $loans->fetchColumn() > 0 || (int) $reservations->fetchColumn() > 0) { 
        return ['error', 'Το αντίτυπο δεν διαγράφεται γιατί έχει δανεισμούς ή κρατήσεις.'];
    }

    // ΔΙΑΓΡΑΦΗ ΚΑΙ ΕΛΕΓΧΟΣ ΑΠΟΤΕΛΕΣΜΑΤΟΣ //
    $stmt = $pdo->prepare('DELETE FROM books WHERE book_id = ?'); 
    $stmt->execute([$bookId]);

    // ΕΑΝ ΔΕΝ ΒΡΕΘΕΙ ΓΙΑ ΝΑ ΔΙΑΓΡΑΦΤΕΙ ΕΜΦΑΝΙΖΕΤΑΙ ΑΥΤΟ ΤΟ ΜΗΝΥΜΑ //
    if ($stmt->rowCount() === 0) {
        return ['error', 'Το αντίτυπο δεν βρέθηκε.'];
    }

    // ΑΛΛΙΩΣ ΕΠΙΣΤΡΕΦΕΙ ΤΟ ΜΗΝΥΜΑ ΤΟΥ ok //
    return ['ok', 'Το αντίτυπο διαγράφηκε.'];
}