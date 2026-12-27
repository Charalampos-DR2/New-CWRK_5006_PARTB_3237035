<!-- ΑΡΧΕΙΟ ΓΙΑ ΕΜΦΑΝΙΣΗ ΤΩΝ ΚΡΑΤΗΣΕΩΝ ΤΩΝ ΒΙΒΛΙΩΝ ΠΟΥ ΕΧΕΙ ΚΑΝΕΙ Ο ΧΡΗΣΤΗΣ, Ο ΟΠΟΙΟΣ ΕΧΕΙ ΣΥΝΔΕΘΕΙ ΩΣ ΜΕΛΟΣ -->

<!-- Η PHP ΔΕΝ ΚΛΕΙΝΕΙ ΜΕ ?> ΣΤΟ ΤΕΛΟΣ ΤΟΥ ΑΡΧΕΙΟΥ, ΩΣΤΕ ΝΑ ΜΗ ΣΤΑΛΕΙ ΚΑΤΑ ΛΑΘΟΣ ΕΠΙΠΛΕΟΝ ΚΕΙΜΕΝΟ ΣΤΗ ΣΕΛΙΔΑ --> 
<?php

// ΦΟΡΤΩΝΕΙ ΤΗ ΔΙΑΤΑΞΗ ΣΕΛΙΔΑΣ ΚΑΙ ΤΙΣ ΣΥΝΑΡΤΗΣΕΙΣ ΒΙΒΛΙΟΘΗΚΗΣ //
require_once __DIR__ . '/../includes/layout.php'; 
require_once __DIR__ . '/../includes/library.php';

// RBAC: ΠΡΟΣΒΑΣΗ ΜΟΝΟ ΓΙΑ ΜΕΛΗ (ΚΟΙΝΗ ΚΛΗΣΗ ΣΕ ΟΛΑ ΤΑ ΑΡΧΕΙΑ ΠΟΥ ΕΙΝΑΙ ΜΕΣΑ ΣΤΟ /MEMBER //
require_role(ROLE_MEMBER); 

$pdo = db();

// ΣΥΝΔΕΣΗ ΜΕ ΤΗ ΒΑΣΗ ΚΑΙ ΛΗΞΗ ΠΑΛΙΩΝ ΚΡΑΤΗΣΕΩΝ //
lb_expire($pdo); 
$userId = (int) $_SESSION['user_id'];

// ΟΤΑΝ ΠΑΤΗΘΕΙ Η ΑΚΥΡΩΣΗ //

// ΑΚΥΡΩΣΗ ΜΟΝΟ ΔΙΚΗΣ ΤΟΥ ΚΡΑΤΗΣΗΣ //

if ($_SERVER['REQUEST_METHOD'] === 'POST') { 
    if (($_POST['action'] ?? '') === 'cancel') { 
        [$kind, $text] = lb_cancel_reservation($pdo, (int) ($_POST['reservation_id'] ?? 0), $userId);
        lb_flash($kind, $text);
    }

    // ΑΝΑΚΑΤΕΥΘΥΝΣΗ ΓΙΑ ΝΑ ΜΗ ΞΑΝΑΣΤΑΛΕΙ Η ΦΟΡΜΑ //
    lb_redirect('member/my-reservations.php'); 
}

$rows = lb_my_reservations($pdo, $userId); // ΦΟΡΤΩΝΕΙ ΤΙΣ ΚΡΑΤΗΣΕΙΣ ΤΟΥ ΜΕΛΟΥΣ //

dashboard_header('Οι κρατήσεις μου');
?>

<!-- ΤΙΤΛΟΣ ΚΑΙ ΠΛΗΡΟΦΟΡΙΕΣ ΚΡΑΤΗΣΗΣ -->
<h1>Οι κρατήσεις μου</h1> 
<p class="muted">Μια ενεργή κράτηση κρατά το αντίτυπο για <?= LB_HOLD_DAYS ?> ημέρες. Μετά λήγει μόνη της. Τον δανεισμό τον καταχωρίζει ο βιβλιοθηκονόμος.</p>
<?php lb_alerts(); ?>


<!-- ΜΗΝΥΜΑ ΑΝ ΔΕΝ ΥΠΑΡΧΟΥΝ ΚΡΑΤΗΣΕΙΣ -->
<?php if (!$rows): ?> 
    <div class="empty"><p>Δεν έχετε κρατήσεις. Μπορείτε να κρατήσετε ένα διαθέσιμο αντίτυπο από τον κατάλογο.</p></div>
<?php else: ?>
<div class="table-wrap">

<!-- ΠΙΝΑΚΑΣ ΚΡΑΤΗΣΕΩΝ (RESPONSIVE MAINLY ΣΕ MOBILES) -->
    <table class="data"> 
        <thead>
            <tr>
                <th scope="col">Αντίτυπο</th>
                <th scope="col">Κράτηση</th>
                <th scope="col">Λήξη</th>
                <th scope="col">Κατάσταση</th>
                <th scope="col">Ενέργεια</th>
            </tr>
        </thead>
        <tbody>

        <!-- ΜΙΑ ΓΡΑΜΜΗ ΓΙΑ ΚΑΘΕ ΚΡΑΤΗΣΗ -->
        <?php foreach ($rows as $row): ?> 
            <tr>
                <td>

                <!-- ΣΤΟΙΧΕΙΑ ΤΟΥ ΑΝΤΙΤΥΠΟΥ -->
                    <strong><?= e($row['title']) ?></strong><br> 
                    <span class="muted"><?=  e($row['author']) ?> · <?=e($row['inventory_code']) ?></span>
                </td>
                <td><?= e(lb_date($row['reserved_at'], true)) ?></td>
                <td><?= e(lb_date($row['expires_at'], true)) ?></td>
                <td><span class="badge <?= $row['status'] === 'active' ? 'badge-ok': 'badge-mute' ?>"><?= e(lb_status_label($row['status'])) ?></span></td> <!-- ΚΑΤΑΣΤΑΣΗ ΜΕ ΑΝΑΛΟΓΟ ΧΡΩΜΑ -->
                <td>

                <!-- ΑΚΥΡΩΣΗ ΜΟΝΟ ΓΙΑ ΕΝΕΡΓΗ ΚΡΑΤΗΣΗ -->
                    <?php if ($row['status'] === 'active'): ?> 

                        <!-- Η ΦΟΡΜΑ ΖΗΤΑ ΕΠΙΒΕΒΑΙΩΣΗ (DATA-CONFIRM) -->
                        <form method="post" action="my-reservations.php" data-confirm="Να ακυρωθεί αυτή η κράτηση;"> 
                            <input type="hidden" name="action" value="cancel">

                            <!-- ΚΡΥΦΑ ΠΕΔΙΑ: ΕΝΕΡΓΕΙΑ ΚΑΙ ID ΚΡΑΤΗΣΗΣ -->
                            <input type="hidden" name="reservation_id" value="<?= (int)$row['reservation_id'] ?>"> 

                            <button class="btn btn-small btn-danger" type="submit">Ακύρωση</button>

                        </form>
                    <?php else: ?>
                        <span class="muted">—</span>
                    <?php endif; ?>
                </td>
            </tr>

            <!-- ΤΕΛΟΣ ΕΠΑΝΑΛΗΨΗΣ ΚΑΙ ΠΙΝΑΚΑ -->
        <?php endforeach; ?> 
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php

// ΦΟΡΤΩΝΕΙ ΤΟ JAVASCRIPT ΚΑΙ ΚΛΕΙΝΕΙ ΤΗ ΣΕΛΙΔΑ ΜΑΖΙ ΜΕ ΤΟ FOOTER//
lb_scripts(); 
dashboard_footer();