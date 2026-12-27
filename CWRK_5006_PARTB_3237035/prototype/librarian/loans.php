<!-- ΑΡΧΕΙΟ ΓΙΑ ΕΜΦΑΝΙΣΗ ΤΩΝ ΔΑΝΕΙΣΜΏΝ ΤΩΝ ΒΙΒΛΙΩΝ ΤΩΝ ΧΡΗΣΤΩΝ ΓΙΑ ΤΟΝ ΒΙΒΛΙΟΘΗΚΟΝΟΜΟ -->

<!-- Η PHP ΔΕΝ ΚΛΕΙΝΕΙ ΜΕ ?> ΣΤΟ ΤΕΛΟΣ ΤΟΥ ΑΡΧΕΙΟΥ, ΩΣΤΕ ΝΑ ΜΗ ΣΤΑΛΕΙ ΚΑΤΑ ΛΑΘΟΣ ΕΠΙΠΛΕΟΝ ΚΕΙΜΕΝΟ ΣΤΗ ΣΕΛΙΔΑ --> 
<?php
// ΦΟΡΤΩΝΕΙ ΤΗ ΔΙΑΤΑΞΗ ΣΕΛΙΔΑΣ ΚΑΙ ΤΙΣ ΣΥΝΑΡΤΗΣΕΙΣ ΒΙΒΛΙΟΘΗΚΗΣ //
require_once __DIR__ . '/../includes/layout.php'; 
require_once __DIR__ . '/../includes/library.php';
// RBAC: ΠΡΟΣΒΑΣΗ ΜΟΝΟ ΓΙΑ ΒΙΒΛΙΟΘΗΚΟΝΟΜΟ //
require_role(ROLE_LIBRARIAN); 

$pdo = db();
lb_expire($pdo);

// ΕΠΙΤΡΕΠΤΑ ΦΙΛΤΡΑ, ΠΡΟΕΠΙΛΟΓΗ ΟΙ ΑΝΟΙΧΤΟΙ //
$allowed = ['open', 'overdue', 'returned', 'all']; 
$filter = (string) ($_GET['filter'] ?? 'open');
if (!in_array($filter, $allowed, true)) {
    $filter = 'open';
}

// ΕΠΕΞΕΡΓΑΣΙΑ ΦΟΡΜΩΝ //
if ($_SERVER['REQUEST_METHOD'] === 'POST') { 
    $action = (string) ($_POST['action'] ?? '');

    // ΝΕΟΣ ΔΑΝΕΙΣΜΟΣ //
    if ($action === 'issue') { 
        [$kind, $text] = lb_issue(
            $pdo,
            (int) $_SESSION['user_id'],
            (int) ($_POST['user_id'] ?? 0),
            (int) ($_POST['book_id'] ?? 0)
        );
        lb_flash($kind, $text);
    } elseif ($action === 'return') { // IF-ELSEIF ME ΚΑΤΑΧΩΡΙΣΗ ΕΠΙΣΤΡΟΦΗΣ //
        [$kind, $text] = lb_return($pdo, (int) ($_POST['loan_id'] ?? 0));
        lb_flash($kind, $text);
    }

    // ΑΝΑΚΑΤΕΥΘΥΝΣΗ ΣΤΟ ΙΔΙΟ ΦΙΛΤΡΟ //
    lb_redirect('librarian/loans.php', ['filter' => $filter]); 
}

$loans = lb_all_loans($pdo, $filter); // ΔΕΔΟΜΕΝΑ: ΔΑΝΕΙΣΜΟΙ, ΜΕΛΗ, ΔΙΑΘΕΣΙΜΑ ΑΝΤΙΤΥΠΑ //
$members = lb_members($pdo);
$books = lb_loanable_books($pdo);

dashboard_header('Δανεισμοί');

?>

<!-- ΤΙΤΛΟΣ ΚΑΙ ΚΑΝΟΝΕΣ ΔΑΝΕΙΣΜΟΥ -->
<h1>Δανεισμοί</h1> 
<ul class="rules">

    <li>Διάρκεια δανεισμού: <?= LB_LOAN_DAYS ?> ημέρες.</li>
    <li>Κάθε μέλος έως <?= LB_MAX_LOANS ?> ανοιχτούς δανεισμούς.</li>
    <li>Αν το αντίτυπο είναι κρατημένο, δανείζεται μόνο στο μέλος της κράτησης.</li>

</ul>
<?php lb_alerts(); ?>

<div class="stack stack-2">
    <div>

    <!-- ΦΟΡΜΑ ΦΙΛΤΡΟΥ ΠΡΟΒΟΛΗΣ -->
        <form class="toolbar" method="get" action="loans.php"> 
            <div class="field">
                <label for="filter">Προβολή</label>
                <select id="filter" name="filter">

                <!-- Η ΤΡΕΧΟΥΣΑ ΕΠΙΛΟΓΗ ΜΕΝΕΙ ΕΠΙΛΕΓΜΕΝΗ -->
                    <option value="open"<?= $filter === 'open' ? ' selected' : '' ?>>Ανοιχτοί</option> 
                    <option value="overdue"<?=$filter === 'overdue' ? ' selected' : '' ?>>Εκπρόθεσμοι</option>
                    <option value="returned"<?= $filter === 'returned' ? ' selected' : '' ?>>Επιστραμμένοι</option>
                    <option value="all"<?= $filter === 'all' ? ' selected' : '' ?>>Όλοι</option>
                </select>
            </div>
            <button class="btn btn-small" type="submit">Εμφάνιση</button>
        </form>

        <!-- ΜΗΝΥΜΑ ΑΝ Η ΛΙΣΤΑ ΕΙΝΑΙ ΚΕΝΗ -->
        <?php if (!$loans): ?> 
            <div class="empty"><p>Δεν υπάρχουν δανεισμοί σε αυτή την προβολή.</p></div>
        <?php else: ?>
        <div class="table-wrap">

        <!-- ΠΙΝΑΚΑΣ ΔΑΝΕΙΣΜΩΝ -->
            <table class="data"> 
                <thead>
                    <tr>

                        <th scope="col">Μέλος</th>
                        <th scope="col">Αντίτυπο</th>
                        <th scope="col">Προθεσμία</th>
                        <th scope="col">Κατάσταση</th>
                        <th scope="col">Ενέργεια</th>

                    </tr>
                </thead>


                <tbody>

                <!-- ΜΙΑ ΓΡΑΜΜΗ ΓΙΑ ΚΑΘΕ ΔΑΝΕΙΣΜΟ -->
                <?php foreach ($loans as $loan): ?> 
                    <?php
                    $open = $loan['returned_at'] === null; // ΕΛΕΓΧΟΣ ΑΝ ΕΙΝΑΙ ΑΝΟΙΧΤΟΣ Η ΕΚΠΡΟΘΕΣΜΟΣ //
                    $overdue = $open && $loan['due_date'] < date('Y-m-d');
                    ?>
                    <tr>

                    <!-- ΜΕΛΟΣ, ΒΙΒΛΙΟ ΚΑΙ ΠΡΟΘΕΣΜΙΑ -->
                        <td><?= e($loan['member_name']) ?></td> 
                        <td>
                            <strong><?= e($loan['title']) ?></strong><br>
                            <span class="muted"><?= e($loan['inventory_code']) ?> · <?= e($loan['librarian']) ?></span>
                        </td>
                        <td><?= e(lb_date($loan['due_date'])) ?></td>
                        <td>
                            <?php if ($overdue): ?> <!-- ΕΝΔΕΙΞΗ ΚΑΤΑΣΤΑΣΗΣ -->
                                <span class="badge badge-no">Εκπρόθεσμο</span>
                            <?php elseif ($open): ?>
                                <span class="badge badge-wait">Ανοιχτός</span>
                            <?php else: ?>
                                <span class="badge badge-ok">Επεστράφη <?= e(lb_date($loan['returned_at'])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($open): ?> <!-- ΚΟΥΜΠΙ ΕΠΙΣΤΡΟΦΗΣ ΜΟΝΟ ΣΕ ΑΝΟΙΧΤΟ ΔΑΝΕΙΣΜΟ -->
                                <form method="post" action="loans.php?filter=<?= e($filter) ?>">
                                    <input type="hidden" name="action" value="return">
                                    <!-- ΚΡΥΦΟ ID ΤΟΥ ΔΑΝΕΙΣΜΟΥ -->
                                    <input type="hidden" name="loan_id" value="<?= (int) $loan['loan_id'] ?>"> 
                                    <button class="btn btn-small" type="submit">Επιστροφή</button>
                                </form>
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
    </div>


    <!-- ΦΟΡΜΑ ΝΕΟΥ ΔΑΝΕΙΣΜΟΥ -->
    <section class="panel"> 
        <h2>Νέος δανεισμός</h2>

        <!-- ΕΙΔΟΠΟΙΗΣΗ ΑΝ ΛΕΙΠΟΥΝ ΜΕΛΗ Η ΒΙΒΛΙΑ -->
        <?php if (!$members || !$books): ?> 
            <p class="muted">Χρειάζεται τουλάχιστον ένα μέλος και ένα αντίτυπο που δεν είναι ήδη δανεισμένο.</p>
        <?php endif; ?>
        <form method="post" action="loans.php?filter=<?= e($filter) ?>" data-validate-lib novalidate>
            <input type="hidden" name="action" value="issue">

            <!-- ΕΠΙΛΟΓΗ ΜΕΛΟΥΣ -->
            <div class="field"> 
                <label for="user_id">Μέλος</label>
                <select id="user_id" name="user_id" data-rule="required">
                    <option value="">Επιλέξτε μέλος</option>
                    <?php foreach ($members as $member): ?>
                        <option value="<?= (int) $member['user_id'] ?>"><?= e($member['username']) ?> · <?= e($member['email']) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="error"></p>
            </div>

            <!-- ΕΠΙΛΟΓΗ ΑΝΤΙΤΥΠΟΥ -->
            <div class="field"> 
                <label for="book_id">Αντίτυπο</label>
                <select id="book_id" name="book_id" data-rule="required">
                    <option value="">Επιλέξτε αντίτυπο</option>
                    <?php foreach ($books as $book): ?>
                        <?php

                        // ΣΗΜΕΙΩΣΗ ΑΝ ΤΟ ΒΙΒΛΙΟ ΕΧΕΙ ΚΡΑΤΗΣΗ //
                        $note = $book['reserved_username'] 
                            ? ' — κράτηση: ' . $book['reserved_username']
                            : '';
                        ?>
                        <option value="<?= (int) $book['book_id'] ?>"><?= e($book['inventory_code'] . ' · ' . $book['title'] . $note) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="hint">Τα ήδη δανεισμένα αντίτυπα δεν εμφανίζονται.</p>
                <p class="error"></p>
            </div>

            <!-- ΥΠΟΒΟΛΗ ΔΑΝΕΙΣΜΟΥ -->
            <button class="btn" type="submit">Καταχώριση δανεισμού</button> 

        </form>
    </section>
</div>
<?php

// ΦΟΡΤΩΝΕΙ ΤΟ JAVASCRIPT ΚΑΙ ΚΛΕΙΝΕΙ ΤΗ ΣΕΛΙΔΑ //
lb_scripts(); 
dashboard_footer();
