<!-- ΑΡΧΕΙΟ ΓΙΑ ΕΜΦΑΝΙΣΗ ΤΟΥ ΚΑΤΑΛΟΓΟΥ ΒΙΒΛΙΩΝ ΓΙΑ ΔΙΑΧΕΙΡΙΣΗ ΓΙΑ ΤΟ ΧΡΗΣΤΗ ΠΟΥ ΕΧΕΙ ΣΥΝΔΕΘΕΙ ΩΣ ΒΙΒΛΙΟΘΗΚΟΝΟΜΟΣ -->

<!-- Η PHP ΔΕΝ ΚΛΕΙΝΕΙ ΜΕ ?> ΣΤΟ ΤΕΛΟΣ ΤΟΥ ΑΡΧΕΙΟΥ, ΩΣΤΕ ΝΑ ΜΗ ΣΤΑΛΕΙ ΚΑΤΑ ΛΑΘΟΣ ΕΠΙΠΛΕΟΝ ΚΕΙΜΕΝΟ ΣΤΗ ΣΕΛΙΔΑ --> 
<?php
// ΦΟΡΤΩΝΕΙ ΤΗ ΔΙΑΤΑΞΗ ΣΕΛΙΔΑΣ ΚΑΙ ΤΙΣ ΣΥΝΑΡΤΗΣΕΙΣ ΒΙΒΛΙΟΘΗΚΗΣ //
require_once __DIR__ . '/../includes/layout.php'; 
require_once __DIR__ . '/../includes/library.php';
// RBAC: ΠΡΟΣΒΑΣΗ ΜΟΝΟ ΓΙΑ ΒΙΒΛΙΟΘΗΚΟΝΟΜΟ //
require_role(ROLE_LIBRARIAN); 

$pdo = db();
lb_expire($pdo);

$term = trim((string) ($_GET['q'] ?? '')); // ΟΡΟΣ ΑΝΑΖΗΤΗΣΗΣ ΕΩΣ 100 ΧΑΡΑΚΤΗΡΕΣ //
if (mb_strlen($term) > 100) {
    $term = mb_substr($term, 0, 100);
}

// ΑΝ ΥΠΑΡΧΕΙ EDIT ΣΤΟ URL ΓΙΝΕΤΑΙ ΕΠΕΞΕΡΓΑΣΙΑ //
$editId = (int) ($_GET['edit'] ?? 0); 

// ΑΡΧΙΚΕΣ ΤΙΜΕΣ ΦΟΡΜΑΣ, ΜΕ ΠΡΟΤΕΙΝΟΜΕΝΟ ΚΩΔΙΚΟ //
$form = [ 
    'inventory_code' => $editId ? '' : lb_suggest_code($pdo),
    'isbn' => '',
    'title' => '',
    'author' => '',
    'category' => '',
    'shelf_location' => '',
];
$errors = [];

// ΦΟΡΤΩΝΕΙ ΤΟ ΒΙΒΛΙΟ ΠΡΟΣ ΕΠΕΞΕΡΓΑΣΙΑ //
if ($editId && $_SERVER['REQUEST_METHOD'] !== 'POST') { 
    $existing = lb_book($pdo, $editId);
    if (!$existing) {
        lb_flash('error', 'Το αντίτυπο δεν βρέθηκε.');
        lb_redirect('librarian/books.php', ['q' => $term]);
    }
    $form = $existing; // ΓΕΜΙΖΕΙ ΤΗ ΦΟΡΜΑ ΜΕ ΤΑ ΣΤΟΙΧΕΙΑ ΤΟΥ //
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // ΕΠΕΞΕΡΓΑΣΙΑ ΥΠΟΒΟΛΗΣ ΦΟΡΜΑΣ //
    $action = (string) ($_POST['action'] ?? '');

    // ΔΙΑΓΡΑΦΗ ΑΝΤΙΤΥΠΟΥ ΜΕ ΒΑΣΗ ΤΗΝ LB_delete_book()//
    if ($action === 'delete') { 
        [$kind, $text] = lb_delete_book($pdo, (int) ($_POST['book_id'] ?? 0));
        lb_flash($kind, $text);
        lb_redirect('librarian/books.php', ['q' => $term]);
    }

    // ΑΠΟΘΗΚΕΥΣΗ ΝΕΟΥ Η ΥΠΑΡΧΟΝΤΟΣ ΒΙΒΛΙΟΥ //
    if ($action === 'save') { 
        $bookId = (int) ($_POST['book_id'] ?? 0);
        $result = lb_save_book($pdo, $_POST, $bookId > 0 ? $bookId : null);
        if ($result[0] === 'ok') {
            lb_flash('ok', $result[1]);
            lb_redirect('librarian/books.php', ['q' => $term]);
        }
        $errors = $result[2]; // ΣΕ ΛΑΘΟΣ ΚΡΑΤΑ ΤΙΣ ΤΙΜΕΣ ΚΑΙ ΔΕΙΧΝΕΙ ΤΑ ΣΦΑΛΜΑΤΑ //
        $form = $result[3];
        $editId = $bookId; // ΚΑΝΕΙ UPDATE TO ID ΣΤΟ ΝΕΟ //
        lb_flash('error', $result[1]);
    }
}

$books = lb_all_books($pdo, $term); // ΛΙΣΤΑ ΒΙΒΛΙΩΝ ΚΑΙ ΚΛΑΣΗ ΓΙΑ ΤΑ ΛΑΝΘΑΣΜΕΝΑ ΠΕΔΙΑ 71 με 74//
$cls = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' class="invalid"' : '';
};


// ΚΕΦΑΛΙΔΑ ΤΟΥ DASHBOARD //
dashboard_header('Διαχείριση βιβλίων'); 
?>
<!-- ΤΙΤΛΟΣ ΚΑΙ ΟΔΗΓΙΕΣ ΓΙΑ ΤΟΝ ΧΡΗΣΤΗ -->
<h1>Διαχείριση βιβλίων</h1> 
<p class="muted">Κάθε εγγραφή είναι ένα αντίτυπο με μοναδικό κωδικό. Αντίτυπο με ιστορικό δανεισμού ή κράτησης δεν διαγράφεται.</p>
<?php lb_alerts(); ?>

<div class="stack stack-2">
    <div>
        <form class="toolbar" method="get" action="books.php"> <!-- ΦΟΡΜΑ ΑΝΑΖΗΤΗΣΗΣ -->
            <div class="field">
                <label for="q">Αναζήτηση</label>
                <input id="q" name="q" type="search" value="<?= e($term) ?>" placeholder="Τίτλος, συγγραφέας ή κωδικός">
            </div>
            <button class="btn btn-small" type="submit">Αναζήτηση</button>
        </form>

        <!-- ΜΗΝΥΜΑ ΑΝ ΔΕΝ ΒΡΕΘΟΥΝ ΒΙΒΛΙΑ -->
        <?php if (!$books): ?> 
            <div class="empty"><p>Δεν βρέθηκαν αντίτυπα.</p></div>
        <?php else: ?>
        <div class="table-wrap">
            <!-- ΠΙΝΑΚΑΣ ΑΝΤΙΤΥΠΩΝ -->
            <table class="data"> 
                <thead>
                    <tr>

                        <th scope="col">Κωδικός</th>
                        <th scope="col">Τίτλος</th>
                        <th scope="col">Ράφι</th>
                        <th scope="col">Κατάσταση</th>
                        <th scope="col">Ενέργειες</th>

                    </tr>
                </thead>
                <tbody>
                <?php foreach ($books as $book): ?> <!-- ΜΙΑ ΓΡΑΜΜΗ ΓΙΑ ΚΑΘΕ ΒΙΒΛΙΟ -->
                    <tr>
                        <td><?= e($book['inventory_code']) ?></td>
                        <td>
                            <!-- ΤΙΤΛΟΣ, ΣΥΓΓΡΑΦΕΑΣ ΚΑΙ ΡΑΦΙ -->
                            <strong><?= e($book['title']) ?></strong><br> 
                            <span class="muted"><?= e($book['author']) ?></span>
                        </td>
                        <td><?= e($book['shelf_location'] ?: '—') ?></td>
                        <td>
                            <!-- ΕΝΔΕΙΞΗ ΔΙΑΘΕΣΙΜΟΤΗΤΑΣ ΜΕΣΩ ΤΗΣ PHP -->
                            <?php if ((int) $book['is_available'] === 1): ?> 
                                <span class="badge badge-ok">Διαθέσιμο</span>
                            <?php else: ?>
                                <span class="badge badge-no">Μη διαθέσιμο</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <!-- ΚΟΥΜΠΙΑ ΕΠΕΞΕΡΓΑΣΙΑΣ ΚΑΙ ΔΙΑΓΡΑΦΗΣ -->
                            <div class="row-actions"> 
                                <a class="btn btn-small btn-outline" href="books.php?edit=<?= (int) $book['book_id'] ?>&q=<?= e(rawurlencode($term)) ?>">Επεξεργασία</a>
                                <form method="post" action="books.php?q=<?=e(rawurlencode($term)) ?>" data-confirm="Να διαγραφεί το αντίτυπο <?= e($book['inventory_code']) ?>;"> <!-- Η ΔΙΑΓΡΑΦΗ ΖΗΤΑ ΕΠΙΒΕΒΑΙΩΣΗ -->

                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="book_id" value="<?= (int) $book['book_id'] ?>">

                                    <button class="btn btn-small btn-danger" type="submit">Διαγραφή</button>
                                </form>
                            </div>

                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- ΠΛΑΙΣΙΟ ΦΟΡΜΑΣ ΒΙΒΛΙΟΥ -->
    <section class="panel"> 
        <h2><?= $editId ? 'Επεξεργασία αντιτύπου' : 'Νέο αντίτυπο' ?></h2>

        <!-- ΙΔΙΑ ΦΟΡΜΑ ΓΙΑ ΠΡΟΣΘΗΚΗ ΚΑΙ ΕΠΕΞΕΡΓΑΣΙΑ -->
        <form method="post" action="books.php<?= $term !== '' ? '?q=' . e(rawurlencode($term)) : '' ?>" data-validate-lib novalidate> 
            <input type="hidden"name="action" value="save">

            <!-- ΤΟ ID ΣΤΕΛΝΕΤΑΙ ΜΟΝΟ ΣΤΗΝ ΕΠΕΞΕΡΓΑΣΙΑ -->
            <?php if ($editId): ?> 
                <input type="hidden" name="book_id" value="<?= (int) $editId ?>">
            <?php endif; ?>

            <!-- ΠΕΔΙΟ ΚΩΔΙΚΟΥ ΑΝΤΙΤΥΠΟΥ -->
            <div class="field"> 
                <label for="inventory_code">Κωδικός αντιτύπου</label>
                <input id="inventory_code" name="inventory_code" type="text" data-rule="inventory" value="<?= e((string) $form['inventory_code']) ?>"<?= $cls('inventory_code') ?>>
                <p class="error"><?= e($errors['inventory_code'] ?? '') ?></p>
            </div>

            <!-- ΠΕΔΙΟ ΤΙΤΛΟΥ -->
            <div class="field"> 
                <label for="title">Τίτλος</label>
                <input id="title" name="title" type="text" data-rule="title" value="<?= e((string) $form['title']) ?>"<?= $cls('title') ?>>
                <p class="error"><?= e($errors['title'] ?? '') ?></p>
            </div>

            <!-- ΠΕΔΙΟ ΣΥΓΓΡΑΦΕΑ -->
            <div class="field"> 
                <label  for="author">Συγγραφέας</label>
                <input id="author" name="author" type="text" data-rule="author" value="<?= e((string) $form['author']) ?>"<?= $cls('author') ?>>
                <p class="error"><?= e($errors['author'] ?? '') ?></p>
            </div>

            <!-- ΠΕΔΙΟ ΚΑΤΗΓΟΡΙΑΣ -->
            <div class="field"> 
                <label for="category">Κατηγορία</label>
                <input id="category" name="category" type="text" data-rule="category" list="categories" value="<?= e((string) ($form['category'] ?? '')) ?>"<?= $cls('category') ?>>
                
                <!-- ΠΡΟΤΑΣΕΙΣ ΑΠΟ ΤΙΣ ΥΠΑΡΧΟΥΣΕΣ ΚΑΤΗΓΟΡΙΕΣ -->
                <datalist id="categories"> 
                    <?php foreach (lb_categories($pdo) as $name): ?>
                        <option value="<?= e($name) ?>"></option>
                    <?php endforeach; ?>
                </datalist>

                <p class="error"><?= e($errors['category']?? '') ?></p>

            </div>
            <!-- ΠΕΔΙΟ ΡΑΦΙΟΥ -->
            <div class="field"> 
                <label for="shelf_location">Ράφι</label>
                <input id="shelf_location" name="shelf_location" type="text" data-rule="shelf" value="<?= e((string) ($form['shelf_location'] ?? '')) ?>"<?= $cls('shelf_location') ?>>
                <p class="error"><?= e($errors['shelf_location'] ?? '') ?></p>
            </div>

            <!-- ΠΕΔΙΟ ISBN (ΓΙΑ ΑΣΦ.) (ΠΡΟΑΙΡΕΤΙΚΟ) -->
            <div class="field"> 
                <label for="isbn">ISBN</label>
                <input id="isbn" name="isbn" type="text" data-rule="isbn"value="<?= e((string) ($form['isbn'] ?? '')) ?>"<?= $cls('isbn') ?>>
                <p class="hint">Προαιρετικό. 10 ή 13 ψηφία.</p>
                <p class="error"><?= e($errors['isbn'] ?? '') ?></p>
            </div>

            <!-- ΚΟΥΜΠΙ ΥΠΟΒΟΛΗΣ ΚΑΙ ΑΚΥΡΩΣΗΣ -->
            <button class="btn"  type="submit"><?= $editId ? 'Αποθήκευση' : 'Καταχώριση' ?></button> 
            <?php if ($editId): ?>
                <a class="btn btn-outline" href="books.php<?= $term !== '' ? '?q=' . e(rawurlencode($term)) : '' ?>">Άκυρο</a>
            <?php endif; ?>
        </form>
    </section>
</div>
<?php

// ΦΟΡΤΩΝΕΙ ΤΟ JAVASCRIPT ΚΑΙ ΚΛΕΙΝΕΙ ΤΗ ΣΕΛΙΔΑ //
lb_scripts(); 
dashboard_footer();
