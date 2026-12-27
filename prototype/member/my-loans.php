<!-- ΑΡΧΕΙΟ ΓΙΑ ΕΜΦΑΝΙΣΗ ΤΟΥ ΚΑΤΑΛΟΓΟΥ ΓΙΑ ΔΑΝΕΙΣΜΟΥΣ ΒΙΒΛΙΩΝ ΓΙΑ ΤΟΝ ΧΡΗΣΤΗ ΠΟΥ ΕΧΕΙ ΣΥΝΔΕΘΕΙ ΩΣ ΜΕΛΟΣ -->

<!-- Η PHP ΔΕΝ ΚΛΕΙΝΕΙ ΜΕ ?> ΣΤΟ ΤΕΛΟΣ ΤΟΥ ΑΡΧΕΙΟΥ, ΩΣΤΕ ΝΑ ΜΗ ΣΤΑΛΕΙ ΚΑΤΑ ΛΑΘΟΣ ΕΠΙΠΛΕΟΝ ΚΕΙΜΕΝΟ ΣΤΗ ΣΕΛΙΔΑ --> 
<?php
// ΦΟΡΤΩΝΕΙ ΤΗ ΔΙΑΤΑΞΗ ΣΕΛΙΔΑΣ ΚΑΙ ΤΙΣ ΣΥΝΑΡΤΗΣΕΙΣ ΒΙΒΛΙΟΘΗΚΗΣ //
require_once __DIR__ . '/../includes/layout.php'; 
require_once __DIR__ . '/../includes/library.php';
require_role(ROLE_MEMBER); // RBAC: ΠΡΟΣΒΑΣΗ ΜΟΝΟ ΓΙΑ ΜΕΛΗ //

$pdo = db();

// ΦΕΡΝΕΙ ΤΟΥΣ ΔΑΝΕΙΣΜΟΥΣ ΤΟΥ ΣΥΝΔΕΔΕΜΕΝΟΥ ΜΕΛΟΥΣ //
lb_expire($pdo); 
$rows = lb_my_loans($pdo, (int) $_SESSION['user_id']);

dashboard_header('Οι δανεισμοί μου');
?>

<!-- ΤΙΤΛΟΣ ΚΑΙ ΠΛΗΡΟΦΟΡΙΕΣ ΔΑΝΕΙΣΜΟΥ -->
<h1>Οι δανεισμοί μου</h1> 
<p class="muted">Η διάρκεια δανεισμού είναι <?= LB_LOAN_DAYS ?> ημέρες. Την επιστροφή την καταχωρίζει ο βιβλιοθηκονόμος.</p>
<?php lb_alerts(); ?>

<!-- ΜΗΝΥΜΑ ΑΝ ΔΕΝ ΥΠΑΡΧΟΥΝ ΔΑΝΕΙΣΜΟΙ -->
<?php if (!$rows): ?> 
    <div class="empty"><p>Δεν έχετε δανεισμούς.</p></div>
<?php else: ?>
<div class="table-wrap">

<!-- ΠΙΝΑΚΑΣ ΜΕ ΧΡΗΣΗ HTML ΤΩΝ ΔΑΝΕΙΣΜΩΝ ΚΑΙ ΙΣΤΟΡΙΚΟΥ -->
    <table class="data"> 
        <thead>
            <tr>
                <th scope="col">Αντίτυπο</th>
                <th scope="col">Δανεισμός</th>
                <th scope="col">Προθεσμία</th>
                <th scope="col">Επιστροφή</th>
                <th scope="col">Κατάσταση</th>
            </tr>
        </thead>
        <tbody>

        <!-- ΜΙΑ ΓΡΑΜΜΗ ΓΙΑ ΚΑΘΕ ΔΑΝΕΙΣΜΟ -->
        <?php foreach ($rows as $row): ?> 
            <?php
            $open = $row['returned_at'] === null; // ΑΝΟΙΧΤΟΣ: ΔΕΝ ΕΧΕΙ ΕΠΙΣΤΡΑΦΕΙ //
            $overdue = $open && $row['due_date'] < date('Y-m-d'); // ΕΚΠΡΟΘΕΣΜΟΣ: ΑΝΟΙΧΤΟΣ ΚΑΙ ΠΕΡΑΣΕ Η ΠΡΟΘΕΣΜΙΑ //
            ?>
            <tr>
                <td>
                    <!-- ΤΙΤΛΟΣ, ΣΥΓΓΡΑΦΕΑΣ ΚΑΙ ΚΩΔΙΚΟΣ -->
                    <strong><?= e($row['title']) ?></strong><br> 
                    <span class="muted"><?= e($row['author']) ?> ·<?= e($row['inventory_code']) ?></span>
                </td>
                <td>
                    <!-- ΗΜΕΡΟΜΗΝΙΑ ΔΑΝΕΙΣΜΟΥ ΚΑΙ ΥΠΑΛΛΗΛΟΣ -->
                    <?= e(lb_date($row['loaned_at'], true)) ?><br> 
                    <span class="muted">από <?= e($row['librarian']) ?></span>
                </td>

                <!-- ΠΡΟΘΕΣΜΙΑ ΚΑΙ ΗΜΕΡΟΜΗΝΙΑ ΕΠΙΣΤΡΟΦΗΣ -->
                <td><?= e(lb_date($row['due_date'])) ?></td> 
                <td><?= e(lb_date($row['returned_at'], true)) ?></td>

                <td>

                <!-- ΕΝΔΕΙΞΗ ΚΑΤΑΣΤΑΣΗΣ ΔΑΝΕΙΣΜΟΥ -->
                    <?php if ($overdue): ?> 
                        <span class="badge badge-no">Εκπρόθεσμο</span>
                    <?php elseif ($open): ?>
                        <span class="badge badge-wait">Σε δανεισμό</span>
                    <?php else: ?>
                        <span class="badge badge-ok">Επεστράφη</span>
                    <?php endif; ?>

                </td>
            </tr>

            <!-- ΤΕΛΟΣ ΕΠΑΝΑΛΗΨΗΣ ΚΑΙ ΤΕΛΟΣ ΤΟΥ ΠΙΝΑΚΑ -->
        <?php endforeach; ?> 
        </tbody>
    </table>
</div>

<?php endif; ?>
<?php dashboard_footer(); ?>