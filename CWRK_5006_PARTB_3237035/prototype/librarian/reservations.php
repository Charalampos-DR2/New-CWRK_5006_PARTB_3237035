<!-- ΑΡΧΕΙΟ ΓΙΑ ΕΜΦΑΝΙΣΗ ΤΩΝ ΚΡΑΤΗΣΕΩΝ ΠΟΥ ΕΧΟΥΝ ΚΑΝΕΙ ΟΙ ΧΡΗΣΤΕΣ ΓΙΑ ΤΟΝ ΣΥΝΔΕΔΕΜΕΝΟ ΒΙΒΛΙΟΘΗΚΟΝΟΜΟ -->

<!-- Η PHP ΔΕΝ ΚΛΕΙΝΕΙ ΜΕ ?> ΣΤΟ ΤΕΛΟΣ ΤΟΥ ΑΡΧΕΙΟΥ, ΩΣΤΕ ΝΑ ΜΗ ΣΤΑΛΕΙ ΚΑΤΑ ΛΑΘΟΣ ΕΠΙΠΛΕΟΝ ΚΕΙΜΕΝΟ ΣΤΗ ΣΕΛΙΔΑ --> 
<?php

// ΦΟΡΤΩΝΕΙ ΤΗ ΔΙΑΤΑΞΗ ΣΕΛΙΔΑΣ ΚΑΙ ΤΙΣ ΣΥΝΑΡΤΗΣΕΙΣ ΒΙΒΛΙΟΘΗΚΗΣ //
require_once __DIR__ . '/../includes/layout.php'; 
require_once __DIR__ . '/../includes/library.php';

// RBAC: ΠΡΟΣΒΑΣΗ ΜΟΝΟ ΓΙΑ ΒΙΒΛΙΟΘΗΚΟΝΟΜΟ //
require_role(ROLE_LIBRARIAN); 

$pdo = db();
lb_expire($pdo);

// ΕΠΙΤΡΕΠΤΕΣ ΚΑΤΑΣΤΑΣΕΙΣ, ΠΡΟΕΠΙΛΟΓΗ ΟΙ ΕΝΕΡΓΕΣ //
$allowed = ['all', 'active', 'fulfilled', 'cancelled', 'expired']; 
$status = (string) ($_GET['status'] ?? 'active');

if (!in_array($status, $allowed, true)) {
    $status = 'active';
}

// ΕΠΕΞΕΡΓΑΣΙΑ ΦΟΡΜΩΝ //
if ($_SERVER['REQUEST_METHOD'] === 'POST') { 
    $action = (string) ($_POST['action'] ?? '');

    // ΑΚΥΡΩΣΗ (NULL: ΟΠΟΙΟΥΔΗΠΟΤΕ ΜΕΛΟΥΣ) //
    if ($action === 'cancel') { 
        [$kind, $text] = lb_cancel_reservation($pdo, (int) ($_POST['reservation_id'] ?? 0), null);
        lb_flash($kind, $text);

        // ELSEIF ME ΜΕΤΑΤΡΟΠΗ ΤΗΣ ΚΡΑΤΗΣΗΣ ΣΕ ΔΑΝΕΙΣΜΟ //
    } elseif ($action === 'issue') { 
        [$kind, $text] = lb_issue(
            $pdo,
            (int) $_SESSION['user_id'],
            (int) ($_POST['user_id'] ?? 0),
            (int) ($_POST['book_id'] ?? 0)
        );
        lb_flash($kind, $text);
    }
    // ΑΝΑΚΑΤΕΥΘΥΝΣΗ ΣΤΟ ΙΔΙΟ ΦΙΛΤΡΟ //
    lb_redirect('librarian/reservations.php', ['status' => $status]); 
}

$rows = lb_all_reservations($pdo, $status); // ΦΟΡΤΩΝΕΙ ΤΙΣ ΚΡΑΤΗΣΕΙΣ //

dashboard_header('Κρατήσεις');
?>

<!-- ΤΙΤΛΟΣ ΚΑΙ ΠΕΡΙΓΡΑΦΗ -->
<h1>Κρατήσεις</h1> 
<p class="muted">Η κράτηση δεσμεύει διαθέσιμο αντίτυπο. Από εδώ ολοκληρώνεται ως δανεισμός ή ακυρώνεται.</p>
<?php lb_alerts(); ?>

<!-- ΦΟΡΜΑ ΦΙΛΤΡΟΥ ΚΑΤΑΣΤΑΣΗΣ -->
<form class="toolbar" method="get" action="reservations.php"> 
    <div class="field">
        <label for="status">Κατάσταση</label>
        <select id="status" name="status">
            <?php

            // ΕΠΙΛΟΓΕΣ ΤΗΣ ΛΙΣΤΑΣ (ΤΙΜΗ => ΕΤΙΚΕΤΑ) //
            $options = [ 
                'active' => 'Ενεργές',
                'fulfilled' => 'Ολοκληρωμένες',
                'cancelled' => 'Ακυρωμένες',
                'expired' => 'Ληγμένες',
                'all' => 'Όλες',
            ];
            // ΔΗΜΙΟΥΡΓΙΑ ΤΩΝ OPTIONS ΜΕ ΕΠΑΝΑΛΗΨΗ //
            foreach ($options as $value => $label): 
            ?>
                <option value="<?= e($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn-small" type="submit">Εμφάνιση</button>
</form>


<!-- ΜΗΝΥΜΑ ΑΝ ΔΕΝ ΥΠΑΡΧΟΥΝ ΚΡΑΤΗΣΕΙΣ -->
<?php if (!$rows): ?> 
    <div class="empty"><p>Δεν υπάρχουν κρατήσεις σε αυτή την κατάσταση.</p></div>
<?php else: ?>
<div class="table-wrap">

<!-- ΠΙΝΑΚΑΣ ΚΡΑΤΗΣΕΩΝ -->
    <table class="data"> 
        <thead>
            <tr>
                <th scope="col">Μέλος</th>
                <th scope="col">Αντίτυπο</th>
                <th scope="col">Από</th>
                <th scope="col">Έως</th>
                <th scope="col">Κατάσταση</th>
                <th scope="col">Ενέργειες</th>
            </tr>
        </thead>
        <tbody>

        <!-- ΜΙΑ ΓΡΑΜΜΗ ΓΙΑ ΚΑΘΕ ΚΡΑΤΗΣΗ -->
        <?php foreach ($rows as $row): ?> 
            <tr>
                <td><?= e($row['username']) ?></td>
                <td> <!-- ΒΙΒΛΙΟ ΚΑΙ ΗΜΕΡΟΜΗΝΙΕΣ -->
                    <strong><?= e($row['title']) ?></strong><br>
                    <span class="muted"><?= e($row['inventory_code']) ?></span>
                </td>
                <td><?= e(lb_date($row['reserved_at'], true)) ?></td>
                <td><?= e(lb_date($row['expires_at'], true)) ?></td>
                <td><span class="badge <?= $row['status'] === 'active' ? 'badge-ok' : 'badge-mute' ?>"><?= e(lb_status_label($row['status'])) ?></span></td> <!-- ΚΑΤΑΣΤΑΣΗ ΜΕ ΑΝΑΛΟΓΟ ΧΡΩΜΑ -->
                <td>


                <!-- ΕΝΕΡΓΕΙΕΣ ΜΟΝΟ ΓΙΑ ΕΝΕΡΓΗ ΚΡΑΤΗΣΗ -->
                    <?php if ($row['status'] === 'active'): ?> 

                        <div class="row-actions">

                        <!-- ΦΟΡΜΑ ΔΑΝΕΙΣΜΟΥ ΑΠΟ ΤΗΝ ΚΡΑΤΗΣΗ -->
                            <form method="post" action="reservations.php?status=<?= e($status) ?>"> 
                                

                                <input type="hidden" name="action" value="issue">
                                <input type="hidden" name="user_id" value="<?= (int) $row['user_id'] ?>">
                                <input type="hidden" name="book_id" value="<?= (int) $row['book_id'] ?>">

                                <button class="btn btn-small" type="submit">Δανεισμός</button>
                            </form>

                            <!-- ΦΟΡΜΑ ΑΚΥΡΩΣΗΣ ΜΕ ΕΠΙΒΕΒΑΙΩΣΗ -->
                            <form method="post" action="reservations.php?status=<?= e($status) ?>" data-confirm="Να ακυρωθεί η κράτηση;"> 


                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="reservation_id" value="<?= (int) $row['reservation_id'] ?>">
                                <button class="btn btn-small btn-danger" type="submit">Ακύρωση</button>
                            </form>
                        </div>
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
// ΦΟΡΤΩΝΕΙ ΤΟ JAVASCRIPT ΚΑΙ ΚΛΕΙΝΕΙ ΤΗ ΣΕΛΙΔΑ ΜΕ ΤΗΝ ΣΥΝΑΡΤ. lb_scripts(); //
lb_scripts(); 
dashboard_footer();