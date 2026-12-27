<!-- ΑΡΧΕΙΟ ΓΙΑ ΕΜΦΑΝΙΣΗ ΤΟΥ ΚΑΤΑΛΟΓΟΥ ΒΙΒΛΙΩΝ ΓΙΑ ΤΟ ΧΡΗΣΤΗ ΠΟΥ ΕΧΕΙ ΣΥΝΔΕΘΕΙ ΩΣ ΜΕΛΟΣ -->

<!-- Η PHP ΔΕΝ ΚΛΕΙΝΕΙ ΜΕ ?> ΣΤΟ ΤΕΛΟΣ ΤΟΥ ΑΡΧΕΙΟΥ, ΩΣΤΕ ΝΑ ΜΗ ΣΤΑΛΕΙ ΚΑΤΑ ΛΑΘΟΣ ΕΠΙΠΛΕΟΝ ΚΕΙΜΕΝΟ ΣΤΗ ΣΕΛΙΔΑ --> 
<?php
// ΦΟΡΤΩΝΕΙ ΤΗ ΔΙΑΤΑΞΗ ΣΕΛΙΔΑΣ ΚΑΙ ΤΙΣ ΣΥΝΑΡΤΗΣΕΙΣ ΒΙΒΛΙΟΘΗΚΗΣ //
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/library.php';
// RBAC: ΠΡΟΣΒΑΣΗ ΜΟΝΟ ΓΙΑ ΜΕΛΗ //
require_role(ROLE_MEMBER); 

$pdo = db();
// ΚΛΗΣΗ ΣΥΝΑΡΤ. ΓΙΑ ΣΥΝΔΕΣΗ ΜΕ ΤΗ ΒΑΣΗ ΚΑΙ ΛΗΞΗ ΠΑΛΙΩΝ ΚΡΑΤΗΣΕΩΝ //
lb_expire($pdo); 

$term = trim((string) ($_GET['q'] ?? '')); // ΔΙΑΒΑΖΕΙ ΟΡΟ ΑΝΑΖΗΤΗΣΗΣ ΚΑΙ ΚΑΤΗΓΟΡΙΑ //
$category = trim((string) ($_GET['category'] ?? ''));
// ΠΕΡΙΟΡΙΣΜΟΣ ΜΗΚΟΥΣ ΤΩΝ ΤΙΜΩΝ //
if (mb_strlen($term) > 100) { 
    $term = mb_substr($term, 0, 100);
}
if (mb_strlen($category) > 60) {
    $category = '';
}

// ΟΤΑΝ ΥΠΟΒΑΛΛΕΤΑΙ Η ΦΟΡΜΑ ΚΡΑΤΗΣΗΣ //
if ($_SERVER['REQUEST_METHOD'] === 'POST') { 
    $term = trim((string) ($_POST['q']?? $term));
    $category = trim((string) ($_POST['category'] ?? $category));

    if (($_POST['action'] ?? '') === 'reserve') { // ΚΑΤΑΧΩΡΙΣΗ ΚΡΑΤΗΣΗΣ //
        [$kind, $text] = lb_reserve($pdo, (int) $_SESSION['user_id'], (int) ($_POST['book_id'] ?? 0));

        lb_flash($kind, $text);
    }
    // ΚΛΗΣΗ ΤΗΣ  lb_redirect() ΓΙΑ ΑΝΑΚΑΤΕΥΘΥΝΣΗ ΓΙΑ ΝΑ ΜΗ ΞΑΝΑΣΤΑΛΕΙ Η ΦΟΡΜΑ //
    lb_redirect('member/catalog.php', ['q' => $term, 'category' => $category]); 
}

$books = lb_catalog($pdo, (int) $_SESSION['user_id'], $term, $category); // ΦΟΡΤΩΝΕΙ ΒΙΒΛΙΑ ΚΑΙ ΚΑΤΗΓΟΡΙΕΣ //
$categories = lb_categories($pdo);

dashboard_header('Κατάλογος βιβλίων');
?>

<!-- ΤΙΤΛΟΣ ΚΑΙ ΟΔΗΓΙΕΣ ΣΕΛΙΔΑΣ -->
<h1>Κατάλογος βιβλίων</h1> 
<p class="muted">Κάθε γραμμή είναι ένα φυσικό αντίτυπο. Κράτηση γίνεται μόνο σε διαθέσιμο αντίτυπο και διαρκεί <?= LB_HOLD_DAYS ?> ημέρες.</p>
<?php lb_alerts(); ?>

<!-- ΦΟΡΜΑ ΑΝΑΖΗΤΗΣΗΣ (ΜΕ GET) -->
<form class="toolbar" method="get" action="catalog.php"> 

    <div class="field">
        <label for="q">Αναζήτηση</label>
        <input id="q" name="q" type="search" value="<?= e($term) ?>" placeholder="Τίτλος, συγγραφέας ή κωδικός"> <!-- ΠΕΔΙΟ ΚΕΙΜΕΝΟΥ ΑΝΑΖΗΤΗΣΗΣ -->
    </div>

    <div class="field">
        <label for="category">Κατηγορία</label>

        <!-- ΛΙΣΤΑ ΕΠΙΛΟΓΗΣ ΚΑΤΗΓΟΡΙΑΣ -->
        <select id="category" name="category"> 
            <option value="">Όλες</option>
            <?php foreach ($categories as $name): ?>
                <option value="<?=e($name) ?>"<?= $category === $name ? ' selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <button class="btn btn-small" type="submit">Αναζήτηση</button>

</form>

<!-- ΜΗΝΥΜΑ ΑΝ ΔΕΝ ΒΡΕΘΟΥΝ ΒΙΒΛΙΑ -->
<?php if (!$books): ?> 
    <div class="empty"><p>Δεν βρέθηκαν αντίτυπα με αυτά τα κριτήρια.</p></div>
<?php else: ?>
<div class="table-wrap">

<!-- ΠΙΝΑΚΑΣ ΚΑΤΑΛΟΓΟΥ -->
    <table class="data"> 
        <thead>

        <!-- ΕΠΙΚΕΦΑΛΙΔΕΣ ΣΤΗΛΩΝ ΜΕ ΧΡΗΣΗ ΠΙΝΑΚΑ -->
            <tr> 
                <th scope="col">Κωδικός</th>
                <th scope="col">Τίτλος</th>
                <th scope="col">Συγγραφέας</th>
                <th scope="col">Κατηγορία</th>
                <th scope="col">Ράφι</th>
                <th scope="col">Κατάσταση</th>
                <th scope="col">Ενέργεια</th>
            </tr>
        </thead>
        <tbody>

        <!-- ΜΙΑ ΓΡΑΜΜΗ ΓΙΑ ΚΑΘΕ ΑΝΤΙΤΥΠΟ -->
        <?php foreach ($books as $book): ?> 
            <tr>
                <td><?= e($book['inventory_code']) ?></td>
                <td><?= e($book['title']) ?></td>
                <td><?= e($book['author']) ?></td>

                <!-- ΑΝ ΛΕΙΠΕΙ Η ΤΙΜΗ ΕΜΦΑΝΙΖΕΤΑΙ ΠΑΥΛΑ -->
                <td><?= e($book['category'] ?: '—') ?></td> 


                <td><?= e($book['shelf_location'] ?: '—') ?></td>
                <td>

                <!-- ΕΝΔΕΙΞΗ ΚΑΤΑΣΤΑΣΗΣ ΤΟΥ ΒΙΒΛΙΟΥ ΜΕ ΔΙΑΦΟΡΕΣ ΚΑΤΑΣΤΑΣΕΙΣ (Π.Χ. ΔΙΑΘΕΣΙΜΟ ΓΙΑ ΚΡΑΤΗΣΗ)-->
                    <?php if ($book['my_loan']): ?> 
                        <span class="badge badge-wait">Το έχετε δανειστεί</span>
                    <?php elseif ($book['my_reservation']): ?>
                        <span class="badge badge-wait">Η κράτησή σας</span>
                    <?php elseif ((int) $book['is_available'] === 1): ?>
                        <span class="badge badge-ok">Διαθέσιμο</span>
                    <?php else: ?>
                        <span class="badge badge-no">Μη διαθέσιμο</span>
                    <?php endif; ?>

                </td>
                <td>

                <!-- ΚΟΥΜΠΙ ΚΡΑΤΗΣΗΣ ΜΟΝΟ ΑΝ ΕΙΝΑΙ ΔΙΑΘΕΣΙΜΟ -->
                    <?php if ((int) $book['is_available']=== 1 && !$book['my_loan'] && !$book['my_reservation']): ?> 
                        <form method="post" action="catalog.php">
                            <input type="hidden" name="action" value="reserve"> <!-- ΚΡΥΦΑ ΠΕΔΙΑ: ΕΝΕΡΓΕΙΑ, ΒΙΒΛΙΟ ΚΑΙ ΦΙΛΤΡΑ -->
                            <input type="hidden" name="book_id" value="<?= (int) $book['book_id'] ?>">
                            <input type="hidden" name="q" value="<?= e($term) ?>">
                            <input type="hidden" name="category" value="<?= e($category) ?>">
                            <button class="btn btn-small" type="submit">Κράτηση</button>
                        </form>

                        <!-- ΔΙΑΦΟΡΕΤΙΚΑ ΔΕΝ ΥΠΑΡΧΕΙ ΕΝΕΡΓΕΙΑ -->
                    <?php else: ?> 
                        <span class="muted">—</span>
                    <?php endif; ?>
                </td>

            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>


</div>

<?php endif; ?>
<?php
dashboard_footer();
